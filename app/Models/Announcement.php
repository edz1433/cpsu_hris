<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Dated announcements (deadlines, advisories) shown to employees.
 * Managed on the Announcements page (Administrators, and HR Administrators
 * given the "Announcements" page in User Management).
 *
 * camp_id 0 = every campus. show_date / show_time say whether the date and
 * the time are displayed with the announcement.
 */
class Announcement extends Model
{
    protected $table = 'announcements';

    // Only created_at is kept (added 2026-12-18; older rows have none).
    public $timestamps = true;

    const UPDATED_AT = null;

    protected $fillable = ['status', 'camp_id', 'title', 'details', 'start', 'end', 'show_time', 'show_date'];

    protected $casts = [
        'status' => 'integer',
        'camp_id' => 'integer',
        'start' => 'datetime',
        'end' => 'datetime',
        'show_time' => 'boolean',
        'show_date' => 'boolean',
        'created_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 1,
        'camp_id' => 0,
        'details' => '',
        'show_time' => 0,
        'show_date' => 1,
    ];

    public const ALL_CAMPUSES = 0;

    /** Visible (not hidden by an admin). */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', 1);
    }

    /** Running at the given moment (now by default). */
    public function scopeOngoing(Builder $query, ?Carbon $at = null): Builder
    {
        $at = $at ?: now();

        return $query->where('start', '<=', $at)->where('end', '>=', $at);
    }

    /** For one campus: its own announcements plus the ones for every campus. */
    public function scopeForCampus(Builder $query, $campusId): Builder
    {
        return $query->whereIn('camp_id', [self::ALL_CAMPUSES, (int) $campusId]);
    }

    /** hidden | upcoming | ongoing | ended */
    public function state(?Carbon $at = null): string
    {
        $at = $at ?: now();

        if ((int) $this->status !== 1) {
            return 'hidden';
        }
        if ($this->start && $at->lt($this->start)) {
            return 'upcoming';
        }
        if ($this->end && $at->gt($this->end)) {
            return 'ended';
        }

        return 'ongoing';
    }

    /**
     * The date / time as employees should see it, following show_date and
     * show_time: "Dec 9, 2026", "Dec 9, 2026 · 8:00 AM – 5:00 PM", "8:00 AM – 5:00 PM", or "".
     */
    public function displayWhen(): string
    {
        if (!$this->start || !$this->end) {
            return '';
        }

        $date = '';
        if ($this->show_date) {
            $date = $this->start->isSameDay($this->end)
                ? $this->start->format('M j, Y')
                : ($this->start->year === $this->end->year
                    ? $this->start->format('M j') . ' – ' . $this->end->format('M j, Y')
                    : $this->start->format('M j, Y') . ' – ' . $this->end->format('M j, Y'));
        }
        $time = $this->show_time ? $this->start->format('g:i A') . ' – ' . $this->end->format('g:i A') : '';

        return implode(' · ', array_filter([$date, $time]));
    }

    /** "Jun 9, 2025 · 8:00 AM – 5:00 PM", "Jan 22 – Feb 13, 2026", ... */
    public function scheduleLabel(): string
    {
        $start = $this->start;
        $end = $this->end;
        if (!$start || !$end) {
            return '';
        }

        if ($start->isSameDay($end)) {
            return $start->format('M j, Y') . ' · ' . $start->format('g:i A') . ' – ' . $end->format('g:i A');
        }
        if ($start->year === $end->year) {
            return $start->format('M j') . ' – ' . $end->format('M j, Y');
        }

        return $start->format('M j, Y') . ' – ' . $end->format('M j, Y');
    }
}
