<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\PushSubscription;
use App\Services\WebPush\AttendanceReminder;
use App\Services\WebPush\PushSender;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Normally run every minute by the scheduler with no options.
 *
 * Checking a server:
 *   php artisan attendance:remind --explain                       why each employee does / doesn't get today's reminders
 *   php artisan attendance:remind --explain --employee=EMP0001    one employee (ID number or username)
 *   php artisan attendance:remind --explain --at="12:01"          as if it were that time today (or "Y-m-d H:i")
 *   php artisan attendance:remind --test --employee=EMP0001       send a sample reminder to that employee's devices now
 */
class SendAttendanceReminders extends Command
{
    protected $signature = 'attendance:remind
        {--explain : Show what would be sent and why, without sending anything}
        {--at= : With --explain: pretend it is this time ("H:i" today, or "Y-m-d H:i")}
        {--employee= : With --explain or --test: one employee, by ID number or username}
        {--test : Send a sample reminder to --employee\'s devices right now}';

    protected $description = 'Push time-in / time-out reminders to employees whose scheduled punch is due now';

    public function handle(AttendanceReminder $reminder, PushSender $sender): int
    {
        if ($this->option('test')) {
            return $this->sendTest($sender);
        }

        if ($this->option('explain')) {
            $at = $this->option('at') ? Carbon::parse($this->option('at')) : now();
            foreach ($reminder->explain($at, $this->option('employee')) as $line) {
                $this->line($line);
            }

            return self::SUCCESS;
        }

        $sent = $reminder->run();

        if ($sent > 0) {
            $this->info("Sent {$sent} attendance reminder(s).");
        }

        return self::SUCCESS;
    }

    private function sendTest(PushSender $sender): int
    {
        $id = (string) $this->option('employee');
        $employee = $id === '' ? null : Employee::where('emp_ID', $id)->orWhere('username', $id)->first();

        if (!$employee) {
            $this->error('Give the employee with --employee=<ID number or username>.');

            return self::FAILURE;
        }
        if (!PushSender::enabled()) {
            $this->error('Push keys are not configured (VAPID_PUBLIC_KEY / VAPID_PRIVATE_KEY), or the config cache is old: php artisan config:clear');

            return self::FAILURE;
        }

        $devices = PushSubscription::where('subscriber_type', PushSubscription::TYPE_EMPLOYEE)
            ->where('subscriber_id', $employee->id)
            ->get();

        if ($devices->isEmpty()) {
            $this->error("{$employee->emp_ID} has not turned on notifications on any device.");

            return self::FAILURE;
        }

        $delivered = $sender->send($devices, [
            'title' => 'Time to time in',
            'body' => 'Test reminder from CPSU HRIS. If you see this, attendance reminders reach this device.',
            'url' => route('dashboard'),
            'tag' => 'hris-attendance',
        ]);

        $this->info("Accepted by {$delivered} of {$devices->count()} device(s).");
        if ($delivered < $devices->count()) {
            $this->warn('Devices that did not accept it have expired (removed) or failed; see storage/logs/laravel.log.');
        }

        return $delivered > 0 ? self::SUCCESS : self::FAILURE;
    }
}
