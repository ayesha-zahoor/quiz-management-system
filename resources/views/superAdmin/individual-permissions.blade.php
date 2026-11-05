{{-- resources/views/superAdmin/individual-permissions.blade.php
     Block specific permissions for ONE user. The user keeps everything their role gives,
     minus what is switched off here.
     API: GET /api/permission-users?search=&role=   GET/PUT /api/users/{id}/permissions
     The sidebar comes from layouts/app.blade.php, so there is no @section('sidebar') here. --}}
@extends('layouts.app')

@section('title', 'Individual Permissions')
@section('user-role', 'Platform Administrator')
@section('page-title', 'Individual Permissions')
@section('page-description', 'Block specific permissions for one user')

@section('content')
<div class="ip">

    <div id="ipToast" class="ip-toast" role="status" aria-live="polite"></div>

    {{-- ============ Left: who? ============ --}}
    <aside class="ip-users">
        <div class="ip-users-head">
            <div class="ip-users-title">
                <h2>Users</h2>
                <span id="userCount" class="ip-count">…</span>
            </div>

            <div class="ip-search">
                <i class="bi bi-search"></i>
                <input type="search" id="userSearch" placeholder="Search name or email" autocomplete="off" aria-label="Search users">
            </div>

            <div class="ip-chips" id="roleChips" role="group" aria-label="Filter by role">
                <button type="button" class="ip-chip active" data-role="">All</button>
            </div>
        </div>

        <div class="ip-list" id="userList">
            <div class="ip-lines"><span></span><span></span><span></span><span></span></div>
        </div>
    </aside>

    {{-- ============ Right: what can they do? ============ --}}
    <section class="ip-main">

        <div class="ip-empty" id="mainEmpty">
            <div class="ip-empty-icon"><i class="bi bi-person-lock"></i></div>
            <h3>Pick a user to begin</h3>
            <p>Choose someone from the list. You will see what their role allows, and you can block anything you do not want them to use.</p>
        </div>

        <div class="ip-empty" id="mainLoading" hidden>
            <div class="spinner-border text-secondary" role="status"></div>
            <p>Loading permissions…</p>
        </div>

        <div class="ip-empty" id="mainError" hidden>
            <div class="ip-empty-icon ip-empty-icon-err"><i class="bi bi-exclamation-triangle"></i></div>
            <h3>Permissions could not be loaded</h3>
            <p id="mainErrorText"></p>
        </div>

        <div id="mainBody" hidden>

            {{-- Who is selected + totals --}}
            <div class="ip-profile">
                <span class="ip-avatar ip-avatar-lg" id="selAvatar"></span>
                <div class="ip-profile-info">
                    <h2 id="selName"></h2>
                    <p id="selEmail"></p>
                    <span id="selRole" class="ip-role"></span>
                </div>
                <div class="ip-tally">
                    <div class="ip-tally-nums">
                        <span><b id="sumAllowed">0</b> allowed</span>
                        <span class="blocked"><b id="sumBlocked">0</b> blocked</span>
                    </div>
                    <div class="ip-bar"><i id="sumBar"></i></div>
                </div>
            </div>

            <div class="ip-help">
                <i class="bi bi-info-circle"></i>
                <div>
                    Every switch starts <b>on</b>, because it comes from the user's role.
                    Turn one <b>off</b> to block it for this user only. Other users with the same role are not affected.
                </div>
            </div>

            <div class="ip-toolbar">
                <div class="ip-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="permSearch" placeholder="Find a permission" autocomplete="off" aria-label="Find a permission">
                </div>
                <label class="ip-check">
                    <input type="checkbox" id="blockedOnly">
                    <span>Show blocked only</span>
                </label>
                <button type="button" class="ip-link" id="resetAll"><i class="bi bi-arrow-counterclockwise"></i> Allow everything</button>
            </div>

            <div id="groups"></div>
            <div id="noMatch" class="ip-nomatch" hidden>No permissions match your filter.</div>
        </div>

        {{-- Appears only when something changed --}}
        <div class="ip-savebar" id="saveBar" hidden>
            <span class="ip-save-dot"></span>
            <div class="ip-save-text">
                <strong id="saveHeadline"></strong>
                <span>Changes apply to this user as soon as you save.</span>
            </div>
            <button type="button" class="ip-btn ip-btn-light" id="discardBtn">Discard</button>
            <button type="button" class="ip-btn ip-btn-lime" id="saveBtn"><i class="bi bi-check2-circle"></i> Save changes</button>
        </div>

    </section>
