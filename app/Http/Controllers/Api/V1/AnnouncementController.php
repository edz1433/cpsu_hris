<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Announcement;
use App\Models\Campus;
use Illuminate\Http\Request;

// Does not extend the base Controller: its constructor runs the web sidebar queries.
class AnnouncementController
{
    /**
     * POST /api/v1/announcements/list  {"campus_id": 3}  (campus_id optional)
     *
     * Active announcements only: visible and running now (start <= now <= end),
     * soonest ending first. With campus_id: that campus's plus the all-campus ones.
     */
    public function index(Request $request)
    {
        $validated = $request->validate(['campus_id' => 'nullable|integer|min:0']);

        $announcements = Announcement::visible()
            ->ongoing()
            ->when(isset($validated['campus_id']), fn ($q) => $q->forCampus($validated['campus_id']))
            ->orderBy('end')
            ->orderBy('id')
            ->get();

        $campuses = Campus::whereIn('id', $announcements->pluck('camp_id')->unique()->filter()->values())
            ->pluck('name', 'id');

        return response()->json(['data' => $announcements->map(fn (Announcement $a) => [
            'id' => $a->id,
            'title' => $a->title,
            'details' => $a->details ?: null,
            'campus_id' => $a->camp_id,
            // null = every campus
            'campus' => $a->camp_id === Announcement::ALL_CAMPUSES ? null : ($campuses[$a->camp_id] ?? null),
            'start' => $a->start?->toIso8601String(),
            'end' => $a->end?->toIso8601String(),
            'when' => $a->displayWhen(),
            'created_at' => $a->created_at?->toIso8601String(),
        ])->values()]);
    }
}
