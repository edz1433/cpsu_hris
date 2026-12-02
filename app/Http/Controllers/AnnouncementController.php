<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Campus;
use App\Services\WebPush\AnnouncementPush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Announcements page: list, add, edit, hide/show and delete.
 * Administrators, and HR Administrators given "Announcements" in User
 * Management (User::canAccessPage). Employee accounts never get in.
 */
class AnnouncementController extends Controller
{
    public function __construct()
    {
        // The base controller shares what the page header needs (notification bell, etc.).
        parent::__construct();

        $this->middleware(function ($request, $next) {
            $user = Auth::guard('web')->user();

            if (!$user || !$user->canAccessPage('announcements')) {
                $message = "You don't have access to Announcements. Ask an administrator to grant it in User Management.";

                return $request->expectsJson()
                    ? response()->json(['message' => $message], 403)
                    : redirect()->route('dashboard')->with('error', $message);
            }

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        return $this->page($request);
    }

    public function edit(Request $request, Announcement $announcement)
    {
        return $this->page($request, $announcement);
    }

    public function store(Request $request)
    {
        $announcement = Announcement::create($this->validated($request));

        // Visible and not over yet: its employees get a push.
        AnnouncementPush::announce($announcement);
        $pushed = (int) $announcement->status === 1 && $announcement->state() !== 'ended';

        return redirect()->route('announcements.index')
            ->with('success', $pushed ? 'Announcement added. Employees are being notified.' : 'Announcement added.');
    }

    public function update(Request $request, Announcement $announcement)
    {
        $wasHidden = (int) $announcement->status !== 1;
        $announcement->update($this->validated($request));

        // Edits don't notify again; only a hidden one being published does.
        if ($wasHidden) {
            AnnouncementPush::announce($announcement);
        }

        return redirect()->route('announcements.index')->with('success', 'Announcement updated.');
    }

    /** Hide it from employees without deleting it (or show it again). */
    public function toggle(Announcement $announcement)
    {
        $announcement->update(['status' => (int) $announcement->status === 1 ? 0 : 1]);

        // Shown for the first time: notify (AnnouncementPush sends each announcement once).
        if ((int) $announcement->status === 1) {
            AnnouncementPush::announce($announcement);
        }

        return back()->with('success', (int) $announcement->status === 1 ? 'Announcement is visible again.' : 'Announcement hidden.');
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();

        return redirect()->route('announcements.index')->with('success', 'Announcement deleted.');
    }

    private function page(Request $request, ?Announcement $editing = null)
    {
        $guard = 'web';
        $campuses = Campus::on('payroll')->orderBy('id')->get();
        $search = trim((string) $request->query('q', ''));
        $state = (string) $request->query('state', 'all');
        $now = now();

        $query = Announcement::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('details', 'like', "%{$search}%")))
            ->when($request->filled('campus'), fn ($q) => $q->where('camp_id', (int) $request->query('campus')));

        match ($state) {
            'ongoing' => $query->visible()->ongoing($now),
            'upcoming' => $query->visible()->where('start', '>', $now),
            'ended' => $query->visible()->where('end', '<', $now),
            'hidden' => $query->where('status', '!=', 1),
            default => null,
        };

        // Running and upcoming first (soonest first), then the past (most recent first).
        $announcements = $query
            ->orderByRaw('CASE WHEN `end` >= ? THEN 0 ELSE 1 END', [$now])
            ->orderByRaw('CASE WHEN `end` >= ? THEN `start` END ASC', [$now])
            ->orderByDesc('end')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'ongoing' => Announcement::visible()->ongoing($now)->count(),
            'upcoming' => Announcement::visible()->where('start', '>', $now)->count(),
        ];

        return view('announcements.index', compact('guard', 'campuses', 'announcements', 'editing', 'search', 'state', 'counts'));
    }

    private function validated(Request $request): array
    {
        $campusIds = Campus::on('payroll')->pluck('id')->map(fn ($id) => (int) $id)->push(Announcement::ALL_CAMPUSES)->all();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string', 'max:255'],
            'camp_id' => ['required', 'integer', 'in:' . implode(',', $campusIds)],
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after_or_equal:start'],
        ], [
            'end.after_or_equal' => 'The end must be the same as or after the start.',
            'camp_id.in' => 'Choose a campus from the list.',
        ], [
            'camp_id' => 'campus',
        ]);

        return [
            'title' => trim($data['title']),
            'details' => trim((string) ($data['details'] ?? '')),
            'camp_id' => (int) $data['camp_id'],
            'start' => $data['start'],
            'end' => $data['end'],
            'status' => $request->boolean('status') ? 1 : 0,
            'show_date' => $request->boolean('show_date') ? 1 : 0,
            'show_time' => $request->boolean('show_time') ? 1 : 0,
        ];
    }
}
