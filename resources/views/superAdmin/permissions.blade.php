{{-- resources/views/superAdmin/permissions.blade.php
     Role permissions as a matrix: modules in rows, actions in columns.
     API (unchanged): GET /api/permissions, GET /api/permissions?role_id=ID,
                      PUT /api/permissions  {role_id, permission_ids}
     The sidebar comes from layouts/app.blade.php, so there is no @section('sidebar') here. --}}
@extends('layouts.app')

@section('title', 'Role Permissions')
@section('user-role', 'Platform Administrator')
@section('page-title', 'Role Permissions')
@section('page-description', 'Control what each role can access and perform')

@section('content')
<div class="pm">

    <div id="pmToast" class="pm-toast" role="status" aria-live="polite"></div>

    {{-- ============ Hero: choose a role, see the total ============ --}}
    <section class="pm-hero">
        <div class="pm-hero-main">
            <h2>Role access control</h2>
            <p>Choose a role, then tick what it can do in each module. Tick a row or a column header to change many at once.</p>

            <div class="pm-roles" id="roleTabs" role="tablist" aria-label="Roles">
                <span class="pm-skel pm-skel-pill"></span>
                <span class="pm-skel pm-skel-pill"></span>
                <span class="pm-skel pm-skel-pill"></span>
            </div>
        </div>

        <div class="pm-ring" title="Permissions allowed for this role">
            <svg viewBox="0 0 120 120" aria-hidden="true">
                <circle class="pm-ring-bg" cx="60" cy="60" r="52"></circle>
                <circle class="pm-ring-fg" id="ringFg" cx="60" cy="60" r="52"></circle>
            </svg>
            <div class="pm-ring-text">
                <strong id="statEnabled">0</strong>
                <span id="statTotal">of 0 allowed</span>
            </div>
        </div>
    </section>

    <div id="scopeNote"></div>

    {{-- ============ Matrix ============ --}}
    <section id="permissionWorkspace" class="pm-card" hidden>

        <div class="pm-toolbar" id="pmToolbar">
            <div class="pm-search">
                <i class="bi bi-search"></i>
                <input type="search" id="permissionSearch" autocomplete="off"
                       placeholder="Search a module or action" aria-label="Search permissions">
            </div>

            <div class="pm-seg" id="filterSeg" role="group" aria-label="Filter modules">
                <button type="button" class="active" data-f="all">All</button>
                <button type="button" data-f="some">Has access</button>
                <button type="button" data-f="none">No access</button>
            </div>

            <div class="pm-bulk">
                <button type="button" id="allowAllBtn" class="pm-btn pm-btn-sm"><i class="bi bi-check2-all"></i> Allow all shown</button>
                <button type="button" id="clearAllBtn" class="pm-btn pm-btn-sm"><i class="bi bi-x-lg"></i> Clear all shown</button>
            </div>
        </div>

        <div class="pm-scroll">
            <table class="pm-table" id="matrix">
                <thead></thead>
                <tbody></tbody>
            </table>
        </div>

        <div id="noMatch" class="pm-empty" hidden>
            <i class="bi bi-search"></i>
            <div>No modules match your search or filter.</div>
        </div>

        <div class="pm-legend">
            <span><i class="pm-dot pm-dot-on"></i>Allowed</span>
            <span><i class="pm-dot pm-dot-part"></i>Partly allowed</span>
            <span><i class="pm-dot pm-dot-chg"></i>Changed, not saved yet</span>
        </div>
    </section>

    {{-- ============ Save bar (only shows when something changed) ============ --}}
    <div id="saveBar" class="pm-savebar" hidden>
        <span class="pm-save-dot"></span>
        <div class="pm-save-text">
            <strong id="saveHeadline">No changes</strong>
            <span id="saveDetail"></span>
        </div>
        <button type="button" id="resetPermissionsBtn" class="pm-btn pm-btn-light" disabled>
            <i class="bi bi-arrow-counterclockwise"></i> Discard
        </button>
        <button type="button" id="savePermissionsBtn" class="pm-btn pm-btn-lime" disabled>
            <span class="save-text"><i class="bi bi-check2-circle"></i> Save permissions</span>
            <span class="save-busy" hidden><span class="spinner-border spinner-border-sm"></span> Saving</span>
        </button>
    </div>

</div>
@endsection

