<?php

namespace App\Services\WebPush;

use App\Http\Controllers\Concerns\CalculatesTardiness;
use App\Models\Dtr;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\OfficialTime;
use App\Models\OfficialTimeSchedule;
use App\Models\PushSubscription;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pushes "time to time in / time out" reminders to employees, following the
 * same official hours the DTR and tardiness reports use for that date.
 *
 * Runs every minute from the scheduler (attendance:remind). Each of the four
 * punches of a workday gets one reminder:
 *
 *   AM in   LEAD_MINUTES before the morning starts
 *   AM out  when the morning ends
 *   PM in   LEAD_MINUTES before the afternoon starts
 *   PM out  when the afternoon ends
 *
 * No reminder goes out for a day with no scheduled hours, a day covered by a
 * fully approved leave or CTO, or a punch the employee has already made.
 */
class AttendanceReminder
{
    use CalculatesTardiness;

    public const LEAD_MINUTES = 5;

    // A reminder whose moment passed less than this long ago is still sent,
    // so one missed or slow scheduler tick does not lose it.
    private const GRACE_MINUTES = 3;

    private const SLOTS = [
        // key => [schedule field, minutes early, title, wording]
        'am_in' => ['mornin', self::LEAD_MINUTES, 'Time to time in', 'Your morning schedule starts at %s. Don\'t forget to time in.'],
        'am_out' => ['mornout', 0, 'Time to time out', 'Your morning schedule ends at %s. Don\'t forget to time out.'],
        'pm_in' => ['aftin', self::LEAD_MINUTES, 'Time to time in', 'Your afternoon schedule starts at %s. Don\'t forget to time in.'],
        'pm_out' => ['aftout', 0, 'Time to time out', 'Your afternoon schedule ends at %s. Don\'t forget to time out.'],
    ];

    public function __construct(private PushSender $sender)
    {
    }

    /**
     * @return int number of reminders sent (one per employee per punch)
     */
    public function run(?Carbon $now = null): int
    {
        if (!PushSender::enabled()) {
            return 0;
        }

        $now = ($now ?: now())->copy()->second(0);
        $date = $now->toDateString();

        $subscriptions = PushSubscription::where('subscriber_type', PushSubscription::TYPE_EMPLOYEE)
            ->get()
            ->groupBy('subscriber_id');

        if ($subscriptions->isEmpty()) {
            return 0;
        }

        $employees = Employee::whereIn('id', $subscriptions->keys())
            ->where('stat_1', 1)
            ->get(['id', 'emp_ID']);

        $officialTimes = OfficialTime::whereIn('empid', $employees->pluck('emp_ID'))->get()->keyBy('empid');
        $this->primeScheduleOverrides($employees->pluck('emp_ID'), $date);

        $sent = 0;

        foreach ($employees as $employee) {
            try {
                $schedule = $this->officialScheduleForDate($officialTimes->get($employee->emp_ID), $date, $employee->emp_ID);
                if ($schedule === null) {
                    continue;
                }

                foreach ($this->dueSlots($schedule, $date, $now) as $slot) {
                    // One reminder per employee, day and punch, even across overlapping ticks.
                    // The key carries the date, so a fixed two-day lifetime is plenty.
                    if (!Cache::add("attendance-reminder:{$employee->id}:{$date}:{$slot}", true, 2 * 86400)) {
                        continue;
                    }

                    if ($this->onApprovedLeave($employee->emp_ID, $date) || $this->alreadyPunched($employee->emp_ID, $date, $schedule, $slot)) {
                        continue;
                    }

                    $this->sender->send($subscriptions->get($employee->id), $this->message($slot, $schedule));
                    $sent++;
                }
            } catch (Throwable $e) {
                Log::error("Attendance reminder for employee {$employee->id} failed: " . $e->getMessage());
            }
        }

        return $sent;
    }

    /**
     * The push for one punch.
     *
     * @return array{title:string, body:string, url:string, tag:string}
     */
    public function message(string $slot, array $schedule): array
    {
        [$field, , $title, $wording] = self::SLOTS[$slot];

        return [
            'title' => $title,
            'body' => sprintf($wording, Carbon::createFromFormat('H:i', $schedule[$field])->format('g:i A')),
            'url' => route('dashboard'),
            // Same tag: today's next reminder replaces the previous one on the device.
            'tag' => 'hris-attendance',
        ];
    }

    /**
     * Punches whose reminder moment falls in (now - grace, now].
     *
     * @return string[]
     */
    private function dueSlots(array $schedule, string $date, Carbon $now): array
    {
        $since = $now->copy()->subMinutes(self::GRACE_MINUTES);
        $due = [];

        foreach (self::SLOTS as $slot => [$field, $lead]) {
            if (empty($schedule[$field])) {
                continue; // half-day schedule: that half has no hours
            }

            $at = Carbon::parse("{$date} {$schedule[$field]}")->subMinutes($lead);

            if ($at->gt($since) && $at->lte($now)) {
                $due[] = $slot;
            }
        }

        return $due;
    }

    /**
     * A fully approved leave or CTO (status 4, not disapproved or canceled)
     * covering the date. A half-day leave skips the whole day's reminders.
     */
    private function onApprovedLeave(string $empId, string $date): bool
    {
        return LeaveApplication::where('empid', $empId)
            ->where('status', 4)
            ->where('remarks_stat', 0)
            ->with('ctoDates')
            ->get()
            ->contains(function (LeaveApplication $leave) use ($date) {
                if ($leave->isCto()) {
                    return $leave->ctoDates->contains(fn ($row) => $row->cto_date->toDateString() === $date);
                }

                $parts = array_map('trim', explode(' to ', (string) $leave->date_range));
                $from = $parts[0] ?? null;
                $to = $parts[1] ?? $from;

                return $from && $from <= $date && $date <= $to;
            });
    }

    /**
     * Whether the punch this reminder is about is already in today's DTR,
     * using the same morning/afternoon split as the tardiness reports.
     */
    private function alreadyPunched(string $empId, string $date, array $schedule, string $slot): bool
    {
        $rows = Dtr::where('emp_ID', $empId)->where('date', $date)->get(['time_in', 'time_out']);

        if ($rows->isEmpty()) {
            return false;
        }

        $punches = $this->dailyWorkPunches((object) [
            'time_in' => $rows->pluck('time_in')->filter()->implode(','),
            'time_out' => $rows->pluck('time_out')->filter()->implode(','),
        ], $schedule);

        return $punches[$slot] !== null;
    }

    /**
     * Load today's schedule overrides once instead of once per employee.
     */
    private function primeScheduleOverrides(Collection $empIds, string $date): void
    {
        try {
            $overrides = OfficialTimeSchedule::query()
                ->where('effective_from', '<=', $date)
                ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date))
                ->orderByDesc('effective_from')
                ->orderByDesc('id')
                ->get();
        } catch (Throwable $e) {
            $overrides = collect(); // table not created yet
        }

        foreach ($empIds as $empId) {
            $this->scheduleOverrideCache[(string) $empId] = $overrides
                ->filter(fn ($row) => $row->empid === null || $row->empid === '' || (string) $row->empid === (string) $empId)
                ->values();
        }
    }
}
