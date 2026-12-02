<?php

namespace App\Services\WebPush;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tells every subscribed device (employees and admin users) when HRIS goes
 * into maintenance and when it is back. Sent after the response, so the
 * settings page doesn't wait on the push services.
 */
class MaintenancePush
{
    public static function announce(bool $enabled): void
    {
        if (!PushSender::enabled()) {
            return;
        }

        dispatch(function () use ($enabled) {
            try {
                // A device signed in as both a user and an employee gets it once.
                $subscriptions = PushSubscription::all()->unique('endpoint_hash')->values();
                app(PushSender::class)->send($subscriptions, self::message($enabled));
            } catch (Throwable $e) {
                Log::error('Maintenance push failed: ' . $e->getMessage());
            }
        })->afterResponse();
    }

    /**
     * @return array{title:string, body:string, url:string, tag:string}
     */
    public static function message(bool $enabled): array
    {
        return [
            'title' => $enabled ? 'HRIS is under maintenance' : 'HRIS is back online',
            'body' => $enabled
                ? 'CPSU HRIS is temporarily unavailable while maintenance is in progress. You will be notified when it is back.'
                : 'Maintenance is finished. You can log in to CPSU HRIS again.',
            'url' => url('/'),
            // Same tag: "back online" replaces the "under maintenance" notice.
            'tag' => 'hris-maintenance',
        ];
    }
}
