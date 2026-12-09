@extends('layouts.master')

@section('body')
<style>
    .ete-leaderboard {
        --board-green: #16804b;
        --board-dark: #13251c;
        --board-muted: #68756e;
        --board-surface: #f4f7f5;
        padding-bottom: 24px;
    }

    .ete-board-header,
    .ete-live-summary,
    .ete-rank-card {
        border: 0;
        border-radius: 18px;
        box-shadow: 0 10px 32px rgba(20, 43, 31, .08);
    }

    .ete-board-header {
        align-items: center;
        background: linear-gradient(135deg, #153f2b, #16804b);
        color: #fff;
        display: flex;
        gap: 18px;
        justify-content: space-between;
        margin-bottom: 16px;
        overflow: hidden;
        padding: 22px 24px;
        position: relative;
    }

    .ete-board-header::after {
        background: rgba(255, 255, 255, .07);
        border-radius: 50%;
        content: "";
        height: 180px;
        position: absolute;
        right: -50px;
        top: -90px;
        width: 180px;
    }

    .ete-board-header h1 {
        font-size: 1.35rem;
        font-weight: 800;
        margin: 2px 0 0;
    }

    .ete-board-header .btn {
        border-radius: 10px;
        position: relative;
        z-index: 1;
    }

    .ete-live-summary {
        align-items: center;
        background: #fff;
        display: flex;
        gap: 14px;
        justify-content: space-between;
        margin-bottom: 18px;
        padding: 15px 18px;
    }

    .ete-live-indicator {
        align-items: center;
        background: #eaf8f0;
        border-radius: 999px;
        color: var(--board-green);
        display: inline-flex;
        font-size: .78rem;
        font-weight: 800;
        gap: 7px;
        padding: 7px 11px;
        text-transform: uppercase;
    }

    .ete-live-dot {
        animation: etePulse 1.5s infinite;
        background: #22a562;
        border-radius: 50%;
        height: 8px;
        width: 8px;
    }

    .ete-ranking-grid {
        display: grid;
        gap: 10px;
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .ete-rank-card {
        background: #fff;
        border: 1px solid #e6ece8;
        overflow: hidden;
        padding: 13px;
        position: relative;
        transition: box-shadow .25s ease, border-color .25s ease, transform .5s ease;
        will-change: transform;
    }

    .ete-rank-card.score-updated .ete-total-score { animation: eteScoreFlash .7s ease; }
    .ete-rank-card.is-entering { animation: eteCardEnter .45s ease both; }

    .ete-rank-card.is-active {
        border-color: #35a66d;
        box-shadow: 0 12px 34px rgba(22, 128, 75, .17);
    }

    .ete-rank-card.is-active::before {
        background: var(--board-green);
        content: "";
        height: 100%;
        left: 0;
        position: absolute;
        top: 0;
        width: 5px;
    }

    .ete-card-top {
        align-items: center;
        display: flex;
        gap: 10px;
    }

    .ete-avatar {
        align-items: center;
        background: linear-gradient(145deg, #edf3ef, #dce8e1);
        border: 3px solid #fff;
        border-radius: 50%;
        box-shadow: 0 3px 13px rgba(25, 65, 43, .12);
        color: #819188;
        display: flex;
        flex: 0 0 46px;
        font-size: 1.25rem;
        height: 46px;
        justify-content: center;
        width: 46px;
    }

    .ete-applicant-info {
        min-width: 0;
        padding-top: 0;
    }

    .ete-applicant-info h2 {
        color: var(--board-dark);
        font-size: .9rem;
        font-weight: 800;
        margin: 0 0 4px;
        overflow-wrap: anywhere;
    }

    .ete-applicant-number,
    .ete-applicant-email {
        align-items: center;
        color: var(--board-muted);
        display: flex;
        font-size: .72rem;
        gap: 5px;
        line-height: 1.3;
        min-width: 0;
    }

    .ete-applicant-email { margin-top: 2px; }

    .ete-contact-text {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .ete-copy-btn {
        align-items: center;
        background: transparent;
        border: 0;
        border-radius: 5px;
        color: #9aa7a0;
        cursor: pointer;
        display: inline-flex;
        flex: 0 0 auto;
        font-size: .7rem;
        height: 18px;
        justify-content: center;
        padding: 0;
        transition: color .15s ease, background .15s ease;
        width: 18px;
    }

    .ete-copy-btn:hover { background: #e8f6ee; color: var(--board-green); }
    .ete-copy-btn.is-copied { color: var(--board-green); }

    .ete-rank-badge {
        align-items: center;
        background: #eef2f0;
        border-radius: 9px;
        color: #526159;
        display: flex;
        font-size: .72rem;
        font-weight: 800;
        justify-content: center;
        margin-left: auto;
        min-height: 34px;
        min-width: 38px;
        padding: 5px;
    }

    .ete-rank-card.rank-1 .ete-rank-badge {
        background: #fff2bf;
        color: #8a6500;
    }

    .ete-rank-card.rank-2 .ete-rank-badge {
        background: #e8edf1;
        color: #52616c;
    }

    .ete-rank-card.rank-3 .ete-rank-badge {
        background: #f5dfcf;
        color: #8c532d;
    }

    .ete-total-row {
        align-items: flex-end;
        border-bottom: 1px solid #edf1ee;
        display: flex;
        justify-content: space-between;
        margin: 11px 0 10px;
        padding-bottom: 10px;
    }

    .ete-total-score {
        color: var(--board-green);
        font-size: 1.55rem;
        font-weight: 900;
        line-height: 1;
    }

    .ete-score-grid {
        display: grid;
        gap: 5px;
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .ete-score-item {
        background: var(--board-surface);
        border-radius: 8px;
        padding: 6px 4px;
        text-align: center;
    }

    .ete-score-item small {
        color: var(--board-muted);
        display: block;
        font-size: .58rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    .ete-score-item strong {
        color: var(--board-dark);
        display: block;
        font-size: .82rem;
    }

    .ete-score-item.minimum-failed { background: #fdeaea; }
    .ete-score-item.minimum-failed small,
    .ete-score-item.minimum-failed strong { color: #c62828; }
    .ete-score-item.minimum-passed { background: #e8f6ee; }
    .ete-score-item.minimum-passed strong { color: var(--board-green); }

    .ete-progress-row {
        align-items: center;
        display: flex;
        gap: 10px;
        justify-content: space-between;
        margin-top: 9px;
    }

    .ete-progress-track {
        background: #e7ece9;
        border-radius: 999px;
        flex: 1;
        height: 5px;
        overflow: hidden;
    }

    .ete-progress-fill {
        background: linear-gradient(90deg, #16804b, #37ad72);
        border-radius: inherit;
        height: 100%;
        transition: width .4s ease;
    }

    .ete-cast-tag {
        background: #16804b;
        border-radius: 999px;
        color: #fff;
        display: none;
        font-size: .68rem;
        font-weight: 800;
        padding: 5px 9px;
        position: absolute;
        right: 13px;
        text-transform: uppercase;
        top: 58px;
    }

    .ete-rank-card.is-active .ete-cast-tag {
        display: inline-block;
    }

    .ete-dq-row {
        display: flex;
        justify-content: flex-end;
        margin-top: 9px;
    }

    .ete-dq-btn {
        align-items: center;
        background: #fff;
        border: 1px solid #f0b4b4;
        border-radius: 8px;
        color: #c62828;
        cursor: pointer;
        display: inline-flex;
        font-size: .68rem;
        font-weight: 800;
        gap: 5px;
        letter-spacing: .02em;
        padding: 5px 10px;
        text-transform: uppercase;
        transition: background .2s ease, color .2s ease, border-color .2s ease;
    }

    .ete-dq-btn:hover { background: #c62828; border-color: #c62828; color: #fff; }

    .ete-rank-card.is-disqualified {
        border-color: #f0b4b4;
        opacity: .82;
    }

    .ete-rank-card.is-disqualified .ete-total-score { color: #c62828; }

    .ete-dq-badge {
        background: #c62828;
        border-radius: 999px;
        color: #fff;
        font-size: .62rem;
        font-weight: 800;
        letter-spacing: .04em;
        padding: 3px 9px;
        text-transform: uppercase;
    }

    .ete-empty-state {
        background: #fff;
        border: 1px dashed #cfd9d3;
        border-radius: 18px;
        color: var(--board-muted);
        grid-column: 1 / -1;
        padding: 36px 20px;
        text-align: center;
    }

    @keyframes etePulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(34, 165, 98, .35); }
        50% { box-shadow: 0 0 0 6px rgba(34, 165, 98, 0); }
    }

    @keyframes eteScoreFlash {
        0% { background:#fff1a8; border-radius:8px; transform:scale(1); }
        45% { background:#fff1a8; transform:scale(1.12); }
        100% { background:transparent; transform:scale(1); }
    }

    @keyframes eteCardEnter {
        from { opacity:0; transform:translateY(14px) scale(.97); }
        to { opacity:1; transform:translateY(0) scale(1); }
    }

    @media (max-width: 1199.98px) {
        .ete-ranking-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 991.98px) {
        .ete-ranking-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .ete-leaderboard {
            padding-left: 8px;
            padding-right: 8px;
        }

        .ete-board-header,
        .ete-live-summary {
            align-items: stretch;
            flex-direction: column;
        }

        .ete-board-header .btn {
            width: 100%;
        }

        .ete-ranking-grid {
            grid-template-columns: 1fr;
        }

        .ete-rank-card {
            padding: 12px;
        }

        .ete-avatar {
            flex-basis: 44px;
            font-size: 1.2rem;
            height: 44px;
            width: 44px;
        }

        .ete-cast-tag {
            right: 12px;
            top: 55px;
        }
    }
    /* @dark-mode:generated - do not edit by hand, run `npm run dark-css` */
    @media screen {
        html[data-theme="dark"] .ete-leaderboard {
            --board-muted: var(--dm-text-muted);
            --board-surface: var(--dm-surface-2);
        }
        html[data-theme="dark"] .ete-board-header,
        html[data-theme="dark"] .ete-live-summary,
        html[data-theme="dark"] .ete-rank-card {
            box-shadow: 0 10px 32px rgba(0, 0, 0, 0.272);
        }
        html[data-theme="dark"] .ete-board-header {
            background: linear-gradient(135deg, #153f2b, #16804b);
            color: #fff;
        }
        html[data-theme="dark"] .ete-board-header::after {
            background: rgba(255, 255, 255, .07);
        }
        html[data-theme="dark"] .ete-live-summary {
            background: var(--dm-surface);
        }
        html[data-theme="dark"] .ete-live-indicator {
            background: #1e3b2b;
            color: var(--board-green);
        }
        html[data-theme="dark"] .ete-live-dot {
            background: #22a562;
        }
        html[data-theme="dark"] .ete-rank-card {
            background: var(--dm-surface);
            border: 1px solid var(--dm-border);
        }
        html[data-theme="dark"] .ete-rank-card.is-active {
            border-color: #35a66d;
            box-shadow: 0 12px 34px rgba(0, 0, 0, 0.488);
        }
        html[data-theme="dark"] .ete-rank-card.is-active::before {
            background: var(--board-green);
        }
        html[data-theme="dark"] .ete-avatar {
            background: linear-gradient(145deg, var(--dm-surface-2), #2c4135);
            border: 3px solid var(--dm-surface);
            box-shadow: 0 3px 13px rgba(0, 0, 0, 0.368);
            color: var(--dm-text-muted);
        }
        html[data-theme="dark"] .ete-applicant-info h2 {
            color: var(--board-dark);
        }
        html[data-theme="dark"] .ete-applicant-number,
        html[data-theme="dark"] .ete-applicant-email {
            color: var(--board-muted);
        }
        html[data-theme="dark"] .ete-copy-btn {
            background: transparent;
            color: #9aa7a0;
        }
        html[data-theme="dark"] .ete-copy-btn:hover {
            background: #203a2c;
            color: var(--board-green);
        }
        html[data-theme="dark"] .ete-copy-btn.is-copied {
            color: var(--board-green);
        }
        html[data-theme="dark"] .ete-rank-badge {
            background: var(--dm-surface-2);
            color: var(--dm-text-2);
        }
        html[data-theme="dark"] .ete-rank-card.rank-1 .ete-rank-badge {
            background: #4c491e;
            color: #e7cb7e;
        }
        html[data-theme="dark"] .ete-rank-card.rank-2 .ete-rank-badge {
            background: #2b3b3f;
            color: var(--dm-text-2);
        }
        html[data-theme="dark"] .ete-rank-card.rank-3 .ete-rank-badge {
            background: #493721;
            color: #daab8b;
        }
        html[data-theme="dark"] .ete-total-row {
            border-bottom: 1px solid var(--dm-border);
        }
        html[data-theme="dark"] .ete-total-score {
            color: var(--board-green);
        }
        html[data-theme="dark"] .ete-score-item {
            background: var(--board-surface);
        }
        html[data-theme="dark"] .ete-score-item small {
            color: var(--board-muted);
        }
        html[data-theme="dark"] .ete-score-item strong {
            color: var(--board-dark);
        }
        html[data-theme="dark"] .ete-score-item.minimum-failed {
            background: #38221d;
        }
        html[data-theme="dark"] .ete-score-item.minimum-failed small,
        html[data-theme="dark"] .ete-score-item.minimum-failed strong {
            color: #e58080;
        }
        html[data-theme="dark"] .ete-score-item.minimum-passed {
            background: #203a2c;
        }
        html[data-theme="dark"] .ete-score-item.minimum-passed strong {
            color: var(--board-green);
        }
        html[data-theme="dark"] .ete-progress-track {
            background: var(--dm-surface-3);
        }
        html[data-theme="dark"] .ete-progress-fill {
            background: linear-gradient(90deg, #16804b, #37ad72);
        }
        html[data-theme="dark"] .ete-cast-tag {
            background: #16804b;
            color: #fff;
        }
        html[data-theme="dark"] .ete-dq-btn {
            background: var(--dm-surface);
            border: 1px solid #632623;
            color: #e58080;
        }
        html[data-theme="dark"] .ete-dq-btn:hover {
            background: #c62828;
            border-color: #c62828;
            color: #fff;
        }
        html[data-theme="dark"] .ete-rank-card.is-disqualified {
            border-color: #632623;
        }
        html[data-theme="dark"] .ete-rank-card.is-disqualified .ete-total-score {
            color: #e58080;
        }
        html[data-theme="dark"] .ete-dq-badge {
            background: #c62828;
            color: #fff;
        }
        html[data-theme="dark"] .ete-empty-state {
            background: var(--dm-surface);
            border: 1px dashed var(--dm-border-strong);
            color: var(--board-muted);
        }
    }
    /* @dark-mode:end */
</style>

<div class="container-fluid ete-leaderboard">
    <div class="ete-board-header">
        <div>
            <small class="text-white-50">ETE Candidate Results</small>
            <h1><i class="fas fa-ranking-star mr-2"></i>{{ $ete->job->title ?? 'Applicant Ranking' }}</h1>
            @if($ete->job && $ete->job->plantilla_item_no)
                <small class="text-white-50">{{ $ete->job->plantilla_item_no }}</small>
            @endif
        </div>
        <a href="{{ route('eteEvaluationShow', $ete->id) }}" class="btn btn-light">
            <i class="fas fa-arrow-left mr-1"></i> Back to Evaluation
        </a>
    </div>

    <div class="ete-live-summary">
        <div>
            <small class="text-muted">Scoring access</small>
            <strong class="d-block">All candidates are ranked from the single admin rating.</strong>
        </div>
        <span class="ete-live-indicator">
            <span class="ete-live-dot"></span>
            Current results
        </span>
    </div>

    <div id="rankingBoard" class="ete-ranking-grid">
        @include('partials.skeleton', ['type' => 'cards', 'count' => 8, 'class' => 'sk-board-card ete-empty-state', 'label' => 'Loading applicant rankings...'])
    </div>
</div>

{{-- Disqualification Reason Modal (shortcut to the same DQ action as the applicant list) --}}
<div class="modal fade" id="eteDqModal" tabindex="-1" role="dialog" aria-labelledby="eteDqModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content border-0 shadow rounded">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title font-weight-bold" id="eteDqModalLabel">
          <i class="fas fa-times-circle mr-2"></i> Disqualify Applicant
        </h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <form method="POST" action="{{ route('updateStatus') }}">
        @csrf
        <input type="hidden" name="id" id="eteDqAppId">
        <input type="hidden" name="status" value="3">

        <div class="modal-body">
          <p class="mb-2 text-muted small">
            Disqualifying <strong id="eteDqAppName">this applicant</strong>. An email notification will be sent, and the
            applicant will be removed from the qualified pool — the same action used in the applicant list.
          </p>
          <div class="form-group mb-0">
            <label for="eteDqReason">Reason for Disqualification <span class="text-danger">*</span></label>
            <textarea name="reason" id="eteDqReason" class="form-control" rows="3" placeholder="Enter reason..." required></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">
            <i class="fas fa-times"></i> Cancel
          </button>
          <button type="submit" class="btn btn-danger">
            <i class="fas fa-check"></i> Confirm Disqualification
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Uses the page's single jQuery (loaded via masterScript). Waiting for DOMContentLoaded
// guarantees jQuery, select2 and bootstrap (all deferred) are ready.
document.addEventListener('DOMContentLoaded', function () {
    const board = document.getElementById('rankingBoard');
    const previousScores = {};
    let rankingRequestRunning = false;

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : value).html();
    }

    function copyButton(value, label) {
        if (value == null || value === '') return '';
        return `<button type="button" class="ete-copy-btn"
                    data-copy="${escapeHtml(value)}"
                    title="Copy ${escapeHtml(label)}"
                    aria-label="Copy ${escapeHtml(label)}">
                    <i class="far fa-copy"></i>
                </button>`;
    }

    function rankLabel(rank) {
        if (rank === 1) return '<i class="fas fa-crown"></i>&nbsp; 1';
        if (rank === 2) return '<i class="fas fa-medal"></i>&nbsp; 2';
        if (rank === 3) return '<i class="fas fa-award"></i>&nbsp; 3';
        return '#' + rank;
    }

    function cardMarkup(item, rank) {
        const progress = item.completed ? 100 : 0;
        const dqBadge = item.disqualified
            ? '<span class="ete-dq-badge"><i class="fas fa-ban mr-1"></i>Disqualified</span>'
            : '';
        let dqRow = '';
        if (item.can_dq && !item.disqualified) {
            dqRow = `
                <div class="ete-dq-row">
                    <button type="button"
                            class="ete-dq-btn"
                            data-toggle="modal"
                            data-target="#eteDqModal"
                            data-application-id="${escapeHtml(item.application_id)}"
                            data-name="${escapeHtml(item.name)}">
                        <i class="fas fa-ban"></i> DQ
                    </button>
                </div>`;
        }

        return `
            <div class="ete-card-top">
                <div class="ete-avatar" aria-label="Applicant profile placeholder">
                    <i class="fas fa-user"></i>
                </div>
                <div class="ete-applicant-info">
                    <h2>${escapeHtml(item.name)}</h2>
                    <div class="ete-applicant-number">
                        <span class="ete-contact-text" title="${escapeHtml(item.app_number)}">${escapeHtml(item.app_number)}</span>
                        ${copyButton(item.app_number, 'application number')}
                    </div>
                    ${item.email ? `
                    <div class="ete-applicant-email">
                        <i class="far fa-envelope"></i>
                        <span class="ete-contact-text" title="${escapeHtml(item.email)}">${escapeHtml(item.email)}</span>
                        ${copyButton(item.email, 'email')}
                    </div>` : ''}
                </div>
                <div class="ete-rank-badge">${rankLabel(rank)}</div>
            </div>
            <div class="ete-total-row">
                <div>
                    <small class="text-muted d-block">Total rating</small>
                    <strong class="ete-total-score">${escapeHtml(item.total_score)}</strong>
                </div>
                ${dqBadge || `<small class="text-muted">Rank ${rank}</small>`}
            </div>
            <div class="ete-score-grid">
                <div class="ete-score-item ${Number(item.requirements_met) === 4 ? 'minimum-passed' : 'minimum-failed'}"><small>Minimum</small><strong>${escapeHtml(item.minimum_score)}</strong></div>
                <div class="ete-score-item"><small>Education</small><strong>${escapeHtml(item.education_score)}</strong></div>
                <div class="ete-score-item"><small>Training</small><strong>${escapeHtml(item.training_score)}</strong></div>
                <div class="ete-score-item"><small>Experience</small><strong>${escapeHtml(item.experience_score)}</strong></div>
            </div>
            <div class="ete-progress-row">
                <div class="ete-progress-track">
                    <div class="ete-progress-fill" style="width: ${progress}%"></div>
                </div>
                <small class="text-muted">${item.completed ? 'Rated' : 'Not rated'}</small>
            </div>
            ${dqRow}
        `;
    }

    function renderRanking(response) {
        if (!response.success || !response.data || response.data.length === 0) {
            board.innerHTML = `
                <div class="ete-empty-state">
                    <i class="fas fa-users fa-2x mb-3"></i>
                    <div>No applicant ratings are available yet.</div>
                </div>`;
            return;
        }

        const oldPositions = {};
        board.querySelectorAll('.ete-rank-card').forEach(function (card) {
            oldPositions[card.dataset.applicationId] = card.getBoundingClientRect();
        });

        board.querySelectorAll('.ete-empty-state').forEach(function (empty) {
            empty.remove();
        });

        const seen = {};

        // Create / update cards. The card's innerHTML is only rebuilt when its data
        // actually changes (tracked via a signature). This is what keeps the DQ and
        // copy buttons clickable — the 0.5s poll no longer destroys them every tick.
        response.data.forEach(function (item, index) {
            const rank = index + 1;
            const id = String(item.application_id);
            seen[id] = true;

            let card = board.querySelector('[data-application-id="' + id + '"]');
            const isNewCard = !card;

            if (!card) {
                card = document.createElement('article');
                card.className = 'ete-rank-card';
                card.dataset.applicationId = id;
                board.appendChild(card);
            }

            const signature = [
                item.name, item.app_number, item.email, item.total_score,
                item.minimum_score, item.education_score, item.training_score,
                item.experience_score, item.requirements_met, rank,
                item.completed ? 1 : 0, item.disqualified ? 1 : 0, item.can_dq ? 1 : 0
            ].join('|');

            const newScore = Number(item.total_raw);
            const scoreChanged = Object.prototype.hasOwnProperty.call(previousScores, id)
                && previousScores[id] !== newScore;
            previousScores[id] = newScore;

            // Class state is cheap and does not remove child nodes.
            card.className = 'ete-rank-card rank-' + rank;
            if (item.disqualified) card.classList.add('is-disqualified');
            if (isNewCard) card.classList.add('is-entering');
            if (scoreChanged) card.classList.add('score-updated');

            if (card.dataset.signature !== signature) {
                card.innerHTML = cardMarkup(item, rank);
                card.dataset.signature = signature;
            }
        });

        // Drop cards whose applicant is no longer in the payload.
        board.querySelectorAll('.ete-rank-card').forEach(function (card) {
            if (!seen[card.dataset.applicationId]) card.remove();
        });

        // Reorder to match ranking, moving only cards that are out of place so an
        // untouched card is never detached (which would also interrupt a click).
        response.data.forEach(function (item, index) {
            const card = board.querySelector('[data-application-id="' + String(item.application_id) + '"]');
            if (!card) return;
            if (board.children[index] !== card) {
                board.insertBefore(card, board.children[index] || null);
            }
        });

        board.querySelectorAll('.ete-rank-card').forEach(function (card) {
            const oldPosition = oldPositions[card.dataset.applicationId];
            if (!oldPosition) return;

            const newPosition = card.getBoundingClientRect();
            const deltaX = oldPosition.left - newPosition.left;
            const deltaY = oldPosition.top - newPosition.top;

            if (deltaX || deltaY) {
                card.style.transition = 'none';
                card.style.transform = 'translate(' + deltaX + 'px, ' + deltaY + 'px)';
                card.getBoundingClientRect();
                requestAnimationFrame(function () {
                    card.style.transition = 'transform .55s cubic-bezier(.22,.8,.28,1), box-shadow .25s ease, border-color .25s ease';
                    card.style.transform = '';
                });
            }
        });

    }

    function loadConsolidatedRanking() {
        if (rankingRequestRunning || document.hidden) return;
        rankingRequestRunning = true;
        $.ajax({
            url: "{{ route('eteConsolidatedData', $ete->id) }}",
            method: 'GET',
            cache: false
        }).done(renderRanking).always(function () {
            rankingRequestRunning = false;
        });
    }

    // DQ shortcut: populate the reason modal from the clicked card.
    // Delegated so it keeps working after the board re-renders.
    $('#rankingBoard').on('click', '.ete-dq-btn', function () {
        $('#eteDqAppId').val($(this).data('application-id'));
        $('#eteDqAppName').text($(this).data('name') || 'this applicant');
        $('#eteDqReason').val('');
    });

    // Copy application number / email. Delegated so it survives re-renders.
    $('#rankingBoard').on('click', '.ete-copy-btn', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const btn = this;
        const text = String($(btn).data('copy') == null ? '' : $(btn).data('copy'));
        if (!text) return;

        copyText(text).then(function () {
            const icon = btn.querySelector('i');
            btn.classList.add('is-copied');
            if (icon) { icon.classList.remove('fa-copy'); icon.classList.add('fa-check'); }
            setTimeout(function () {
                btn.classList.remove('is-copied');
                if (icon) { icon.classList.remove('fa-check'); icon.classList.add('fa-copy'); }
            }, 1200);
        });
    });

    function copyText(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text).catch(function () {
                return fallbackCopy(text);
            });
        }
        return fallbackCopy(text);
    }

    function fallbackCopy(text) {
        return new Promise(function (resolve) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.focus();
            ta.select();
            try { document.execCommand('copy'); } catch (err) {}
            document.body.removeChild(ta);
            resolve();
        });
    }

    loadConsolidatedRanking();
    window.setInterval(loadConsolidatedRanking, 500);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) loadConsolidatedRanking();
    });
});
</script>
@endsection
