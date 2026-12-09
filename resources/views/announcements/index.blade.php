@extends('layouts.master')
@section('body')
@php
    $isEdit = (bool) $editing;
    $field = fn ($name, $default = '') => old($name, $isEdit ? $editing->$name : $default);
    $dt = function ($name, $default) use ($isEdit, $editing) {
        $value = old($name);
        if ($value !== null) return $value;
        return $isEdit && $editing->$name ? $editing->$name->format('Y-m-d\TH:i') : $default;
    };
    // A new announcement starts as a one-day, 8 AM - 5 PM notice tomorrow.
    $tomorrow = now()->addDay();
    $checked = fn ($name, $default) => old('_token') ? (bool) old($name) : ($isEdit ? (bool) $editing->$name : $default);
    $campusNames = $campuses->pluck('campus_name', 'id');
    $stateMeta = [
        'ongoing' => ['Ongoing', 'is-added'],
        'upcoming' => ['Upcoming', 'is-info'],
        'ended' => ['Ended', 'is-muted'],
        'hidden' => ['Hidden', 'is-deducted'],
    ];
    $filters = ['all' => 'All', 'ongoing' => 'Ongoing', 'upcoming' => 'Upcoming', 'ended' => 'Ended', 'hidden' => 'Hidden'];
@endphp
<style>
    .an-filters { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 14px; }
    .an-tabs { display: flex; flex-wrap: wrap; gap: 6px; }
    .an-tab { padding: 6px 12px; border-radius: 999px; border: 1px solid #d5dfd9; background: #fff; color: #44544c; font-size: 12.5px; font-weight: 600; text-decoration: none !important; }
    .an-tab.is-on { background: var(--cpsu-green-700, #15803d); border-color: var(--cpsu-green-700, #15803d); color: #fff; }
    .an-tab b { font-weight: 700; margin-left: 2px; opacity: .8; }
    .an-search { flex: 1 1 220px; display: flex; gap: 6px; min-width: 0; }
    .an-search .form-control { min-width: 0; }
    .an-title { font-weight: 700; color: var(--cpsu-ink-900, #10231a); line-height: 1.3; }
    .an-details { font-size: 12.5px; color: #6b7a72; margin-top: 2px; }
    .an-when { font-size: 12.5px; white-space: nowrap; }
    .an-flags { font-size: 11.5px; color: #8a978f; margin-top: 2px; }
    .lv-pill.is-muted { background: #eef1ef; color: #6b7a72; }
    tr.is-hidden-row .an-title, tr.is-hidden-row .an-details { opacity: .6; }
    .an-empty { padding: 40px 16px; text-align: center; color: #6b7a72; }
    .an-empty i { font-size: 28px; color: #b9c7bf; margin-bottom: 10px; display: block; }
    .an-count { font-size: 12px; color: #8a978f; }
    .an-pager { display: flex; justify-content: flex-end; margin-top: 12px; }
    .an-pager .pagination { margin: 0; flex-wrap: wrap; }
    /* @dark-mode:generated - do not edit by hand, run `npm run dark-css` */
    @media screen {
        html[data-theme="dark"] .an-tab {
            border: 1px solid var(--dm-border-strong);
            background: var(--dm-surface);
            color: var(--dm-text-2);
        }
        html[data-theme="dark"] .an-tab.is-on {
            background: var(--cpsu-green-700, #15803d);
            border-color: var(--cpsu-green-700, #15803d);
            color: #fff;
        }
        html[data-theme="dark"] .an-title {
            color: var(--cpsu-ink-900, #96cfb4);
        }
        html[data-theme="dark"] .an-details {
            color: var(--dm-text-muted);
        }
        html[data-theme="dark"] .an-flags {
            color: var(--dm-text-muted);
        }
        html[data-theme="dark"] .lv-pill.is-muted {
            background: var(--dm-surface-2);
            color: var(--dm-text-muted);
        }
        html[data-theme="dark"] .an-empty {
            color: var(--dm-text-muted);
        }
        html[data-theme="dark"] .an-empty i {
            color: #b9c7bf;
        }
        html[data-theme="dark"] .an-count {
            color: var(--dm-text-muted);
        }
    }
    /* @dark-mode:end */
</style>

<div class="container-fluid dash">
    <div class="dtr-head">
        <div>
            <h1>Announcements</h1>
            <p>Deadlines and notices shown to employees. {{ $counts['ongoing'] }} running now, {{ $counts['upcoming'] }} coming up.</p>
        </div>
        @if($isEdit)
            <a href="{{ route('announcements.index') }}" class="lv-btn"><i class="fas fa-plus"></i> New announcement</a>
        @endif
    </div>

    <div class="row">
        {{-- Add / edit --}}
        <div class="col-xl-4 col-lg-5">
            <div class="dash-card {{ $isEdit ? 'um-editing' : '' }}">
                <div class="dash-card-header">
                    <h5>
                        <i class="fas {{ $isEdit ? 'fa-pen' : 'fa-bullhorn' }}" style="color: var(--cpsu-green-600);"></i>
                        {{ $isEdit ? 'Edit announcement' : 'New announcement' }}
                    </h5>
                    @if($isEdit)
                        <a href="{{ route('announcements.index') }}" class="dash-card-hint">Cancel</a>
                    @endif
                </div>
                <div class="dash-card-body">
                    @if($errors->any())
                        <div class="alert alert-danger py-2" role="alert">
                            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                        </div>
                    @endif

                    <form class="dtr-form" method="POST" action="{{ $isEdit ? route('announcements.update', $editing) : route('announcements.store') }}">
                        @csrf
                        @if($isEdit) @method('PUT') @endif

                        <div class="dtr-field">
                            <label class="dtr-label" for="an_title">Title</label>
                            <input type="text" name="title" id="an_title" class="form-control" maxlength="255" required
                                   value="{{ $field('title') }}" placeholder="e.g. DTR submission deadline (Regular Employees)">
                        </div>

                        <div class="dtr-field">
                            <label class="dtr-label" for="an_details">Details <span class="lv-muted">(optional)</span></label>
                            <textarea name="details" id="an_details" class="form-control" rows="3" maxlength="255"
                                      placeholder="e.g. Submit to the Human Resource Management Office">{{ $field('details') }}</textarea>
                            <small class="lv-muted"><span id="an_details_count">{{ strlen($field('details')) }}</span>/255</small>
                        </div>

                        <div class="form-row">
                            <div class="col-sm-6 dtr-field">
                                <label class="dtr-label" for="an_start">Starts</label>
                                <input type="datetime-local" name="start" id="an_start" class="form-control" required
                                       value="{{ $dt('start', $tomorrow->copy()->setTime(8, 0)->format('Y-m-d\TH:i')) }}">
                            </div>
                            <div class="col-sm-6 dtr-field">
                                <label class="dtr-label" for="an_end">Ends</label>
                                <input type="datetime-local" name="end" id="an_end" class="form-control" required
                                       value="{{ $dt('end', $tomorrow->copy()->setTime(17, 0)->format('Y-m-d\TH:i')) }}">
                            </div>
                        </div>

                        <div class="dtr-field">
                            <label class="dtr-label" for="an_campus">Campus</label>
                            <select name="camp_id" id="an_campus" class="form-control" required>
                                <option value="0" @if((int) $field('camp_id', 0) === 0) selected @endif>All campuses</option>
                                @foreach($campuses as $campus)
                                    <option value="{{ $campus->id }}" @if((int) $field('camp_id', 0) === (int) $campus->id) selected @endif>{{ $campus->campus_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="dtr-field">
                            <span class="dtr-label">Display</span>
                            <div class="dtr-checks">
                                <label class="dtr-check">
                                    <input type="checkbox" name="show_date" value="1" {{ $checked('show_date', true) ? 'checked' : '' }}>
                                    <span>Show the date</span>
                                </label>
                                <label class="dtr-check">
                                    <input type="checkbox" name="show_time" value="1" {{ $checked('show_time', false) ? 'checked' : '' }}>
                                    <span>Show the time</span>
                                </label>
                                <label class="dtr-check">
                                    <input type="checkbox" name="status" value="1" {{ $checked('status', true) ? 'checked' : '' }}>
                                    <span>Visible to employees</span>
                                </label>
                            </div>
                            @unless($isEdit)
                                <small class="lv-muted d-block mt-2">
                                    <i class="fas fa-bell"></i>
                                    When it's visible, the employees it's for (everyone, or that campus only) get a push notification.
                                </small>
                            @endunless
                        </div>

                        <button type="submit" class="dtr-generate w-100">
                            <i class="fas {{ $isEdit ? 'fa-save' : 'fa-plus' }}"></i>
                            {{ $isEdit ? 'Save changes' : 'Add announcement' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- List --}}
        <div class="col-xl-8 col-lg-7">
            <div class="dash-card">
                <div class="dash-card-header">
                    <h5><i class="fas fa-list" style="color: var(--cpsu-green-600);"></i>All announcements</h5>
                    <span class="an-count">{{ $announcements->total() }} {{ $announcements->total() == 1 ? 'announcement' : 'announcements' }}</span>
                </div>
                <div class="dash-card-body">
                    <div class="an-filters">
                        <nav class="an-tabs" aria-label="Filter by status">
                            @foreach($filters as $key => $label)
                                <a class="an-tab {{ $state === $key ? 'is-on' : '' }}"
                                   href="{{ route('announcements.index', array_filter(['state' => $key === 'all' ? null : $key, 'q' => $search ?: null, 'campus' => request('campus')])) }}">
                                    {{ $label }}@if(isset($counts[$key]))<b>{{ $counts[$key] }}</b>@endif
                                </a>
                            @endforeach
                        </nav>
                        <form class="an-search" method="GET" action="{{ route('announcements.index') }}" role="search">
                            @if($state !== 'all')<input type="hidden" name="state" value="{{ $state }}">@endif
                            <select name="campus" class="form-control" style="max-width: 170px;" onchange="this.form.submit()" aria-label="Campus">
                                <option value="">All campuses</option>
                                <option value="0" @if(request('campus') === '0') selected @endif>For all campuses</option>
                                @foreach($campuses as $campus)
                                    <option value="{{ $campus->id }}" @if(request('campus') == $campus->id && request('campus') !== '0') selected @endif>{{ $campus->campus_name }}</option>
                                @endforeach
                            </select>
                            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search" aria-label="Search title or details">
                        </form>
                    </div>

                    @if($announcements->isEmpty())
                        <div class="an-empty">
                            <i class="fas fa-bullhorn"></i>
                            {{ $search !== '' || $state !== 'all' || request()->filled('campus') ? 'No announcements match these filters.' : 'No announcements yet. Add the first one on the left.' }}
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover lv-table">
                                <thead>
                                    <tr>
                                        <th>Announcement</th>
                                        <th>When</th>
                                        <th>Campus</th>
                                        <th>Status</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($announcements as $item)
                                        @php
                                            [$stateLabel, $stateTone] = $stateMeta[$item->state()];
                                            $isRowEdited = $isEdit && $editing->id === $item->id;
                                        @endphp
                                        <tr class="{{ $isRowEdited ? 'um-row-active' : '' }} {{ $item->status != 1 ? 'is-hidden-row' : '' }}">
                                            <td>
                                                <div class="an-title">{{ $item->title }}</div>
                                                @if($item->details)<div class="an-details">{{ $item->details }}</div>@endif
                                            </td>
                                            <td>
                                                <div class="an-when">{{ $item->scheduleLabel() }}</div>
                                                <div class="an-flags">
                                                    {{ $item->show_date ? 'Date shown' : 'Date hidden' }} · {{ $item->show_time ? 'time shown' : 'time hidden' }}
                                                </div>
                                            </td>
                                            <td class="{{ $item->camp_id ? '' : 'lv-muted' }}">{{ $item->camp_id ? ($campusNames[$item->camp_id] ?? 'Campus #' . $item->camp_id) : 'All' }}</td>
                                            <td><span class="lv-pill {{ $stateTone }}">{{ $stateLabel }}</span></td>
                                            <td class="text-center" width="130">
                                                <span class="lv-row-actions">
                                                    <a href="{{ route('announcements.edit', $item) }}" class="lv-icon-btn" title="Edit" aria-label="Edit {{ $item->title }}">
                                                        <i class="fas fa-pen"></i>
                                                    </a>
                                                    <form method="POST" action="{{ route('announcements.toggle', $item) }}" class="d-inline">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="lv-icon-btn" title="{{ $item->status == 1 ? 'Hide from employees' : 'Show to employees' }}"
                                                                aria-label="{{ $item->status == 1 ? 'Hide' : 'Show' }} {{ $item->title }}">
                                                            <i class="fas {{ $item->status == 1 ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="{{ route('announcements.destroy', $item) }}" class="d-inline an-delete" data-title="{{ $item->title }}">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="lv-icon-btn is-danger" title="Delete" aria-label="Delete {{ $item->title }}">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="an-pager">{{ $announcements->links('pagination::bootstrap-4') }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        // Details character count.
        var details = document.getElementById('an_details');
        var count = document.getElementById('an_details_count');
        if (details && count) details.addEventListener('input', function () { count.textContent = details.value.length; });

        // Keep "Ends" from being earlier than "Starts".
        var start = document.getElementById('an_start');
        var end = document.getElementById('an_end');
        function syncEnd() {
            end.min = start.value;
            if (end.value && start.value && end.value < start.value) end.value = start.value;
        }
        if (start && end) { start.addEventListener('change', syncEnd); syncEnd(); }

        // Confirm before deleting.
        document.querySelectorAll('form.an-delete').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (form.dataset.confirmed) return;
                e.preventDefault();
                var go = function () { form.dataset.confirmed = '1'; form.submit(); };
                if (!window.Swal) { if (confirm('Delete this announcement?')) go(); return; }
                Swal.fire({
                    title: 'Delete this announcement?',
                    text: form.dataset.title,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Delete',
                    cancelButtonText: 'Cancel'
                }).then(function (result) { if (result.isConfirmed) go(); });
            });
        });
    })();
</script>
@endsection
