<?php

namespace App\Services\WebPush;

use App\Models\Employee;
use App\Models\Office;
use App\Models\PushSubscription;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pushes a notice when an office gets a new head or a new / no OIC
 * (Officer-in-Charge). Like maintenance notices, nothing is stored: it goes
 * straight to the people's devices, after the page has responded.
 *
 * Who is told:
 *   the new head / OIC        "You are now ..."  (leave and CTO now come to them)
 *   the previous head / OIC   "You are no longer ..."
 *   the office head, when the OIC changes    "X is now the OIC ..."
 * Nobody else: it is never sent to the whole office.
 *
 * Usage around any save that can change offices.office_head_id / oic_id:
 *   $before = OfficeLeadershipPush::snapshot($officeId);
 *   ...save...
 *   OfficeLeadershipPush::announce($officeId, $before);
 */
class OfficeLeadershipPush
{
    /** @return array{head: ?int, oic: ?int} */
    public static function snapshot($officeId): array
    {
        $office = $officeId ? Office::find($officeId) : null;

        return ['head' => self::id(optional($office)->office_head_id), 'oic' => self::id(optional($office)->oic_id)];
    }

    /**
     * @param array{head: ?int, oic: ?int} $before what snapshot() returned before the save
     *                                             (leave out for a new office)
     */
    public static function announce($officeId, array $before = ['head' => null, 'oic' => null]): void
    {
        try {
            if (!PushSender::enabled() || !$officeId || !($office = Office::find($officeId))) {
                return;
            }

            $messages = self::messages($office, $before, ['head' => self::id($office->office_head_id), 'oic' => self::id($office->oic_id)]);
            if (!$messages) {
                return;
            }
        } catch (Throwable $e) {
            Log::error("Office {$officeId} head/OIC push failed: " . $e->getMessage());

            return;
        }

        dispatch(function () use ($messages, $officeId) {
            try {
                $devices = PushSubscription::where('subscriber_type', PushSubscription::TYPE_EMPLOYEE)
                    ->whereIn('subscriber_id', array_keys($messages))
                    ->get()
                    ->groupBy('subscriber_id');

                // People getting the same wording go out together.
                $groups = [];
                foreach ($messages as $employeeId => $message) {
                    $key = md5(json_encode($message));
                    $groups[$key]['message'] = $message;
                    $groups[$key]['devices'][] = $devices->get($employeeId, collect());
                }
                foreach ($groups as $group) {
                    $targets = collect($group['devices'])->flatten(1)->unique('endpoint_hash')->values();
                    if ($targets->isNotEmpty()) {
                        app(PushSender::class)->send($targets, $group['message']);
                    }
                }
            } catch (Throwable $e) {
                Log::error("Office {$officeId} head/OIC push failed: " . $e->getMessage());
            }
        })->afterResponse();
    }

    /**
     * What each affected employee is told, keyed by employees.id. Empty when
     * neither the head nor the OIC changed.
     *
     * @param array{head: ?int, oic: ?int} $before
     * @param array{head: ?int, oic: ?int} $after
     * @return array<int, array{title: string, body: string, url: string, tag: string}>
     */
    public static function messages(Office $office, array $before, array $after): array
    {
        $before = ['head' => self::id($before['head'] ?? null), 'oic' => self::id($before['oic'] ?? null)];
        $after = ['head' => self::id($after['head'] ?? null), 'oic' => self::id($after['oic'] ?? null)];
        $headChanged = $before['head'] !== $after['head'];
        $oicChanged = $before['oic'] !== $after['oic'];

        if (!$headChanged && !$oicChanged) {
            return [];
        }

        $office_ = trim((string) $office->office_name) ?: 'your office';
        $names = Employee::whereIn('id', array_filter([$after['head'], $after['oic'], $before['head'], $before['oic']]))
            ->get(['id', 'fname', 'lname'])
            ->mapWithKeys(fn ($e) => [(int) $e->id => ucwords(strtolower(trim("{$e->fname} {$e->lname}")))]);
        $name = fn (?int $id) => $names[$id] ?? 'A new officer';

        $personal = []; // employee id => [[title, body], ...]
        $news = [];     // what the rest of the office hears

        if ($headChanged) {
            if ($after['head']) {
                $personal[$after['head']][] = ['You are now an office head',
                    "You are now the head of {$office_}. Leave and CTO applications from the office will come to you for signing."];
                $news[] = "{$name($after['head'])} is now the head of {$office_}.";
            }
            if ($before['head']) {
                $personal[$before['head']][] = ['Office head changed',
                    "You are no longer the head of {$office_}." . ($after['head'] ? " {$name($after['head'])} takes over." : '')];
            }
        }

        if ($oicChanged) {
            if ($after['oic']) {
                $personal[$after['oic']][] = ['You are now the OIC',
                    "You are now the Officer-in-Charge (OIC) of {$office_}. Leave and CTO applications from the office will come to you for signing while you are OIC."];
                $news[] = "{$name($after['oic'])} is now the Officer-in-Charge (OIC) of {$office_}.";
            }
            if ($before['oic']) {
                $personal[$before['oic']][] = ['OIC designation ended',
                    "You are no longer the Officer-in-Charge (OIC) of {$office_}." . ($after['oic'] ? " {$name($after['oic'])} takes over." : '')];
                if (!$after['oic']) {
                    $news[] = "{$office_} no longer has an OIC" . ($after['head'] ? "; {$name($after['head'])} signs as head again." : '.');
                }
            }
        }

        $base = ['url' => route('dashboard'), 'tag' => "hris-office-{$office->id}"];
        $out = [];

        foreach ($personal as $id => $lines) {
            $out[$id] = $base + [
                'title' => $lines[0][0],
                'body' => implode(' ', array_column($lines, 1)),
            ];
        }

        // Only the people concerned are told, never the whole office: the office head
        // (when someone else's OIC designation changes), besides those above.
        if ($oicChanged && $after['head'] && !isset($out[$after['head']]) && $news) {
            $out[$after['head']] = $base + ['title' => 'OIC change in your office', 'body' => implode(' ', $news)];
        }

        return $out;
    }

    private static function id($value): ?int
    {
        return $value === null || $value === '' || (int) $value === 0 ? null : (int) $value;
    }
}
