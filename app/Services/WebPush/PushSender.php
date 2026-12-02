<?php

namespace App\Services\WebPush;

use App\Models\PushSubscription;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/**
 * Delivers a push message to browser subscriptions and prunes the ones the
 * push service reports as gone (uninstalled app, revoked permission, or
 * made with different server keys).
 *
 * Never throws: a failed push must not break the request that triggered it.
 */
class PushSender
{
    public static function enabled(): bool
    {
        return filled(config('webpush.public_key')) && filled(config('webpush.private_key'));
    }

    /**
     * @param  Collection<int, PushSubscription>  $subscriptions
     * @param  array{title:string, body:string, url?:string, tag?:string}  $message
     * @return int  number of devices the message was accepted for
     */
    public function send(Collection $subscriptions, array $message): int
    {
        return collect($this->deliver($subscriptions, $message))->where('ok', true)->count();
    }

    /**
     * Same as send(), with one result per device (for push:check and the test button).
     *
     * @return array<int, array{subscription: ?PushSubscription, service: string, ok: bool, status: ?int, reason: string, removed: bool}>
     */
    public function deliver(Collection $subscriptions, array $message): array
    {
        if (!self::enabled() || $subscriptions->isEmpty()) {
            return [];
        }

        $byEndpoint = $subscriptions->keyBy('endpoint');

        try {
            $webPush = self::client();

            $payload = json_encode($message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            foreach ($subscriptions as $sub) {
                $webPush->queueNotification(new Subscription(
                    $sub->endpoint,
                    $sub->public_key,
                    $sub->auth_token,
                    $sub->content_encoding ?: 'aes128gcm'
                ), $payload);
            }

            $results = [];
            $dead = [];

            foreach ($webPush->flush() as $report) {
                $endpoint = $report->getEndpoint();
                $response = $report->getResponse();
                $status = $response ? $response->getStatusCode() : null;
                $body = $response ? trim((string) $report->getResponseContent()) : '';
                $reason = $report->isSuccess() ? 'delivered to the push service' : trim($report->getReason() . ($body !== '' ? ' ' . $body : ''));
                $removed = !$report->isSuccess() && ($report->isSubscriptionExpired() || self::madeWithOtherKeys($status, $body));

                if ($removed) {
                    $dead[] = PushSubscription::hashEndpoint($endpoint);
                } elseif (!$report->isSuccess()) {
                    Log::warning('Web push failed', ['service' => self::service($endpoint), 'status' => $status, 'reason' => $reason]);
                }

                $results[] = [
                    'subscription' => $byEndpoint->get($endpoint),
                    'service' => self::service($endpoint),
                    'ok' => $report->isSuccess(),
                    'status' => $status,
                    'reason' => mb_substr($reason, 0, 300),
                    'removed' => $removed,
                ];
            }

            if ($dead) {
                PushSubscription::whereIn('endpoint_hash', $dead)->delete();
            }

            return $results;
        } catch (Throwable $e) {
            Log::error('Web push error: ' . $e->getMessage());

            return $subscriptions->map(fn ($sub) => [
                'subscription' => $sub,
                'service' => self::service($sub->endpoint),
                'ok' => false,
                'status' => null,
                'reason' => 'could not send: ' . $e->getMessage(),
                'removed' => false,
            ])->values()->all();
        }
    }

    /**
     * The library checks the server when it starts. Without the GMP or BCMath
     * PHP extension it raises a harmless "install one to speed things up"
     * notice, and Laravel turns every notice into an exception, which stopped
     * every push from being sent. That one notice is ignored here; anything
     * else still surfaces as before.
     */
    private static function client(): WebPush
    {
        set_error_handler(
            fn (int $level, string $message) => str_contains($message, 'GMP or BCMath'),
            E_USER_NOTICE
        );

        try {
            return new WebPush([
                'VAPID' => [
                    'subject' => config('webpush.subject'),
                    'publicKey' => config('webpush.public_key'),
                    'privateKey' => config('webpush.private_key'),
                ],
            ], ['TTL' => config('webpush.ttl'), 'urgency' => 'high'], 10);
        } finally {
            restore_error_handler();
        }
    }

    /** Which company's push service a subscription belongs to. */
    public static function service(string $endpoint): string
    {
        $host = (string) parse_url($endpoint, PHP_URL_HOST);

        return match (true) {
            str_ends_with($host, 'push.apple.com') => 'Apple (iPhone / iPad / Mac Safari)',
            str_ends_with($host, 'googleapis.com') || str_ends_with($host, 'google.com') => 'Google (Chrome / Android)',
            str_ends_with($host, 'mozilla.com') || str_ends_with($host, 'mozaws.net') => 'Mozilla (Firefox)',
            str_ends_with($host, 'notify.windows.com') => 'Microsoft (Edge)',
            default => $host ?: 'unknown',
        };
    }

    /**
     * The subscription was made with other VAPID keys (the server keys changed
     * since): it can never receive anything again, so it is removed and the
     * device re-links itself with the current keys on its next visit.
     */
    private static function madeWithOtherKeys(?int $status, string $body): bool
    {
        if ($status !== 403 && $status !== 400) {
            return false;
        }

        return str_contains($body, 'VapidPkHashMismatch')
            || stripos($body, 'do not correspond') !== false
            || stripos($body, 'does not correspond') !== false
            || stripos($body, 'credentials') !== false && stripos($body, 'match') !== false;
    }
}
