<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonInterface;

/**
 * Picks the holiday theme for the login page from today's date.
 *
 * Each season is active between two "m-d" dates (inclusive). A range whose start
 * is after its end wraps over the new year. The first match wins, so put short
 * seasons that overlap a longer one (New Year's Eve inside the holidays) first.
 *
 * Turned on/off by the "Seasonal login theme" switch in System Settings (settings.seasonal_login).
 * Preview any season while APP_DEBUG is on with ?season=<key>, e.g. /login?season=halloween,
 * even when the switch is off.
 */
class SeasonalTheme
{
    public static function current(?CarbonInterface $date = null): ?array
    {
        $date ??= now();
        $themes = self::themes($date);

        $preview = request()->query('season');
        if (is_string($preview) && config('app.debug') && isset($themes[$preview])) {
            return ['key' => $preview] + $themes[$preview];
        }

        // Switched off in System Settings: show the plain HRIS login.
        if (!Setting::seasonalLoginEnabled()) {
            return null;
        }

        $today = $date->format('m-d');
        foreach ($themes as $key => $theme) {
            [$start, $end] = $theme['range'];
            $active = $start <= $end
                ? ($today >= $start && $today <= $end)
                : ($today >= $start || $today <= $end);

            if ($active) {
                return ['key' => $key] + $theme;
            }
        }

        return null;
    }

    private static function themes(CarbonInterface $date): array
    {
        // On Dec 31 we are greeting the coming year.
        $newYear = $date->month === 12 ? $date->year + 1 : $date->year;

        return [
            'newyear' => [
                'range'     => ['12-31', '01-07'],
                'greeting'  => "Happy New Year {$newYear}!",
                'icons'     => ['fa-champagne-glasses', 'fa-star'],
                'particles' => 'fireworks',
                'pill'      => ['#8a6d1d', '#d4a72c'],
                'glow'      => ['rgba(255, 210, 90, .30)', 'rgba(150, 90, 255, .22)'],
                'lights'    => ['#ffd23f', '#ffffff', '#f0a5ff', '#7fe3ff'],
            ],
            'love' => [
                'range'     => ['02-01', '02-29'],
                'greeting'  => 'Happy Hearts Month!',
                'icons'     => ['fa-heart', 'fa-heart'],
                'particles' => 'hearts',
                'pill'      => ['#ad1457', '#ec407a'],
                'glow'      => ['rgba(255, 120, 170, .30)', 'rgba(233, 30, 99, .24)'],
                'lights'    => ['#ff4f8b', '#ffb3cf', '#ff2d55', '#ffffff'],
            ],
            'independence' => [
                'range'     => ['06-10', '06-14'],
                'greeting'  => 'Mabuhay! Happy Independence Day',
                'icons'     => ['fa-sun', 'fa-flag'],
                'particles' => 'confetti',
                'pill'      => ['#0038a8', '#ce1126'],
                'glow'      => ['rgba(252, 209, 22, .26)', 'rgba(0, 56, 168, .26)'],
                'lights'    => ['#0038a8', '#ce1126', '#fcd116', '#ffffff'],
            ],
            'halloween' => [
                'range'     => ['10-20', '11-02'],
                'greeting'  => 'Happy Halloween!',
                'icons'     => ['fa-ghost', 'fa-spider'],
                'particles' => 'bats',
                'pill'      => ['#4a148c', '#e65100'],
                'glow'      => ['rgba(255, 140, 30, .30)', 'rgba(120, 40, 200, .28)'],
                'lights'    => ['#ff7a00', '#a64dff', '#7dff4d', '#ffb340'],
            ],
            'christmas' => [
                'range'     => ['12-01', '12-30'],
                'greeting'  => 'Merry Christmas!',
                'icons'     => ['fa-star', 'fa-gift'],
                'particles' => 'snow',
                'pill'      => ['#b3202a', '#d63a3a'],
                'glow'      => ['rgba(255, 200, 90, .28)', 'rgba(214, 58, 58, .22)'],
                'lights'    => ['#ff4b4b', '#ffd23f', '#4dff9a', '#9fd8ff'],
            ],
        ];
    }
}