</div>
@endsection

@push('styles')
<style>
    .ip {
        --ink: #0f172a; --muted: #64748b; --line: #e4e9f0; --soft: #f3f6fa;
        --ok: #15803d; --ok-soft: #e9f7ef; --bad: #dc2626; --bad-soft: #fef0f0;
        --warn: #d97706; --warn-soft: #fff5e1; --warn-line: #f2d392;
        display: grid; grid-template-columns: 340px minmax(0, 1fr); gap: 22px; align-items: start;
        color: var(--ink);
    }
    .ip [hidden] { display: none !important; }
    .ip h2, .ip h3, .ip p { margin: 0; }
    .ip button { font-family: inherit; }
    .ip button:focus-visible, .ip input:focus-visible { outline: 3px solid rgba(132, 204, 22, .55); outline-offset: 2px; }

    /* ---------- Left: users ---------- */
    .ip-users {
        position: sticky; top: 100px; display: flex; flex-direction: column; max-height: calc(100vh - 126px);
        background: #fff; border: 1px solid var(--line); border-radius: 20px; box-shadow: var(--shadow-sm); overflow: hidden;
    }
    .ip-users-head { padding: 20px 18px 14px; border-bottom: 1px solid var(--line); }
    .ip-users-title { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
    .ip-users-title h2 { font-size: 18px; font-weight: 800; letter-spacing: -.2px; }
    .ip-count { padding: 3px 10px; border-radius: 999px; background: var(--lime-light); color: #3f6212; font-size: 12px; font-weight: 700; }

    .ip-search { position: relative; flex: 1 1 220px; min-width: 0; }
    .ip-search i { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: var(--muted); pointer-events: none; }
    .ip-search input { width: 100%; height: 42px; padding: 0 14px 0 38px; border: 1px solid var(--line); border-radius: 12px; background: var(--soft); font: inherit; font-size: 14px; color: var(--ink); transition: background .15s, border-color .15s; }
    .ip-search input:focus { outline: 0; background: #fff; border-color: var(--lime-dark); box-shadow: 0 0 0 3px rgba(132, 204, 22, .2); }

    .ip-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 12px; }
    .ip-chip { padding: 6px 13px; border: 1px solid var(--line); border-radius: 999px; background: #fff; font-size: 12.5px; font-weight: 700; color: var(--muted); cursor: pointer; transition: border-color .15s, background .15s, color .15s; }
    .ip-chip:hover { border-color: var(--lime); color: var(--ink); }
    .ip-chip.active { background: var(--navy); border-color: var(--navy); color: #fff; }

    .ip-list { flex: 1; min-height: 140px; padding: 8px; overflow-y: auto; }

    .ip-user {
        display: flex; align-items: center; gap: 12px; width: 100%; padding: 11px 12px; margin-bottom: 3px;
        border: 0; border-left: 3px solid transparent; border-radius: 12px; background: transparent; text-align: left; cursor: pointer;
        transition: background .15s;
    }
    .ip-user:hover { background: #f8fafc; }
    .ip-user.active { background: var(--lime-light); border-left-color: var(--lime-dark); }
    .ip-user-info { flex: 1; min-width: 0; }
    .ip-user-info strong, .ip-user-info small { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ip-user-info strong { font-size: 14px; font-weight: 700; }
    .ip-user-info small { margin-top: 1px; font-size: 12px; color: var(--muted); }
    .ip-user-tags { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 7px; }

    .ip-avatar { flex: 0 0 auto; display: grid; place-items: center; width: 40px; height: 40px; border-radius: 50%; background: var(--navy); color: var(--lime); font-size: 13px; font-weight: 800; }
    .ip-avatar-lg { width: 58px; height: 58px; font-size: 19px; }

    .ip-role { display: inline-block; padding: 3px 10px; border-radius: 999px; background: #eef2f7; color: #475569; font-size: 11.5px; font-weight: 700; }
    .ip-role-institute_admin { background: var(--lime-light); color: #3f6212; }
    .ip-role-teacher { background: #e0efff; color: #1e5a9c; }
    .ip-role-student { background: #fff0d6; color: #92500a; }
    .ip-tag-blocked { display: inline-block; padding: 3px 10px; border-radius: 999px; background: var(--bad-soft); color: var(--bad); font-size: 11.5px; font-weight: 700; }

    .ip-note { padding: 34px 16px; text-align: center; color: var(--muted); font-size: 13.5px; }
    .ip-note i { display: block; margin-bottom: 8px; font-size: 28px; opacity: .55; }
    .ip-lines { display: grid; gap: 10px; padding: 6px; }
    .ip-lines span { display: block; height: 58px; border-radius: 12px; background: linear-gradient(90deg, #f1f5f9 25%, #f8fafc 50%, #f1f5f9 75%); background-size: 200% 100%; animation: ipShimmer 1.3s infinite linear; }
    @keyframes ipShimmer { to { background-position: -200% 0; } }

    /* ---------- Right: empty states ---------- */
    .ip-main { min-width: 0; }
    .ip-empty {
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px;
        min-height: 460px; padding: 40px; text-align: center; color: var(--muted);
        background: #fff; border: 1px dashed #cdd6e2; border-radius: 20px;
    }
    .ip-empty h3 { font-size: 18px; font-weight: 800; color: var(--ink); }
    .ip-empty p { max-width: 380px; font-size: 14px; line-height: 1.6; }
    .ip-empty-icon { display: grid; place-items: center; width: 74px; height: 74px; margin-bottom: 6px; border-radius: 22px; background: var(--lime-light); color: #3f6212; font-size: 32px; }
    .ip-empty-icon-err { background: var(--bad-soft); color: var(--bad); }

    /* ---------- Profile ---------- */
    .ip-profile {
        display: flex; align-items: center; gap: 18px; padding: 22px 24px; margin-bottom: 14px;
        background: #fff; border: 1px solid var(--line); border-radius: 20px; box-shadow: var(--shadow-sm);
    }
    .ip-profile-info { flex: 1; min-width: 0; }
    .ip-profile-info h2 { font-size: 21px; font-weight: 800; letter-spacing: -.3px; overflow-wrap: anywhere; }
    .ip-profile-info p { margin: 2px 0 9px; font-size: 13.5px; color: var(--muted); overflow-wrap: anywhere; }

    .ip-tally { flex: 0 0 220px; }
    .ip-tally-nums { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px; color: var(--muted); }
    .ip-tally-nums b { font-size: 22px; font-weight: 800; color: var(--ok); font-variant-numeric: tabular-nums; }
    .ip-tally-nums .blocked b { color: var(--bad); }
    .ip-bar { height: 8px; border-radius: 99px; background: #fbd5d5; overflow: hidden; }
    .ip-bar i { display: block; width: 0; height: 100%; border-radius: 99px; background: var(--ok); transition: width .3s ease; }

    .ip-help { display: flex; gap: 12px; align-items: flex-start; margin-bottom: 14px; padding: 13px 16px; border-radius: 14px; background: #f0f5ff; border: 1px solid #d3e0ff; color: #2c4a94; font-size: 13.5px; line-height: 1.55; }
    .ip-help i { margin-top: 2px; font-size: 16px; }

    /* ---------- Toolbar ---------- */
    .ip-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; margin-bottom: 14px; padding: 12px 16px; background: #fff; border: 1px solid var(--line); border-radius: 16px; }
    .ip-toolbar .ip-search { max-width: 340px; }
    .ip-check { display: inline-flex; align-items: center; gap: 9px; margin: 0; font-size: 13.5px; font-weight: 600; cursor: pointer; white-space: nowrap; }
    .ip-check input { width: 18px; height: 18px; margin: 0; accent-color: var(--ok); cursor: pointer; }
    .ip-link { margin-left: auto; border: 0; background: none; padding: 6px 8px; border-radius: 8px; font-size: 13px; font-weight: 700; color: var(--muted); cursor: pointer; }
    .ip-link:hover { background: var(--soft); color: var(--ink); }

    /* ---------- Module cards ---------- */
    .ip-group { margin-bottom: 14px; background: #fff; border: 1px solid var(--line); border-radius: 18px; box-shadow: var(--shadow-sm); overflow: hidden; }
    .ip-group-head { display: flex; align-items: center; gap: 13px; padding: 15px 20px; background: #f8fafc; border-bottom: 1px solid var(--line); }
    .ip-group-icon { display: grid; place-items: center; flex: 0 0 auto; width: 38px; height: 38px; border-radius: 11px; background: var(--lime-light); color: #3f6212; font-size: 17px; }
    .ip-group-head h3 { font-size: 15px; font-weight: 800; }
    .ip-group-head small { display: block; margin-top: 1px; font-size: 12px; color: var(--muted); }
    .ip-group-title { flex: 1; min-width: 0; }
    .ip-group-actions { display: flex; gap: 6px; }
    .ip-group-actions button { padding: 6px 11px; border: 1px solid var(--line); border-radius: 9px; background: #fff; font-size: 12px; font-weight: 700; color: var(--muted); cursor: pointer; }
    .ip-group-actions button:hover { color: var(--ink); border-color: #c8d2e0; }

    .ip-row { position: relative; display: flex; align-items: center; gap: 16px; padding: 15px 20px; border-top: 1px solid #f0f3f8; transition: background .15s; }
    .ip-group-head + .ip-row { border-top: 0; }
    .ip-row:hover { background: #fbfdf8; }
    .ip-row.is-blocked { background: #fffafa; }
    .ip-row.changed::before { content: ""; position: absolute; left: 0; top: 10px; bottom: 10px; width: 4px; border-radius: 0 4px 4px 0; background: var(--warn); }
    .ip-row-text { flex: 1; min-width: 0; }
    .ip-row-name { font-size: 14.5px; font-weight: 700; }
    .ip-row-desc { margin-top: 2px; font-size: 12.5px; color: var(--muted); }
    .ip-row.is-blocked .ip-row-name { color: #7f1d1d; }

    .ip-state { width: 66px; text-align: right; font-size: 12.5px; font-weight: 800; color: var(--ok); }
    .ip-row.is-blocked .ip-state { color: var(--bad); }

    /* Switch */
    .ip-switch { position: relative; flex: 0 0 auto; display: inline-block; width: 50px; height: 28px; margin: 0; cursor: pointer; }
    .ip-switch input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; z-index: 1; }
    .ip-track { position: absolute; inset: 0; border-radius: 99px; background: #d3dae5; transition: background .2s; }
    .ip-track::after { content: ""; position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; border-radius: 50%; background: #fff; box-shadow: 0 1px 4px rgba(15, 23, 42, .3); transition: transform .2s; }
    .ip-switch input:checked + .ip-track { background: var(--ok); }
    .ip-switch input:checked + .ip-track::after { transform: translateX(22px); }
    .ip-switch input:not(:checked) + .ip-track { background: #f0a3a3; }
    .ip-switch input:focus-visible + .ip-track { outline: 3px solid rgba(132, 204, 22, .55); outline-offset: 2px; }

    .ip-nomatch { padding: 36px 16px; text-align: center; color: var(--muted); }

    /* ---------- Save bar ---------- */
    .ip-savebar {
        position: sticky; bottom: 18px; z-index: 30; display: flex; align-items: center; gap: 12px;
        margin-top: 18px; padding: 12px 14px 12px 20px; border-radius: 18px;
        background: var(--navy); color: #fff; box-shadow: 0 20px 44px -14px rgba(11, 17, 32, .6); animation: ipUp .25s ease;
    }
    @keyframes ipUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
    .ip-save-dot { flex: 0 0 auto; width: 10px; height: 10px; border-radius: 50%; background: #fbbf24; box-shadow: 0 0 0 5px rgba(251, 191, 36, .22); }
    .ip-save-text { flex: 1; min-width: 0; }
    .ip-save-text strong { display: block; font-size: 14px; }
    .ip-save-text span { font-size: 12px; color: #a9b4c6; }
    .ip-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 42px; padding: 0 20px; border: 1px solid transparent; border-radius: 12px; font-size: 13px; font-weight: 700; white-space: nowrap; cursor: pointer; transition: background .15s, transform .15s; }
    .ip-btn:active:not(:disabled) { transform: scale(.98); }
    .ip-btn:disabled { opacity: .55; cursor: not-allowed; }
    .ip-btn-light { background: rgba(255, 255, 255, .1); border-color: rgba(255, 255, 255, .18); color: #fff; }
    .ip-btn-light:hover:not(:disabled) { background: rgba(255, 255, 255, .18); }
    .ip-btn-lime { background: var(--lime); border-color: var(--lime); color: var(--navy); }
    .ip-btn-lime:hover:not(:disabled) { background: #96dc2a; }

    /* ---------- Toast ---------- */
    .ip-toast { position: fixed; top: 94px; right: 28px; z-index: 1100; max-width: 380px; padding: 13px 18px; border-left: 4px solid var(--lime); border-radius: 12px; background: var(--navy); color: #fff; font-size: 13.5px; font-weight: 600; box-shadow: 0 16px 36px -12px rgba(11, 17, 32, .55); opacity: 0; transform: translateY(-8px); pointer-events: none; transition: opacity .2s, transform .2s; }
    .ip-toast.show { opacity: 1; transform: none; }
    .ip-toast.err { border-left-color: #f87171; }

    /* ---------- Responsive ---------- */
    @media (max-width: 1100px) { .ip { grid-template-columns: 300px minmax(0, 1fr); } .ip-tally { flex-basis: 170px; } }
    @media (max-width: 900px) {
        .ip { grid-template-columns: 1fr; }
        .ip-users { position: static; max-height: 380px; }
        .ip-empty { min-height: 300px; }
    }
    @media (max-width: 640px) {
        .ip-profile { flex-wrap: wrap; padding: 18px; }
        .ip-tally { flex-basis: 100%; }
        .ip-toolbar { padding: 12px; }
        .ip-link { margin-left: 0; }
        .ip-group-actions { display: none; }
        .ip-row { gap: 12px; padding: 14px 16px; }
        .ip-state { display: none; }
        .ip-savebar { flex-wrap: wrap; bottom: 10px; }
        .ip-save-text { flex-basis: calc(100% - 30px); }
        .ip-savebar .ip-btn { flex: 1; }
        .ip-toast { left: 14px; right: 14px; max-width: none; }
    }
    @media (prefers-reduced-motion: reduce) { .ip *, .ip-savebar { animation: none !important; transition: none !important; } }
</style>
@endpush

@push('scripts')
<script>
$(function () {
    const token = localStorage.getItem('api_token');
    const headers = { Authorization: 'Bearer ' + token, Accept: 'application/json' };

    const ICONS = {
        classes: 'bi-easel2', subjects: 'bi-book', teachers: 'bi-person-workspace', students: 'bi-mortarboard',
        results: 'bi-bar-chart-line', quizzes: 'bi-patch-question', questions: 'bi-question-circle',
        options: 'bi-ui-checks', 'quiz attempts': 'bi-pencil-square', reports: 'bi-graph-up'
    };

    let users = [];
    let selectedUser = null;
    let permissions = [];          // the role's permissions, ids are numbers
    let original = new Set();      // ids that are BLOCKED right now (as saved)
    let draft = new Set();         // ids that are BLOCKED in the editor
    let usersReq = null, searchTimer = null, toastTimer = null, saving = false;

    // ---------- helpers ----------
    const esc = v => $('<div>').text(v == null ? '' : v).html();
    const initials = n => (String(n || '?').trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('') || '?').toUpperCase();
    const roleName = r => { const t = String(r || 'No role').replace(/_/g, ' '); return t.charAt(0).toUpperCase() + t.slice(1); };
    const permLabel = p => { const t = String(p.name).replace(/_/g, ' '); return t.charAt(0).toUpperCase() + t.slice(1); };
    const iconFor = m => ICONS[String(m || '').toLowerCase()] || 'bi-folder2';
    const changedIds = () => permissions.filter(p => original.has(p.id) !== draft.has(p.id)).map(p => p.id);

    function toast(text, type) {
        const $t = $('#ipToast');
        $t.toggleClass('err', type === 'danger').text(text).addClass('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => $t.removeClass('show'), type === 'danger' ? 6000 : 3500);
    }

    function showMain(state, message) {
        $('#mainEmpty').prop('hidden', state !== 'empty');
        $('#mainLoading').prop('hidden', state !== 'loading');
        $('#mainError').prop('hidden', state !== 'error');
        $('#mainErrorText').text(message || '');
        $('#mainBody').prop('hidden', state !== 'ready');
        if (state !== 'ready') $('#saveBar').prop('hidden', true);
    }

    // ---------- users (left) ----------
    function fillRoleChips(roles) {
        if ($('#roleChips .ip-chip').length > 1) return;
        roles.forEach(role => $('#roleChips').append(
            $('<button>', { type: 'button', class: 'ip-chip', 'data-role': role, text: roleName(role) })
        ));
    }

    function loadUsers() {
        if (usersReq) usersReq.abort();

        usersReq = $.ajax({
            url: '/api/permission-users', headers: headers,
            data: { search: $('#userSearch').val().trim(), role: $('#roleChips .active').data('role') || '' },
            success: function (res) {
                users = res.data || [];
                fillRoleChips(res.roles || []);
                renderUsers();
            },
            error: function (xhr, status) {
                if (status === 'abort') return;
                $('#userCount').text('!');
                $('#userList').html('<div class="ip-note"><i class="bi bi-exclamation-triangle"></i>Could not load users (HTTP ' + xhr.status + ').<br>' + esc(xhr.responseJSON?.message || '') + '</div>');
            }
        });
    }

    function renderUsers() {
        $('#userCount').text(users.length);

        if (!users.length) {
            $('#userList').html('<div class="ip-note"><i class="bi bi-person-x"></i>No users match.<br>Try another name or role.</div>');
            return;
        }

        $('#userList').html(users.map(function (u) {
            const active = selectedUser && String(selectedUser.id) === String(u.id);
            return `
                <button type="button" class="ip-user ${active ? 'active' : ''}" data-id="${u.id}">
                    <span class="ip-avatar">${esc(initials(u.name))}</span>
                    <span class="ip-user-info">
                        <strong>${esc(u.name)}</strong>
                        <small>${esc(u.email)}</small>
                        <span class="ip-user-tags">
                            <span class="ip-role ip-role-${esc(u.role)}">${esc(roleName(u.role))}</span>
                            ${u.blocked_count ? `<span class="ip-tag-blocked">${u.blocked_count} blocked</span>` : ''}
                        </span>
                    </span>
                </button>`;
        }).join(''));
    }

    $('#userSearch').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadUsers, 300);
    });

    $('#roleChips').on('click', '.ip-chip', function () {
        $('#roleChips .ip-chip').removeClass('active');
        $(this).addClass('active');
        loadUsers();
    });

    $('#userList').on('click', '.ip-user', function () {
        const user = users.find(u => String(u.id) === String($(this).data('id')));
        if (!user || (selectedUser && String(selectedUser.id) === String(user.id))) return;

        if (changedIds().length && !confirm('You have unsaved changes for ' + selectedUser.name + '. Discard them?')) return;

        selectedUser = user;
        renderUsers();
        loadPermissions(user);

        if (window.innerWidth <= 900) $('.ip-main')[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    // ---------- permissions (right) ----------
    function loadPermissions(user) {
        showMain('loading');

        $.ajax({
            url: '/api/users/' + user.id + '/permissions', headers: headers,
            success: function (res) {
                if (!selectedUser || selectedUser.id !== user.id) return;   // another user was picked meanwhile

                permissions = (res.permissions || []).map(p => $.extend({}, p, { id: Number(p.id) }));
                original = new Set((res.blocked || []).map(Number));
                draft = new Set(original);

                $('#permSearch').val('');
                $('#blockedOnly').prop('checked', false);

                $('#selAvatar').text(initials(user.name));
                $('#selName').text(user.name);
                $('#selEmail').text(user.email);
                $('#selRole').attr('class', 'ip-role ip-role-' + user.role).text(roleName(user.role));

                renderGroups();
                showMain('ready');
            },
            error: function (xhr) {
                showMain('error', xhr.responseJSON?.message || 'Please try again in a moment.');
            }
        });
    }

    function rowHtml(p) {
        const blocked = draft.has(p.id);
        const search = (permLabel(p) + ' ' + p.name + ' ' + (p.description || '') + ' ' + (p.module || '')).toLowerCase();

        return `
            <div class="ip-row ${blocked ? 'is-blocked' : ''}" data-id="${p.id}" data-search="${esc(search)}">
                <div class="ip-row-text">
                    <div class="ip-row-name">${esc(permLabel(p))}</div>
                    <div class="ip-row-desc">${esc(p.description || p.name)}</div>
                </div>
                <span class="ip-state">${blocked ? 'Blocked' : 'Allowed'}</span>
                <label class="ip-switch">
                    <input type="checkbox" class="ip-sw" data-id="${p.id}" ${blocked ? '' : 'checked'} aria-label="${esc(permLabel(p))}">
                    <span class="ip-track"></span>
                </label>
            </div>`;
    }

    function renderGroups() {
        if (!permissions.length) {
            $('#groups').html('<div class="ip-empty" style="min-height:260px"><h3>No permissions yet</h3><p>This role has no permissions. Add some on the Role Permissions page first.</p></div>');
            syncAll();
            return;
        }

        const groups = {};
        permissions.forEach(p => { const m = p.module || 'Other'; (groups[m] = groups[m] || []).push(p); });

        $('#groups').html(Object.keys(groups).map(function (module) {
            return `
                <section class="ip-group">
                    <header class="ip-group-head">
                        <span class="ip-group-icon"><i class="bi ${iconFor(module)}"></i></span>
                        <div class="ip-group-title"><h3>${esc(module)}</h3><small data-count></small></div>
                        <div class="ip-group-actions">
                            <button type="button" data-bulk="allow">Allow all</button>
                            <button type="button" data-bulk="block">Block all</button>
                        </div>
                    </header>
                    ${groups[module].map(rowHtml).join('')}
                </section>`;
        }).join(''));

        syncAll();
    }

    // Change one permission (also updates the row on screen)
    function setBlocked($row, blocked) {
        const id = Number($row.data('id'));
        if (blocked) draft.add(id); else draft.delete(id);

        $row.toggleClass('is-blocked', blocked)
            .toggleClass('changed', original.has(id) !== blocked)
            .find('.ip-state').text(blocked ? 'Blocked' : 'Allowed');
        $row.find('.ip-sw').prop('checked', !blocked);
    }

    // Counters, group headers and the save bar
    function syncAll() {
        const total = permissions.length, blocked = draft.size, allowed = total - blocked;

        $('#sumAllowed').text(allowed);
        $('#sumBlocked').text(blocked);
        $('#sumBar').css('width', total ? (allowed / total * 100) + '%' : '0%');

        $('#groups .ip-group').each(function () {
            const $rows = $(this).find('.ip-row');
            const off = $rows.filter('.is-blocked').length;
            $(this).find('[data-count]').text(
                off ? ($rows.length - off) + ' of ' + $rows.length + ' allowed, ' + off + ' blocked' : $rows.length + ' permissions, all allowed'
            );
        });

        const n = changedIds().length;
        $('#saveBar').prop('hidden', n === 0 || $('#mainBody').prop('hidden'));
        $('#saveHeadline').text(n + (n === 1 ? ' unsaved change' : ' unsaved changes'));
    }

    $('#groups').on('change', '.ip-sw', function () {
        setBlocked($(this).closest('.ip-row'), !this.checked);
        syncAll();
    });

    $('#groups').on('click', '[data-bulk]', function () {
        const block = this.dataset.bulk === 'block';
        $(this).closest('.ip-group').find('.ip-row:visible').each(function () { setBlocked($(this), block); });
        syncAll();
    });

    $('#resetAll').on('click', function () {
        $('#groups .ip-row').each(function () { setBlocked($(this), false); });
        syncAll();
    });

    // Search and "blocked only"
    function applyFilter() {
        const term = $('#permSearch').val().trim().toLowerCase();
        const onlyBlocked = $('#blockedOnly').is(':checked');
        let shown = 0;

        $('#groups .ip-group').each(function () {
            let visible = 0;

            $(this).find('.ip-row').each(function () {
                const $r = $(this);
                const match = (!term || String($r.attr('data-search')).includes(term)) && (!onlyBlocked || $r.hasClass('is-blocked'));
                $r.toggle(match);
                if (match) visible++;
            });

            $(this).toggle(visible > 0);
            shown += visible;
        });

        $('#noMatch').prop('hidden', shown > 0 || !permissions.length);
    }

    $('#permSearch').on('input', applyFilter);
    $('#blockedOnly').on('change', applyFilter);

    // ---------- save ----------
    $('#discardBtn').on('click', function () {
        $('#groups .ip-row').each(function () { setBlocked($(this), original.has(Number($(this).data('id')))); });
        syncAll();
        toast('Changes discarded.', 'info');
    });

    $('#saveBtn').on('click', function () {
        if (!selectedUser || saving) return;
        saving = true;

        const btn = this;
        setButtonLoading(btn, true, 'Saving...');

        $.ajax({
            url: '/api/users/' + selectedUser.id + '/permissions', method: 'PUT', headers: headers,
            contentType: 'application/json', data: JSON.stringify({ blocked: Array.from(draft) }),
            success: function () {
                original = new Set(draft);
                $('#groups .ip-row').removeClass('changed');
                selectedUser.blocked_count = draft.size;
                renderUsers();
                toast('Saved. ' + selectedUser.name + ' now has ' + (permissions.length - draft.size) + ' of ' + permissions.length + ' permissions.', 'success');
            },
            error: function (xhr) { toast(xhr.responseJSON?.message || 'Could not save. Please try again.', 'danger'); },
            complete: function () { saving = false; setButtonLoading(btn, false); syncAll(); }
        });
    });

    window.addEventListener('beforeunload', function (e) {
        if (changedIds().length) { e.preventDefault(); e.returnValue = ''; }
    });

    // ---------- start ----------
    showMain('empty');

    if (!token) {
        $('#userList').html('<div class="ip-note"><i class="bi bi-lock"></i>Your session has expired.<br>Please log in again.</div>');
        return;
    }

    loadUsers();
});
</script>
@endpush