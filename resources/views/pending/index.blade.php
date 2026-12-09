@extends('layouts.master')

@section('body')
<style>
    .circle {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background-color: #f0f0f0;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 10px;
    }
    .span-fix {
        display: inline-block;
        width: 125px;
        text-align: left;
    }
    /* @dark-mode:generated - do not edit by hand, run `npm run dark-css` */
    @media screen {
        html[data-theme="dark"] .circle {
            background-color: var(--dm-surface-2);
        }
    }
    /* @dark-mode:end */
</style>
<section class="content">
<div class="container-fluid">
    <div class="row">
        <div class="col-lg-3">
            <div class="card">
                <div class="card-header" style="padding: 6px !important; background-color: #3B8682 !important;">
                    <i class="fas fa-spinner text-light"></i><b class="text-light"> PENDING</b>
                </div>
                <div class="card-footer p-0">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a href="{{ route('readPending', 1) }}" data-type="1" class="nav-link pending-nav-link {{ request()->is('pending/1*') ? 'active' : '' }}">
                                <i class="{{ request()->is('pending/1*') ? 'text-dark' : 'text-muted' }} pr-2 fas fa-calendar-check" style="width: 20px;"></i>
                                <span class="{{ request()->is('pending/1*') ? 'text-dark' : 'text-muted' }} text-bold">Leave Application</span>
                                <span class="float-right badge badge-warning" id="badge-leave">{{ number_format($leaveappCount) }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('readPending', 2) }}" data-type="2" class="nav-link pending-nav-link {{ request()->is('pending/2*') ? 'active' : '' }}">
                                <i class="{{ request()->is('pending/2*') ? 'text-dark' : 'text-muted' }} pr-2 fas fas fa-certificate" style="width: 20px;"></i>
                                <span class="{{ request()->is('pending/2*') ? 'text-dark' : 'text-muted' }} text-bold">Eligibility</span>
                                <span class="float-right badge badge-warning" id="badge-eli">{{ number_format($eliCount) }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('readPending', 3) }}" data-type="3" class="nav-link pending-nav-link {{ request()->is('pending/3*') ? 'active' : '' }}">
                                <i class="{{ request()->is('pending/3*') ? 'text-dark' : 'text-muted' }} pr-2 fas fa-briefcase" style="width: 20px;"></i>
                                <span class="{{ request()->is('pending/3*') ? 'text-dark' : 'text-muted' }} text-bold">Work Experience</span>
                                <span class="float-right badge badge-warning" id="badge-workexp">{{ number_format($workexpCount) }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('readPending', 5) }}" data-type="5" class="nav-link pending-nav-link {{ request()->is('pending/5*') ? 'active' : '' }}">
                                <i class="{{ request()->is('pending/5*') ? 'text-dark' : 'text-muted' }} pr-2 fas fas fa-book" style="width: 20px;"></i>
                                <span class="{{ request()->is('pending/5*') ? 'text-dark' : 'text-muted' }} text-bold">Learning and Development</span>
                                <span class="float-right badge badge-warning" id="badge-learndev">{{ number_format($learDevCount) }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('readPending', 4) }}" data-type="4" class="nav-link pending-nav-link {{ request()->is('pending/4*') ? 'active' : '' }}">
                                <i class="{{ request()->is('pending/4*') ? 'text-dark' : 'text-muted' }} pr-2 fas fa-hand-holding-heart" style="width: 20px;"></i>
                                <span class="{{ request()->is('pending/4*') ? 'text-dark' : 'text-muted' }} text-bold">Voluntary Work</span>
                                <span class="float-right badge badge-warning" id="badge-volwork">{{ number_format($volWorkCount) }}</span>
                            </a>
                        </li> 
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-9">
            <div class="card">
            <div class="card-header" style="background-color: #3B8682 !important;">
                <h3 class="card-title"></h3>
                <div class="card-tools d-flex justify-content-between align-items-center w-100">
                    <!-- Dropdown list on the left -->
                    <div id="leaveHeaderTools" class="{{ $type == 1 ? '' : 'd-none' }} w-100 d-flex justify-content-between align-items-center">
                        <div class="p-1" style="flex: 1; margin-left: -12px;">
                            <select class="form-control form-control-sm" style="width: 20%;" id="pendingCategorySelect" onchange="changePendingCategory(this)">
                                <option value="0" {{ ($cat == 0) ? 'selected' : '' }}>All</option>
                                <option value="0.1" {{ ($cat == 0.1) ? 'selected' : '' }}>Waiting...</option>
                                <option value="0.2" {{ ($cat == 0.2) ? 'selected' : '' }}>Employee</option>
                                <option value="1" {{ ($cat == 1) ? 'selected' : '' }}>HRMO</option>
                                <option value="2" {{ ($cat == 2) ? 'selected' : '' }}>Supervisor</option>
                                <option value="3" {{ ($cat == 3) ? 'selected' : '' }}>SUCPRES</option>
                                <option value="4" {{ ($cat == 4) ? 'selected' : '' }}>APPROVED</option>
                                <option value="5" {{ ($cat == 5) ? 'selected' : '' }}>DISAPPROVED</option>
                            </select>
                        </div>
                        <form 
                            action="{{ route('leaveReport') }}" method="POST" class="input-group w-50" 
                            target="_blank" style="float: right;">
                            @csrf
                            <input type="text" id="date_range" name="date" placeholder="SELECT DATE" class="form-control form-control-sm">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="fas fa-file-pdf"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
                <div class="card-body table-responsive p-0" style="height: 500px;" id="pendingTableContainer">
                    @if(auth()->guard('web')->check())
                    <button type="button" id="btnSucpresConsolidated"
                        class="btn btn-danger btn-sm m-2 {{ ($type == 1 && (string) $cat === '3') ? '' : 'd-none' }}"
                        style="float: right;" title="Download page 1 of every leave application waiting for the SUC President">
                        <i class="fas fa-file-pdf mr-1"></i> Download all
                    </button>
                    @endif
                    <div class="input-group input-group-sm m-2" style="width: 20%; flex: 0 0 auto; margin-left: 1rem; float: right;">
                        <input type="text" name="table_search" id="pendingSearchInput" class="form-control float-right" placeholder="Search" autocomplete="off">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-default" id="btnSearchTrigger">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div> 
                    <table class="table table-head-fixed text-nowrap">
                        <thead> 
                            <tr id="tableHeaderRow">
                                @if($type == 1)
                                <th width="70%">SIGNATORIES STATUS</th>
                                <th width="15%">REMARKS</th>
                                <th width="15%" class="text-center">ACTION</th>
                                @else
                                <th width="80%">FULL NAME</th>
                                <th width="20%" class="text-center">ACTION</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody id="pendingTableBody">
                            @include('pending.partials.table_rows')
                        </tbody>
                    </table>
                </div>
                <div id="batchStatusContainer" class="p-2 border-top d-flex justify-content-between align-items-center bg-light">
                    <span id="batchInfoText" class="text-muted" style="font-size: 0.875rem;">
                        Showing <strong id="loadedCount">{{ count($employees) }}</strong> of <strong id="totalCount">{{ $totalCount }}</strong> items
                    </span>
                    <div class="d-flex align-items-center">
                        <div id="batchLoadingSpinner" class="spinner-border spinner-border-sm text-primary mr-2 d-none" role="status">
                            <span class="sr-only">Loading batch...</span>
                        </div>
                        <button id="btnLoadNextBatch" class="btn btn-outline-primary btn-sm {{ $hasMore ? '' : 'd-none' }}">
                            <i class="fas fa-download mr-1"></i> Load Next Batch
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@if(auth()->guard('web')->check() && auth()->guard('web')->user()->role === 'Administrator')
<div class="modal fade" id="leavePresidentModal" tabindex="-1" role="dialog" aria-labelledby="leavePresidentModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="leavePresidentForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="leavePresidentModalLabel">Change SUC President</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-3">This changes the signatory for this leave application only.</p>
                <p class="mb-2"><strong>Application:</strong> <span id="leavePresidentTransnum"></span></p>
                <label for="leavePresidentSelect">New SUC President</label>
                <select id="leavePresidentSelect" name="president" class="form-control" required style="width:100%"></select>
                <div id="leavePresidentError" class="text-danger small mt-2" role="alert"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success" id="leavePresidentSave">Save</button>
            </div>
        </form>
    </div>
