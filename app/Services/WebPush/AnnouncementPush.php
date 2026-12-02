<?php

namespace App\Services\WebPush;

use App\Models\Announcement;
use App\Models\Employee;
use App\Models\PushSubscription;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pushes a newly posted announcement to the employees it is for:
 *   camp_id 0 (all campuses)  every active employee
 *   camp_id N                 active employees of campus N only
 *
 * Sent once per announcement: when it is added visible, or the first time a
 * hidden one is made visible. Never for a hidden or already-ended one, and
 * editing it later does not send it again. Nothing is stored except the
 * "already sent" marker in the cache.
 */
class AnnouncementPush
{
    public static function announce(Announcement $announcement): void
    {
        try {
            if (!PushSender::enabled() || (int) $announcement->status !== 1 || $announcement->state() === 'ended') {
                return;
            }
            // Once per announcement, even if it is hidden and shown again.
            if (!Cache::add("announcement-pushed:{$announcement->id}", true, now()->addYear())) {
                return;
            }
        } catch (Throwable $e) {
            Log::error("Announcement {$announcement->id} push failed: " . $e->getMessage());

            return;
        }

        $id = $announcement->id;

        dispatch(function () use ($id) {
            try {
                $announcement = Announcement::find($id);
                if (!$announcement || (int) $announcement->status !== 1) {
                    return; // deleted or hidden again before it went out
                }
                // The sending itself also happens only once per announcement.
                if (!Cache::add("announcement-sent:{$id}", true, now()->addYear())) {
                    return;
                }

                $devices = self::subscriptions($announcement);
                if ($devices->isNotEmpty()) {
                    app(PushSender::class)->send($devices, self::message($announcement));
                }
            } catch (Throwable $e) {
                Log::error("Announcement {$id} push failed: " . $e->getMessage());
            }
        })->afterResponse();
    }

    /** Devices of the active employees the announcement is for. */
    public static function subscriptions(Announcement $announcement)
    {
        $employeeIds = Employee::where('stat_1', 1)
            ->when((int) $announcement->camp_id !== Announcement::ALL_CAMPUSES, fn ($q) => $q->where('camp_id', (int) $announcement->camp_id))
            ->pluck('id');

        return PushSubscription::for(PushSubscription::TYPE_EMPLOYEE, $employeeIds)->get()->unique('endpoint_hash')->values();
    }

    /** @return array{title: string, body: string, url: string, tag: string} */
    public static function message(Announcement $announcement): array
    {
        $body = implode(' — ', array_filter([
            $announcement->displayWhen(),
            trim((string) $announcement->details),
        ]));

        return [
            'title' => Str::limit('Announcement: ' . $announcement->title, 120),
            'body' => Str::limit($body !== '' ? $body : 'A new announcement was posted in CPSU HRIS.', 240),
            'url' => route('dashboard'),
            'tag' => "hris-announcement-{$announcement->id}",
        ];
    }
}