@push('styles')
<style>
    .pm {
        --ink: #0f172a; --muted: #64748b; --line: #e4e9f0; --soft: #f3f6fa;
        --ok: #15803d; --ok-soft: #e9f7ef; --ok-line: #bde3cb;
        --warn: #d97706; --warn-soft: #fff5e1; --warn-line: #f2d392;
        color: var(--ink);
        padding-bottom: 30px;
    }
    .pm [hidden] { display: none !important; }
    .pm h2, .pm h3, .pm p { margin: 0; }
    .pm button { font-family: inherit; }
    .pm button:focus-visible, .pm input:focus-visible { outline: 3px solid rgba(132, 204, 22, .55); outline-offset: 2px; }

    /* ---------- Hero ---------- */
    .pm-hero {
        position: relative; display: flex; align-items: center; justify-content: space-between; gap: 28px;
        padding: 28px 32px; margin-bottom: 18px; overflow: hidden;
        background: #fff; border: 1px solid var(--line); border-radius: 20px; box-shadow: var(--shadow-sm);
    }
    .pm-hero::before {
        content: ""; position: absolute; right: -90px; top: -110px; width: 340px; height: 340px; border-radius: 50%;
        background: radial-gradient(circle, var(--lime-light), transparent 70%); pointer-events: none;
    }
    .pm-hero > * { position: relative; }
    .pm-hero h2 { font-size: 26px; font-weight: 800; letter-spacing: -.4px; }
    .pm-hero p { margin: 6px 0 20px; max-width: 58ch; color: var(--muted); line-height: 1.55; }

    .pm-roles { display: flex; flex-wrap: wrap; gap: 10px; }
    .pm-role {
        display: inline-flex; align-items: center; gap: 9px; padding: 10px 18px;
        border: 1px solid var(--line); border-radius: 999px; background: #fff;
        font-size: 14px; font-weight: 700; color: #334155; cursor: pointer;
        transition: border-color .15s, background .15s, color .15s, transform .15s;
    }
    .pm-role i { font-size: 16px; color: var(--muted); }
    .pm-role:hover { border-color: var(--lime); transform: translateY(-1px); }
    .pm-role.active { background: var(--navy); border-color: var(--navy); color: #fff; box-shadow: 0 10px 22px -10px rgba(11, 17, 32, .7); }
    .pm-role.active i { color: var(--lime); }

    .pm-ring { position: relative; flex: 0 0 auto; width: 124px; height: 124px; }
    .pm-ring svg { width: 100%; height: 100%; transform: rotate(-90deg); }
    .pm-ring circle { fill: none; stroke-width: 10; }
    .pm-ring-bg { stroke: #e9eef5; }
    .pm-ring-fg { stroke: var(--ok); stroke-linecap: round; stroke-dasharray: 326.73; stroke-dashoffset: 326.73; transition: stroke-dashoffset .5s ease; }
    .pm-ring-text { position: absolute; inset: 0; display: grid; place-content: center; text-align: center; }
    .pm-ring-text strong { font-size: 30px; font-weight: 800; line-height: 1; font-variant-numeric: tabular-nums; }
    .pm-ring-text span { margin-top: 5px; font-size: 12px; color: var(--muted); }

    .pm-skel { display: inline-block; border-radius: 999px; background: linear-gradient(90deg, #eef2f7 25%, #f8fafc 50%, #eef2f7 75%); background-size: 200% 100%; animation: pmShimmer 1.3s infinite linear; }
    .pm-skel-pill { width: 132px; height: 42px; }
    @keyframes pmShimmer { to { background-position: -200% 0; } }

    /* ---------- Scope note ---------- */
    .pm-note { display: flex; gap: 12px; align-items: flex-start; margin-bottom: 18px; padding: 13px 16px; border: 1px solid; border-radius: 14px; font-size: 13.5px; line-height: 1.5; }
    .pm-note i { margin-top: 2px; font-size: 16px; }
    .pm-note.info { background: #f0f5ff; border-color: #d3e0ff; color: #2c4a94; }
    .pm-note.warn { background: var(--warn-soft); border-color: var(--warn-line); color: #7a5300; }
    .pm-note a { font-weight: 700; text-decoration: underline; color: inherit; }

    /* ---------- Card + toolbar ---------- */
    .pm-card { background: #fff; border: 1px solid var(--line); border-radius: 20px; box-shadow: var(--shadow-sm); overflow: hidden; }

    .pm-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 16px 20px; border-bottom: 1px solid var(--line); }
    .pm-search { position: relative; flex: 1 1 240px; min-width: 200px; }
    .pm-search i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--muted); pointer-events: none; }
    .pm-search input { width: 100%; height: 42px; padding: 0 14px 0 40px; border: 1px solid var(--line); border-radius: 12px; background: var(--soft); font: inherit; font-size: 14px; color: var(--ink); transition: background .15s, border-color .15s; }
    .pm-search input:focus { outline: 0; background: #fff; border-color: var(--lime-dark); box-shadow: 0 0 0 3px rgba(132, 204, 22, .2); }

    .pm-seg { display: inline-flex; padding: 4px; gap: 2px; border-radius: 12px; background: var(--soft); }
    .pm-seg button { border: 0; background: transparent; padding: 7px 14px; border-radius: 9px; font-size: 13px; font-weight: 700; color: var(--muted); cursor: pointer; }
    .pm-seg button:hover { color: var(--ink); }
    .pm-seg button.active { background: #fff; color: var(--ink); box-shadow: 0 1px 3px rgba(15, 23, 42, .14); }

    .pm-bulk { display: flex; gap: 8px; margin-left: auto; }

    /* ---------- Buttons ---------- */
    .pm-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 42px; padding: 0 18px; border: 1px solid var(--line); border-radius: 12px; background: #fff; font-size: 13px; font-weight: 700; color: var(--ink); white-space: nowrap; cursor: pointer; transition: background .15s, transform .15s; }
    .pm-btn:hover:not(:disabled) { background: var(--soft); }
    .pm-btn:active:not(:disabled) { transform: scale(.98); }
    .pm-btn:disabled { opacity: .45; cursor: not-allowed; }
    .pm-btn-sm { min-height: 36px; padding: 0 13px; font-size: 12.5px; }
    .pm-btn-light { background: rgba(255, 255, 255, .1); border-color: rgba(255, 255, 255, .18); color: #fff; }
    .pm-btn-light:hover:not(:disabled) { background: rgba(255, 255, 255, .18); }
    .pm-btn-lime { background: var(--lime); border-color: var(--lime); color: var(--navy); padding: 0 22px; }
    .pm-btn-lime:hover:not(:disabled) { background: #96dc2a; }

    /* ---------- Matrix ---------- */
    .pm-scroll { overflow-x: auto; }
    .pm-table { width: 100%; min-width: 700px; border-collapse: separate; border-spacing: 0; }
    .pm-table th, .pm-table td { padding: 16px 12px; border-bottom: 1px solid #eef1f6; background: #fff; vertical-align: middle; }
    .pm-table tbody tr:last-child th, .pm-table tbody tr:last-child td { border-bottom: 0; }
    .pm-table thead th { background: #f8fafc; text-align: center; font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #475569; border-bottom: 1px solid var(--line); white-space: nowrap; min-width: 112px; }
    .pm-table thead th:first-child { position: sticky; left: 0; z-index: 3; min-width: 280px; text-align: left; }
    .pm-colhead { display: flex; flex-direction: column; align-items: center; gap: 9px; }
    .pm-table td { text-align: center; }
    .pm-table tbody tr:hover th, .pm-table tbody tr:hover td { background: #fbfdf6; }

    .pm-rowhead { position: sticky; left: 0; z-index: 2; min-width: 280px; text-align: left; border-right: 1px solid var(--line); }
    .pm-rowhead-inner { display: flex; align-items: center; gap: 13px; }
    .pm-icon { flex: 0 0 auto; width: 42px; height: 42px; display: grid; place-items: center; border-radius: 12px; background: var(--lime-light); color: #3f6212; font-size: 19px; }
    .pm-rowhead-text { flex: 1; min-width: 0; }
    .pm-rowhead-name { display: block; font-size: 14.5px; font-weight: 700; line-height: 1.3; }
    .pm-rowhead-meta { display: block; margin-top: 2px; font-size: 12px; font-weight: 400; color: var(--muted); }
    .pm-meter { display: block; width: 100%; max-width: 130px; height: 5px; margin-top: 8px; border-radius: 99px; background: #e9eef5; overflow: hidden; }
    .pm-meter i { display: block; width: 0; height: 100%; border-radius: 99px; background: var(--ok); transition: width .25s ease; }
    .pm-none { color: #cbd5e1; user-select: none; }

    /* ---------- Checkboxes ---------- */
    .pm input[type=checkbox] {
        -webkit-appearance: none; appearance: none; flex: 0 0 auto; margin: 0; width: 22px; height: 22px;
        border: 2px solid #b6c2d2; border-radius: 7px; background: #fff no-repeat center / 76%; cursor: pointer;
        transition: background-color .12s, border-color .12s, transform .12s;
    }
    .pm input[type=checkbox]:hover { border-color: var(--ok); }
    .pm input[type=checkbox]:active { transform: scale(.92); }
    .pm input[type=checkbox]:checked {
        background-color: var(--ok); border-color: var(--ok);
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='M3.5 8.5l3 3 6-7' fill='none' stroke='white' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
    }
    .pm input[type=checkbox]:indeterminate {
        background-color: var(--ok); border-color: var(--ok);
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='M4 8h8' fill='none' stroke='white' stroke-width='2.2' stroke-linecap='round'/%3E%3C/svg%3E");
    }

    .pm-cell { display: inline-flex; align-items: center; gap: 8px; margin: 0; padding: 7px; border: 1px solid transparent; border-radius: 12px; cursor: pointer; transition: background .12s, border-color .12s; }
    .pm-cell:hover { background: var(--soft); }
    .pm-cell.changed { background: var(--warn-soft); border-color: var(--warn-line); }

    .pm-merged { flex-direction: column; gap: 6px; min-width: 100px; padding: 9px 11px; }
    .pm-merged.on { background: var(--ok-soft); border-color: var(--ok-line); }
    .pm-merged.changed { background: var(--warn-soft); border-color: var(--warn-line); }
    .pm-cap { max-width: 130px; font-size: 11px; font-weight: 500; line-height: 1.3; text-align: center; color: var(--muted); }

    .pm-stack { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; }
    .pm-chip { padding: 6px 12px 6px 8px; border: 1px solid var(--line); border-radius: 999px; background: #fff; font-size: 13px; font-weight: 500; }
    .pm-chip.on { background: var(--ok-soft); border-color: var(--ok-line); }
    .pm-chip.changed { background: var(--warn-soft); border-color: var(--warn-line); }

    .pm-empty { padding: 48px 16px; text-align: center; color: var(--muted); font-size: 14px; }
    .pm-empty i { display: block; margin-bottom: 8px; font-size: 28px; opacity: .5; }
    .pm-loading { padding: 40px 20px !important; }
    .pm-lines { display: grid; gap: 14px; }
    .pm-lines span { display: block; height: 46px; border-radius: 12px; background: linear-gradient(90deg, #f1f5f9 25%, #f8fafc 50%, #f1f5f9 75%); background-size: 200% 100%; animation: pmShimmer 1.3s infinite linear; }

    .pm-legend { display: flex; flex-wrap: wrap; gap: 18px; padding: 14px 20px; border-top: 1px solid var(--line); background: #fafbfd; font-size: 12px; color: var(--muted); }
    .pm-legend span { display: inline-flex; align-items: center; gap: 7px; }
    .pm-dot { display: inline-block; width: 11px; height: 11px; border-radius: 4px; }
    .pm-dot-on { background: var(--ok); }
    .pm-dot-part { background: var(--ok); opacity: .5; }
    .pm-dot-chg { background: var(--warn-soft); border: 1.5px solid var(--warn); }

    /* ---------- Save bar ---------- */
    .pm-savebar {
        position: sticky; bottom: 18px; z-index: 30; display: flex; align-items: center; gap: 12px;
        margin-top: 18px; padding: 12px 14px 12px 20px; border-radius: 18px;
        background: var(--navy); color: #fff; box-shadow: 0 20px 44px -14px rgba(11, 17, 32, .6);
        animation: pmUp .25s ease;
    }
    @keyframes pmUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
    .pm-save-dot { flex: 0 0 auto; width: 10px; height: 10px; border-radius: 50%; background: #fbbf24; box-shadow: 0 0 0 5px rgba(251, 191, 36, .22); }
    .pm-save-text { flex: 1; min-width: 0; }
    .pm-save-text strong { display: block; font-size: 14px; }
    .pm-save-text span { font-size: 12px; color: #a9b4c6; }

    /* ---------- Toast ---------- */
    .pm-toast {
        position: fixed; top: 94px; right: 28px; z-index: 1100; max-width: 380px; padding: 13px 18px;
        border-left: 4px solid var(--lime); border-radius: 12px; background: var(--navy); color: #fff;
        font-size: 13.5px; font-weight: 600; box-shadow: 0 16px 36px -12px rgba(11, 17, 32, .55);
        opacity: 0; transform: translateY(-8px); pointer-events: none; transition: opacity .2s, transform .2s;
    }
    .pm-toast.show { opacity: 1; transform: none; }
    .pm-toast.err { border-left-color: #f87171; }

    @media (max-width: 900px) {
        .pm-hero { flex-direction: column; align-items: flex-start; padding: 22px; }
        .pm-ring { align-self: flex-end; margin-top: -78px; width: 96px; height: 96px; }
        .pm-ring-text strong { font-size: 24px; }
    }
    @media (max-width: 760px) {
        .pm-toolbar { padding: 14px; }
        .pm-bulk { width: 100%; margin-left: 0; }
        .pm-bulk .pm-btn { flex: 1; }
        .pm-table th, .pm-table td { padding: 12px 8px; }
        .pm-rowhead, .pm-table thead th:first-child { min-width: 190px; }
        .pm-icon, .pm-meter { display: none; }
        .pm-savebar { flex-wrap: wrap; bottom: 10px; }
        .pm-save-text { flex-basis: calc(100% - 30px); }
        .pm-savebar .pm-btn { flex: 1; }
        .pm-toast { left: 14px; right: 14px; max-width: none; }
    }
    @media (prefers-reduced-motion: reduce) { .pm *, .pm-savebar { animation: none !important; transition: none !important; } }
</style>
@endpush

@push('scripts')
<script>
$(function () {
    const API = '/api/permissions';

    /* ------------------------------------------------------------------
       UI SCOPE MAP: which modules and actions each role is offered.
       m = module names as returned by the API (matched loosely)
       a = '*' (all actions), verbs ('view' matches view_*) or exact permission names.
       Anything outside the map is hidden from the grid. This is NOT security,
       the backend middleware does the real enforcement.
       ------------------------------------------------------------------ */
    const SCOPE = {
        institute_admin: [
            { m: ['Classes', 'Subjects', 'Teachers', 'Students'], a: '*' },
            { m: ['Results'], a: ['view_results', 'view_reports'] }
        ],
        teacher: [
            { m: ['Quizzes', 'Questions', 'Options'], a: '*' },
            { m: ['Quiz Attempts', 'Results'], a: ['view'] },
            { m: ['Classes', 'Subjects'], a: ['view'] }
        ],
        student: [
            { m: ['Quizzes'], a: ['view'] },
            { m: ['Quiz Attempts'], a: ['view', 'take', 'submit'] },
            { m: ['Results'], a: ['view_own_results'] }
        ]
    };
    const LOCKED_ROLES = ['system_admin'];
    const VERB_ORDER = ['view', 'create', 'edit', 'delete', 'publish', 'unpublish', 'assign', 'manage', 'take', 'submit'];
    const ICONS = {
        classes: 'bi-easel2', subjects: 'bi-book', teachers: 'bi-person-workspace', students: 'bi-mortarboard',
        results: 'bi-bar-chart-line', quizzes: 'bi-patch-question', questions: 'bi-question-circle',
        options: 'bi-ui-checks', quiz_attempts: 'bi-pencil-square'
    };
    const ROLE_ICONS = { institute_admin: 'bi-building', teacher: 'bi-person-workspace', student: 'bi-mortarboard', system_admin: 'bi-shield-check' };
    const RING = 2 * Math.PI * 52;

    let roles = [], roleId = null, roleKey = '', rules = null, filter = 'all';
    let items = [], orig = new Set(), cur = new Set(), saving = false, toastTimer = null;

    const norm = s => String(s || '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
    const pretty = s => String(s || '').replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').trim().replace(/\b\w/g, c => c.toUpperCase());
    const esc = s => $('<div>').text(s == null ? '' : s).html();
    const hdr = () => ({ Authorization: 'Bearer ' + (localStorage.getItem('api_token') || ''), Accept: 'application/json' });

    function toast(text, type) {
        const $t = $('#pmToast');
        $t.removeClass('err').toggleClass('err', type === 'danger').text(text).addClass('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => $t.removeClass('show'), type === 'danger' ? 6000 : 3500);
    }

    /* ---------- reading the API data ---------- */
    function flatten(groups) {
        const out = [];
        const add = (p, m) => {
            if (!p || p.id === undefined) return;
            const name = String(p.name || p.title || '');
            const verb = name.split('_')[0];
            out.push({
                id: Number(p.id), name: name, module: String(p.module || m || 'General'),
                label: pretty(name), desc: String(p.description || '').trim(),
                verb: verb, col: VERB_ORDER.includes(verb) ? verb : 'other',
                rest: pretty(name.split('_').slice(1).join('_'))
            });
        };
        if (Array.isArray(groups)) groups.forEach(p => add(p));
        else Object.keys(groups || {}).forEach(m => Array.isArray(groups[m]) && groups[m].forEach(p => add(p, m)));
        return out;
    }

    function inScope(p) {
        if (!rules) return true;
        const m = norm(p.module);
        return rules.some(r => r.m.some(x => norm(x) === m) &&
            (r.a === '*' || r.a.some(a => p.name === a || p.name.indexOf(a + '_') === 0)));
    }
    const visible = () => items.filter(inScope);

    function modules() {
        const map = new Map();
        visible().forEach(p => { if (!map.has(p.module)) map.set(p.module, []); map.get(p.module).push(p); });
        return Array.from(map.entries());
    }
    function columns() {
        const present = new Set(visible().map(p => p.col));
        return VERB_ORDER.filter(v => present.has(v)).concat(present.has('other') ? ['other'] : []);
    }
    function diff() {
        let added = 0, removed = 0;
        cur.forEach(id => { if (!orig.has(id)) added++; });
        orig.forEach(id => { if (!cur.has(id)) removed++; });
        return { added: added, removed: removed, total: added + removed };
    }
    const q = () => String($('#permissionSearch').val() || '').trim().toLowerCase();
    const countOn = ids => ids.filter(id => cur.has(id)).length;

    // "Teacher Classes" + "Teacher Subjects"  becomes  "Classes + Subjects"
    function caption(cell) {
        const t = cell.map(p => p.rest.split(' ').filter(Boolean));
        let k = 0;
        while (t.every(a => a.length > k + 1 && a[k] === t[0][k])) k++;
        return t.map(a => a.slice(k).join(' ')).join(' + ');
    }

    /* ---------- roles ---------- */
    function renderRoleTabs() {
        $('#roleTabs').html(roles.map(function (r) {
            const key = norm(r.role_name || r.name);
            const active = Number(r.id) === roleId;
            return '<button type="button" class="pm-role' + (active ? ' active' : '') + '" role="tab" aria-selected="' + active + '" data-id="' + r.id + '">' +
                '<i class="bi ' + (ROLE_ICONS[key] || 'bi-person-badge') + '"></i>' + esc(pretty(r.role_name || r.name || 'Unnamed role')) + '</button>';
        }).join(''));
    }

    function loadRoles() {
        $.ajax({
            url: API, method: 'GET', headers: hdr(),
            success: function (res) {
                roles = Array.isArray(res.roles) ? res.roles : [];
                roleId = res.selected_role_id ? Number(res.selected_role_id) : (roles.length ? Number(roles[0].id) : null);
                renderRoleTabs();
                if (roleId) loadRole(roleId); else toast('No configurable roles are available.', 'warning');
            },
            error: function (xhr) {
                $('#roleTabs').empty();
                toast(xhr.responseJSON?.message || 'Could not load roles. Check your login and API access.', 'danger');
            }
        });
    }

    function loadRole(id) {
        roleId = Number(id);
        const role = roles.find(r => Number(r.id) === roleId) || {};
        roleKey = norm(role.role_name || role.name);
        filter = 'all';
        renderRoleTabs();

        $('#filterSeg button').removeClass('active').filter('[data-f="all"]').addClass('active');
        $('#permissionWorkspace').prop('hidden', false);
        $('#pmToolbar').prop('hidden', false);
        $('#noMatch').prop('hidden', true);
        $('#matrix thead').empty();
        $('#matrix tbody').html('<tr><td class="pm-loading" colspan="9"><div class="pm-lines"><span></span><span></span><span></span><span></span></div></td></tr>');
        $('#permissionSearch').val('');
        $('#savePermissionsBtn, #resetPermissionsBtn').prop('disabled', true);
        $('#saveBar').prop('hidden', true);

        $.ajax({
            url: API + '?role_id=' + encodeURIComponent(roleId), method: 'GET', headers: hdr(),
            success: function (res) {
                if (roleId !== Number(id)) return;
                items = flatten(res.permissions || {});
                orig = new Set((res.assigned_permission_ids || []).map(Number));
                cur = new Set(orig);
                rules = SCOPE[roleKey] || null;
                renderScopeNote(); renderMatrix(); refresh();
            },
            error: function (xhr) {
                $('#matrix tbody').html('<tr><td class="pm-empty" colspan="9"></td></tr>').find('td')
                    .text(xhr.responseJSON?.message || 'Could not load this role’s permissions.');
                toast('Failed to load permissions for this role.', 'danger');
            }
        });
    }

    function renderScopeNote() {
        const $n = $('#scopeNote').empty();
        if (LOCKED_ROLES.includes(roleKey) || !roleKey) return;

        if (!rules) {
            $n.append('<div class="pm-note warn"><i class="bi bi-exclamation-triangle"></i><div>No scope rule is defined for “' + esc(pretty(roleKey)) +
                '” on this page, so every permission the API returned is shown. Add a rule to SCOPE if this role should be limited.</div></div>');
            return;
        }

        const hidden = items.filter(p => !inScope(p));
        const hiddenAssigned = hidden.filter(p => cur.has(p.id));
        const $box = $('<div>').addClass('pm-note ' + (hiddenAssigned.length ? 'warn' : 'info'))
            .append('<i class="bi bi-info-circle"></i>');
        const $text = $('<div>').text(modules().length + ' module(s) are offered to this role. ' + hidden.length + ' permission(s) outside its responsibility are hidden.');

        if (hiddenAssigned.length) {
            $text.append($('<div>').addClass('mt-1')
                .append($('<span>').text(hiddenAssigned.length + ' hidden permission(s) are currently assigned and will be kept on save. '))
                .append($('<a>', { href: '#', id: 'revokeHidden' }).text('Remove them on the next save')));
        }
        $n.append($box.append($text));
    }

    /* ---------- matrix ---------- */
    function colToggle(col) {
        return $('<input>', { type: 'checkbox', class: 'pm-col-toggle', 'aria-label': 'Toggle every ' + pretty(col) + ' action' }).data('col', col);
    }

    // One checkbox that controls one OR several permission ids
    function cellBox(ids, text, cls, title, aria) {
        const $i = $('<input>', { type: 'checkbox', class: 'pm-box', 'aria-label': aria }).data('ids', ids);
        return $('<label>').addClass('pm-cell ' + cls).attr('title', title)
            .append($i, text ? $('<span>').addClass('pm-cap').text(text) : null);
    }

    function renderMatrix() {
        const $h = $('#matrix thead').empty(), $b = $('#matrix tbody').empty();

        if (LOCKED_ROLES.includes(roleKey)) {
            $b.append($('<tr>').append($('<td>', { colspan: 9, class: 'pm-empty' })
                .text('This role bypasses permission checks in the backend, so toggles do not apply.')));
            $('#statEnabled').text('–');
            $('#statTotal').text('not applicable');
            $('#ringFg').css('stroke-dashoffset', RING);
            $('#pmToolbar').prop('hidden', true);
            return;
        }

        $('#pmToolbar').prop('hidden', false);
        const cols = columns(), mods = modules();

        if (!mods.length) {
            $b.append($('<tr>').append($('<td>', { colspan: 9, class: 'pm-empty' }).text('No permissions are available for this role.')));
            return;
        }

        const $hr = $('<tr>').append($('<th>').text('Module'));
        cols.forEach(c => $hr.append($('<th>').append($('<div>').addClass('pm-colhead').append($('<span>').text(pretty(c)), colToggle(c)))));
        $h.append($hr);

        mods.forEach(([name, perms]) => {
            const allIds = perms.map(p => p.id);
            const $tr = $('<tr>').addClass('pm-row').data('ids', allIds)
                .data('search', (name + ' ' + perms.map(p => p.label + ' ' + p.name + ' ' + p.desc).join(' ')).toLowerCase());

            $tr.append($('<th>', { scope: 'row', class: 'pm-rowhead' }).append(
                $('<div>').addClass('pm-rowhead-inner').append(
                    $('<span>').addClass('pm-icon').append($('<i>').addClass('bi ' + (ICONS[norm(name)] || 'bi-folder2'))),
                    $('<div>').addClass('pm-rowhead-text').append(
                        $('<span>').addClass('pm-rowhead-name').text(name),
                        $('<span>').addClass('pm-rowhead-meta pm-row-count'),
                        $('<span>').addClass('pm-meter').append($('<i>'))),
                    $('<input>', { type: 'checkbox', class: 'pm-row-toggle', 'aria-label': 'Allow every action in ' + name, title: 'Allow or block everything in ' + name }))));

            cols.forEach(c => {
                const cell = perms.filter(p => p.col === c);
                const $td = $('<td>').attr('data-col', c);

                if (!cell.length) {
                    $td.append($('<span>').addClass('pm-none').attr('title', 'Not available for this module').text('–'));
                } else if (c === 'other') {
                    const $wrap = $('<div>').addClass('pm-stack');
                    cell.forEach(p => $wrap.append(cellBox([p.id], p.label, 'pm-chip', p.desc || p.name, p.label)));
                    $td.append($wrap);
                } else if (cell.length > 1) {
                    const cap = caption(cell);
                    $td.append(cellBox(cell.map(p => p.id), cap, 'pm-merged', cell.map(p => p.label).join(' + '), pretty(c) + ' ' + name + ': ' + cap));
                } else {
                    const p = cell[0];
                    $td.append(cellBox([p.id], '', '', p.desc || p.label, p.label));
                }
                $tr.append($td);
            });
            $b.append($tr);
        });
        applySearch();
    }

    // Search and filter decide which rows are shown
    function applySearch() {
        const query = q();
        let any = false;

        $('#matrix tbody .pm-row').each(function () {
            const on = countOn($(this).data('ids'));
            let show = !query || String($(this).data('search')).includes(query);
            if (show && filter === 'some') show = on > 0;
            if (show && filter === 'none') show = on === 0;
            $(this).toggle(show);
            if (show) any = true;
        });

        $('#noMatch').prop('hidden', any || !$('#matrix tbody .pm-row').length);
        refresh();
    }

    function setTri($el, on, total) {
        $el.prop('checked', total > 0 && on === total).prop('indeterminate', on > 0 && on < total);
    }

    function refresh() {
        if (LOCKED_ROLES.includes(roleKey)) return;

        // cells (each controls one or more ids)
        $('#matrix .pm-box').each(function () {
            const ids = $(this).data('ids'), on = countOn(ids);
            setTri($(this), on, ids.length);
            const changed = ids.some(id => cur.has(id) !== orig.has(id));
            $(this).closest('.pm-cell').toggleClass('on', on === ids.length).toggleClass('changed', changed);
        });

        // rows
        $('#matrix tbody .pm-row').each(function () {
            const ids = $(this).data('ids'), on = countOn(ids);
            setTri($(this).find('.pm-row-toggle'), on, ids.length);
            $(this).find('.pm-row-count').text(on + ' of ' + ids.length + ' allowed');
            $(this).find('.pm-meter i').css('width', ids.length ? (on / ids.length * 100) + '%' : '0%');
        });

        // columns (only rows that are shown)
        $('#matrix .pm-col-toggle').each(function () {
            const col = $(this).data('col'), ids = [];
            $('#matrix tbody .pm-row:visible td[data-col="' + col + '"] .pm-box').each(function () {
                $(this).data('ids').forEach(id => ids.push(id));
            });
            setTri($(this), countOn(ids), ids.length);
        });

        // totals and ring
        const vis = visible(), en = vis.filter(p => cur.has(p.id)).length;
        $('#statEnabled').text(en);
        $('#statTotal').text('of ' + vis.length + ' allowed');
        $('#ringFg').css('stroke-dashoffset', RING * (1 - (vis.length ? en / vis.length : 0)));

        // save bar
        const d = diff();
        $('#saveBar').prop('hidden', d.total === 0 && !saving);
        $('#saveHeadline').text(d.total + (d.total === 1 ? ' unsaved change' : ' unsaved changes'));
        $('#saveDetail').text(d.added + ' newly allowed, ' + d.removed + ' newly blocked. Press Ctrl+S to save.');
        $('#savePermissionsBtn').prop('disabled', !d.total || saving);
        $('#resetPermissionsBtn').prop('disabled', !d.total || saving);
    }

    function visibleIds() {
        const ids = [];
        $('#matrix tbody .pm-row:visible').each(function () { $(this).data('ids').forEach(id => ids.push(id)); });
        return ids;
    }

    function save() {
        if (saving || !roleId || !diff().total) return;
        saving = true;

        const $b = $('#savePermissionsBtn').prop('disabled', true);
        $b.find('.save-text').prop('hidden', true);
        $b.find('.save-busy').prop('hidden', false);

        $.ajax({
            url: API, method: 'PUT', headers: hdr(), contentType: 'application/json',
            data: JSON.stringify({ role_id: roleId, permission_ids: Array.from(cur) }),
            success: function (res) {
                orig = new Set((res.assigned_permission_ids || Array.from(cur)).map(Number));
                cur = new Set(orig);
                toast(res.message || 'Permissions saved successfully.', 'success');
                renderScopeNote();
            },
            error: function (xhr) { toast(xhr.responseJSON?.message || 'Could not save permissions. Please try again.', 'danger'); },
            complete: function () {
                saving = false;
                $b.find('.save-text').prop('hidden', false);
                $b.find('.save-busy').prop('hidden', true);
                refresh();
            }
        });
    }

    /* ---------- events ---------- */
    $('#roleTabs').on('click', '.pm-role', function () {
        const id = Number($(this).data('id'));
        if (id === roleId) return;
        if (diff().total && !confirm('You have unsaved changes. Switch role and discard them?')) return;
        loadRole(id);
    });

    // One box controls every permission id it holds
    $('#matrix').on('change', '.pm-box', function () {
        const on = this.checked;
        $(this).data('ids').forEach(id => on ? cur.add(id) : cur.delete(id));
        refresh();
    });
    $('#matrix').on('change', '.pm-row-toggle', function () {
        const on = this.checked;
        $(this).closest('.pm-row').data('ids').forEach(id => on ? cur.add(id) : cur.delete(id));
        refresh();
    });
    $('#matrix').on('change', '.pm-col-toggle', function () {
        const on = this.checked, col = $(this).data('col');
        $('#matrix tbody .pm-row:visible td[data-col="' + col + '"] .pm-box').each(function () {
            $(this).data('ids').forEach(id => on ? cur.add(id) : cur.delete(id));
        });
        refresh();
    });

    $('#allowAllBtn').on('click', function () { visibleIds().forEach(id => cur.add(id)); refresh(); });
    $('#clearAllBtn').on('click', function () { visibleIds().forEach(id => cur.delete(id)); refresh(); });

    $('#filterSeg').on('click', 'button', function () {
        filter = $(this).data('f');
        $('#filterSeg button').removeClass('active');
        $(this).addClass('active');
        applySearch();
    });

    $('#scopeNote').on('click', '#revokeHidden', function (e) {
        e.preventDefault();
        items.filter(p => !inScope(p)).forEach(p => cur.delete(p.id));
        renderScopeNote(); refresh();
        toast('Out-of-scope permissions will be removed when you save.', 'info');
    });

    $('#permissionSearch').on('input', applySearch);
    $('#resetPermissionsBtn').on('click', function () { cur = new Set(orig); renderScopeNote(); refresh(); toast('Unsaved changes discarded.', 'info'); });
    $('#savePermissionsBtn').on('click', save);

    $(document).on('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's' && $('#permissionWorkspace').is(':visible')) { e.preventDefault(); save(); }
    });
    window.addEventListener('beforeunload', function (e) { if (diff().total) { e.preventDefault(); e.returnValue = ''; } });

    loadRoles();
});
</script>
@endpush