</div>
@endif
@if(auth()->guard('web')->check())
<div class="modal fade" id="sucpresExportModal" tabindex="-1" role="dialog" aria-labelledby="sucpresExportModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="sucpresExportModalLabel"><i class="fas fa-file-pdf"></i> SUCPRES Consolidated Report</h5>
            </div>
            <div class="modal-body">
                <p id="sucpresExportStatus" class="mb-2">Getting the leave applications...</p>
                <div class="progress mb-2" style="height: 18px;">
                    <div id="sucpresExportBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%">0%</div>
                </div>
                <small class="text-muted d-block">Page 1 of each leave application, in one PDF. Forms generated before are reused, so the next download is faster.</small>
                <div id="sucpresExportError" class="text-danger small mt-2" role="alert"></div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" id="sucpresExportClose">Cancel</button>
            </div>
        </div>
    </div>
</div>
@endif
<div class="modal fade" id="pdfModalPending" tabindex="-1" role="dialog" aria-labelledby="pdfModalPendingLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="pdfModalPendingLabel"><i class="fas fa-file-pdf"></i> Leave Application Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0">
                <iframe id="pdfIframe" src="" width="100%" height="600px" style="border:none;"></iframe>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-warning btn-sm undo-leave" id="pdfPendingUndoBtn" data-id="" data-to="4"><i class="fas fa-undo"></i> Undo Complete Status</button>
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="pdfModalHistory" tabindex="-1" role="dialog" aria-labelledby="pdfModalHistoryLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="pdfModalHistoryLabel"><i class="fas fa-file-pdf"></i> Leave Application Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0">
                <iframe id="pdfIframeHistory" src="" width="100%" height="600px" style="border:none;"></iframe>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-warning btn-sm undo-leave" id="pdfHistoryUndoBtn" data-id="" data-to="4"><i class="fas fa-undo"></i> Undo Complete Status</button>
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
</section>

<script>
    const pendingRouteBase = "{{ url('pending') }}";

    let pendingState = {
        type: "{{ $type }}",
        cat: "{{ $cat ?? 0 }}",
        page: {{ $page ?? 1 }},
        limit: {{ $limit ?? 25 }},
        total: {{ $totalCount ?? 0 }},
        hasMore: {{ isset($hasMore) && $hasMore ? 'true' : 'false' }},
        isLoading: false,
        search: ''
    };

    @if(auth()->guard('web')->check() && auth()->guard('web')->user()->role === 'Administrator')
    document.addEventListener('DOMContentLoaded', function () {
        const modal = $('#leavePresidentModal');
        const select = $('#leavePresidentSelect');
        select.select2({
            theme: 'bootstrap4',
            width: '100%',
            dropdownParent: modal,
            placeholder: 'Search employees by name or ID',
            minimumInputLength: 2,
            ajax: {
                url: @json(route('pending.president-options')),
                dataType: 'json',
                delay: 250,
                data: params => ({ q: params.term || '' }),
                processResults: data => ({ results: data.results || [] })
            }
        });

        $(document).on('click', '.change-leave-president', function () {
            const button = $(this);
            $('#leavePresidentForm').data('id', button.attr('data-id'));
            $('#leavePresidentTransnum').text(button.attr('data-transnum'));
            $('#leavePresidentError').text('');
            select.empty();
            const currentId = button.attr('data-president-id');
            if (currentId) {
                select.append(new Option(button.attr('data-president-name'), currentId, true, true));
            }
            select.trigger('change');
        });

        $('#leavePresidentForm').on('submit', function (event) {
            event.preventDefault();
            $('#leavePresidentError').text('');
            $('#leavePresidentSave').prop('disabled', true);
            const url = @json(route('pending.leave-president.update', ['leaveApplication' => '__ID__']))
                .replace('__ID__', encodeURIComponent($(this).data('id')));
            $.ajax({
                url: url,
                method: 'POST',
                data: $(this).serialize(),
                success: function () {
                    modal.modal('hide');
                    loadPendingBatch(true);
                },
                error: function (xhr) {
                    $('#leavePresidentError').text(xhr.responseJSON?.errors?.president?.[0]
                        || xhr.responseJSON?.message || 'Could not update the SUC President.');
                },
                complete: function () {
                    $('#leavePresidentSave').prop('disabled', false);
                }
            });
        });
    });
    @endif

    function loadPendingBatch(reset = false) {
        if (pendingState.isLoading) return;
        
        if (reset) {
            pendingState.page = 1;
            pendingState.hasMore = false;
            let colSpan = pendingState.type == 1 ? 3 : 2;
            $('#pendingTableBody').html(window.hrisSkeleton.rows(colSpan, 6, { person: 0 }));
        }
        
        if (!reset && !pendingState.hasMore) return;
        
        pendingState.isLoading = true;
        $('#batchLoadingSpinner').removeClass('d-none');
        $('#btnLoadNextBatch').prop('disabled', true);
        
        let fetchUrl = pendingRouteBase + '/' + pendingState.type + '/' + (pendingState.cat || 0);
        
        $.ajax({
            url: fetchUrl,
            type: 'GET',
            data: {
                ajax: 1,
                page: pendingState.page,
                limit: pendingState.limit,
                search: pendingState.search
            },
            dataType: 'json',
            success: function(res) {
                pendingState.isLoading = false;
                $('#batchLoadingSpinner').addClass('d-none');
                
                if (res.success) {
                    if (reset) {
                        $('#pendingTableBody').html(res.html);
                    } else {
                        $('#pendingTableBody').append(res.html);
                    }
                    
                    pendingState.total = res.total;
                    pendingState.hasMore = res.has_more;
                    
                    if (res.counts) {
                        $('#badge-leave').text(Number(res.counts.leaveappCount).toLocaleString());
                        $('#badge-eli').text(Number(res.counts.eliCount).toLocaleString());
                        $('#badge-workexp').text(Number(res.counts.workexpCount).toLocaleString());
                        $('#badge-learndev').text(Number(res.counts.learDevCount).toLocaleString());
                        $('#badge-volwork').text(Number(res.counts.volWorkCount).toLocaleString());
                    }
                    
                    let loaded = $('#pendingTableBody tr:not(.no-records)').length;
                    $('#loadedCount').text(loaded);
                    $('#totalCount').text(pendingState.total);
                    
                    if (pendingState.hasMore) {
                        $('#btnLoadNextBatch').removeClass('d-none').prop('disabled', false);
                    } else {
                        $('#btnLoadNextBatch').addClass('d-none');
                    }
                }
            },
            error: function(err) {
                pendingState.isLoading = false;
                $('#batchLoadingSpinner').addClass('d-none');
                $('#btnLoadNextBatch').prop('disabled', false);
                if ($('#pendingTableBody .sk-row').length) {
                    $('#pendingTableBody').html('<tr class="no-records"><td colspan="' + (pendingState.type == 1 ? 3 : 2) + '" class="text-center text-muted py-4">Couldn\'t load the records. Please refresh the page.</td></tr>');
                }
                console.error('Failed to load pending batch:', err);
            }
        });
    }

    // The consolidated report is for the SUCPRES filter only.
    function toggleSucpresButton() {
        $('#btnSucpresConsolidated').toggleClass('d-none', !(String(pendingState.type) === '1' && String(pendingState.cat) === '3'));
    }

    @if(auth()->guard('web')->check())
    // Consolidated SUCPRES report: page 1 of every leave application waiting
    // for the SUC President, in one PDF. The server renders the forms in small
    // chunks, several at a time, then joins them; forms already rendered and
    // unchanged since are reused.
    document.addEventListener('DOMContentLoaded', function () {
        const CHUNK = 20;        // forms per request
        const PARALLEL = 4;      // requests at a time
        const csrf = @json(csrf_token());
        const urls = {
            ids: @json(route('pending.sucpres-export.ids')),
            prepare: @json(route('pending.sucpres-export.prepare')),
            merge: @json(route('pending.sucpres-export.merge')),
        };
        let cancelled = false;
        let running = false;

        function setProgress(done, total, text) {
            const pct = total ? Math.round(done * 100 / total) : 0;
            $('#sucpresExportBar').css('width', pct + '%').text(pct + '%');
            $('#sucpresExportStatus').text(text);
        }

        function post(url, data) {
            return $.ajax({ url: url, method: 'POST', data: Object.assign({ _token: csrf }, data), dataType: 'json' });
        }

        function errorText(xhr, fallback) {
            return (xhr && xhr.responseJSON && xhr.responseJSON.message) || fallback;
        }

        async function runExport() {
            running = true;
            cancelled = false;
            $('#sucpresExportError').text('');
            $('#sucpresExportClose').text('Cancel').prop('disabled', false);
            $('#sucpresExportBar').addClass('progress-bar-animated');
            setProgress(0, 0, 'Getting the leave applications...');
            $('#sucpresExportModal').modal('show');

            try {
                const list = await $.getJSON(urls.ids);
                const ids = list.ids || [];
                if (!ids.length) {
                    setProgress(0, 0, 'No leave application is waiting for the SUC President.');
                    return;
                }

                const chunks = [];
                for (let i = 0; i < ids.length; i += CHUNK) chunks.push(ids.slice(i, i + CHUNK));

                let done = 0;
                setProgress(0, ids.length, 'Generating 0 of ' + ids.length + ' leave applications...');

                let next = 0;
                async function worker() {
                    while (!cancelled && next < chunks.length) {
                        const chunk = chunks[next++];
                        let res = null;
                        for (let attempt = 1; attempt <= 2 && !res; attempt++) {
                            try { res = await post(urls.prepare, { ids: chunk }); }
                            catch (xhr) { if (attempt === 2) throw xhr; }
                        }
                        done += chunk.length;
                        setProgress(done, ids.length, 'Generating ' + done + ' of ' + ids.length + ' leave applications...');
                    }
                }
                await Promise.all(Array.from({ length: Math.min(PARALLEL, chunks.length) }, worker));
                if (cancelled) return;

                setProgress(ids.length, ids.length, 'Combining ' + ids.length + ' leave applications into one PDF...');
                const merged = await post(urls.merge, { ids: ids });
                if (cancelled) return;

                setProgress(1, 1, 'Done: ' + merged.pages + ' leave application(s). Your download has started.');
                // The merge retries every form, so its list is what is missing from the PDF.
                const failed = merged.failed || [];
                if (failed.length) {
                    const box = $('#sucpresExportError').empty()
                        .append($('<div class="font-weight-bold">').text('Not included (' + failed.length + '), could not be generated:'));
                    failed.forEach(f => box.append($('<div>').text('#' + f.transnum + (f.reason ? ': ' + f.reason : ''))));
                }
                window.location.href = merged.url;
            } catch (xhr) {
                if (!cancelled) {
                    $('#sucpresExportError').text(errorText(xhr, 'The report could not be generated. Please try again.'));
                }
            } finally {
                running = false;
                $('#sucpresExportBar').removeClass('progress-bar-animated');
                $('#sucpresExportClose').text('Close');
            }
        }

        $(document).on('click', '#btnSucpresConsolidated', function () {
            if (!running) runExport();
        });

        $('#sucpresExportClose').on('click', function () {
            if (running) {
                // Chunks already sent finish on the server and stay cached for next time.
                cancelled = true;
            }
            $('#sucpresExportModal').modal('hide');
        });
    });
    @endif

    function changePendingCategory(selectElement) {
        let cat = selectElement.value;
        pendingState.cat = cat;
        pendingState.search = '';
        $('#pendingSearchInput').val('');
        
        let newUrl = pendingRouteBase + '/1/' + cat;
        window.history.pushState({type: 1, cat: cat}, '', newUrl);
        toggleSucpresButton();
        
        loadPendingBatch(true);
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Intercept sidebar navigation links
        $(document).on('click', '.pending-nav-link', function(e) {
            e.preventDefault();
            let href = $(this).attr('href');
            let type = $(this).data('type');
            
            $('.pending-nav-link i').removeClass('text-dark').addClass('text-muted');
            $('.pending-nav-link span.text-bold').removeClass('text-dark').addClass('text-muted');
            $('.pending-nav-link').removeClass('active');
            
            $(this).addClass('active');
            $(this).find('i').removeClass('text-muted').addClass('text-dark');
            $(this).find('span.text-bold').removeClass('text-muted').addClass('text-dark');
            
            pendingState.type = type;
            pendingState.cat = 0;
            pendingState.search = '';
            $('#pendingSearchInput').val('');
            
            window.history.pushState({type: type, cat: 0}, '', href);
            toggleSucpresButton();
            
            if (type == 1) {
                $('#leaveHeaderTools').removeClass('d-none');
                $('#pendingCategorySelect').val('0');
                $('#tableHeaderRow').html('<th width="70%">SIGNATORIES STATUS</th><th width="15%">REMARKS</th><th width="15%" class="text-center">ACTION</th>');
            } else {
                $('#leaveHeaderTools').addClass('d-none');
                $('#tableHeaderRow').html('<th width="80%">FULL NAME</th><th width="20%" class="text-center">ACTION</th>');
            }
            
            loadPendingBatch(true);
        });

        // Load next batch button
        $(document).on('click', '#btnLoadNextBatch', function() {
            if (pendingState.hasMore && !pendingState.isLoading) {
                pendingState.page++;
                loadPendingBatch(false);
            }
        });

        // Infinite scroll inside table container
        $('#pendingTableContainer').on('scroll', function() {
            let container = $(this);
            if (container.scrollTop() + container.innerHeight() >= container[0].scrollHeight - 60) {
                if (pendingState.hasMore && !pendingState.isLoading) {
                    pendingState.page++;
                    loadPendingBatch(false);
                }
            }
        });

        // Debounced search input handler. The term goes to the server, so it
        // searches every record, not only the batches already on screen.
        let searchTimer;
        function runPendingSearch() {
            clearTimeout(searchTimer);
            pendingState.search = $('#pendingSearchInput').val();
            loadPendingBatch(true);
        }

        $(document).on('input', '#pendingSearchInput', function() {
            clearTimeout(searchTimer);
            let val = $(this).val();
            searchTimer = setTimeout(function() {
                pendingState.search = val;
                loadPendingBatch(true);
            }, 300);
        });

        // Magnifier button and Enter search straight away.
        $(document).on('click', '#btnSearchTrigger', runPendingSearch);
        $(document).on('keydown', '#pendingSearchInput', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                runPendingSearch();
            }
        });

        // Browser back/forward button handling
        window.addEventListener('popstate', function(event) {
            let path = window.location.pathname;
            let match = path.match(/\/pending\/(\d+)(?:\/([\d.]+))?/);
            if (match) {
                pendingState.type = match[1] || '1';
                pendingState.cat = match[2] || '0';
                toggleSucpresButton();
                loadPendingBatch(true);
            }
        });
    });
</script>
@endsection
