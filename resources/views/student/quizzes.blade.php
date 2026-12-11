{{-- resources/views/student/quizzes.blade.php --}}
@extends('layouts.student')

@section('title', 'My Quizzes')

@section('content')
<style>
    /* Only what is specific to this page. Rows, pills, buttons, states come from student.css */
    .qz-art { display: none; width: 92px; height: 92px; place-items: center; border-radius: 28px; background: var(--primary-soft); color: var(--secondary-color); font-size: 44px; transform: rotate(-5deg); }

    .qz-cont { display: flex; align-items: center; flex-wrap: wrap; gap: 18px; margin-bottom: 26px; padding: 20px 22px; border-radius: 20px; background: var(--primary-soft); border: 1px solid color-mix(in srgb, var(--primary-color) 38%, var(--border-color)); }
    .qz-cont-icon { width: 50px; height: 50px; flex: 0 0 auto; display: grid; place-items: center; border-radius: 16px; background: var(--surface-color); color: var(--secondary-color); font-size: 23px; }
    .qz-cont-text { flex: 1 1 240px; min-width: 0; }
    .qz-cont-label { font-size: 12px; font-weight: 800; color: var(--secondary-color); }
    .qz-cont-title { margin: 3px 0 2px; font-size: 19px; font-weight: 800; overflow-wrap: anywhere; }
    .qz-cont-meta { font-size: 12px; color: var(--muted-color); }

    .qz-tools { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; border-bottom: 1px solid var(--border-color); }
    .qz-tabs { display: flex; flex-wrap: wrap; gap: 26px; }
    .qz-tab { display: inline-flex; align-items: center; gap: 8px; margin-bottom: -1px; padding: 10px 2px 12px; border: 0; border-bottom: 3px solid transparent; background: transparent; color: var(--muted-color); font-size: 14px; font-weight: 700; transition: color .2s ease, border-color .2s ease; }
    .qz-tab:hover { color: var(--text-color); }
    .qz-tab b { padding: 1px 9px; border: 1px solid var(--border-color); border-radius: 999px; background: var(--background-color); color: var(--muted-color); font-size: 11px; }
    .qz-tab.active { color: var(--text-color); border-bottom-color: var(--primary-color); }
    .qz-tab.active b { border-color: transparent; background: var(--primary-soft); color: var(--secondary-color); }

    .qz-filters { display: flex; flex-wrap: wrap; gap: 10px; padding-bottom: 10px; }
    .qz-filters > * { width: 230px; }
    .qz-search { position: relative; margin: 0; }
    .qz-search i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--muted-color); }
    .qz-search input { width: 100%; height: 46px; padding: 0 14px 0 40px; border: 1px solid var(--border-color); border-radius: 12px; outline: none; background: var(--surface-color); color: var(--text-color); font: inherit; font-size: 13px; }
    .qz-search input:focus { border-color: var(--primary-color); box-shadow: 0 0 0 4px color-mix(in srgb, var(--primary-color) 16%, transparent); }

    .qz-group { grid-column: 1 / -1; display: flex; align-items: center; gap: 10px; margin: 16px 0 2px; font-size: 14px; font-weight: 800; color: var(--muted-color); }
    .qz-group:first-child { margin-top: 0; }
    .qz-group span { padding: 1px 9px; border: 1px solid var(--border-color); border-radius: 999px; background: var(--surface-color); font-size: 11px; }

    .qz-act { min-height: 38px; padding: 0 16px; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; gap: 8px; white-space: nowrap; }

    /* ---------- Junior (primary / elementary): big, friendly, few words ---------- */
    body[data-style="junior"] .st-head { justify-content: flex-start; align-items: center; gap: 22px; }
    body[data-style="junior"] .qz-art { display: grid; order: -1; }
    body[data-style="junior"] .st-title { font-size: clamp(32px, 4.5vw, 46px); }
    body[data-style="junior"] .st-sub { font-size: 17px; }
    body[data-style="junior"] .qz-search { display: none; }
    body[data-style="junior"] .qz-tab { padding: 12px 4px 14px; font-size: 16px; }
    body[data-style="junior"] .qz-group { font-size: 20px; color: var(--text-color); }
    body[data-style="junior"] .qz-cont { padding: 24px; border-radius: 26px; }
    body[data-style="junior"] .qz-cont-title { font-size: 24px; }
    body[data-style="junior"] .qz-cont-label, body[data-style="junior"] .qz-cont-meta { font-size: 15px; }
    body[data-style="junior"] .qz-act { min-height: 56px; border-radius: 18px; font-size: 16px; }
    body[data-style="junior"] .st-list { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
    body[data-level="elementary"] .st-list { grid-template-columns: repeat(3, minmax(0, 1fr)); }

    .jr-card { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 28px 22px 24px; border: 2px solid var(--border-color); border-radius: 28px; background: var(--surface-color); text-align: center; transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease; animation: st-appear .3s ease both; }
    .jr-card:hover { transform: translateY(-5px); border-color: var(--primary-color); box-shadow: var(--shadow-hover); }
    .jr-icon { width: 82px; height: 82px; display: grid; place-items: center; margin-bottom: 8px; border-radius: 26px; background: var(--primary-soft); color: var(--secondary-color); font-size: 40px; transform: rotate(-4deg); }
    .jr-card .st-row-title { margin: 6px 0 2px; font-size: 21px; }
    .jr-card .st-row-sub { font-size: 14px; font-weight: 700; }
    .jr-chips { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin: 12px 0 16px; }
    .jr-card .qz-act { width: 100%; }
    body[data-level="elementary"] .jr-icon { width: 68px; height: 68px; font-size: 32px; border-radius: 22px; }
    body[data-level="elementary"] .jr-card .st-row-title { font-size: 19px; }

    @media (max-width: 1200px) { body[data-level="elementary"] .st-list { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 760px) {
        .qz-filters, .qz-filters > * { width: 100%; }
        .qz-tabs { flex-wrap: nowrap; gap: 18px; overflow-x: auto; }
        .qz-tab { flex: 0 0 auto; }
        .qz-cont .qz-act { width: 100%; }
    }
    @media (max-width: 700px) {
        body[data-style="junior"] .qz-art { width: 64px; height: 64px; font-size: 30px; border-radius: 20px; }
        body[data-style="junior"] .st-list, body[data-level="elementary"] .st-list { grid-template-columns: 1fr; }
    }
    @media (max-width: 400px) { body[data-style="junior"] .qz-art { display: none; } }
    @media (prefers-reduced-motion: reduce) { .jr-icon, .qz-art { transform: none !important; } }
</style>

<div class="student-content">
    <div class="st-page" id="qzPage">

        <header class="st-head">
            <div>
                <h1 class="st-title" id="qzTitle">My quizzes</h1>
                <p class="st-sub" id="qzSub">Everything your teachers have assigned to you.</p>
            </div>
            <div class="qz-art"><i class="bi bi-journal-check"></i></div>
        </header>

        <div class="st-alert" id="qzAlert" hidden>
            <i class="bi bi-exclamation-circle fs-5"></i>
            <span id="qzAlertText"></span>
            <button type="button" id="qzReload">Reload</button>
        </div>

        {{-- Only shows when there is an unfinished quiz --}}
        <section class="qz-cont" id="qzCont" hidden>
            <div class="qz-cont-icon"><i class="bi bi-hourglass-split"></i></div>
            <div class="qz-cont-text">
                <div class="qz-cont-label" id="contLabel"></div>
                <div class="qz-cont-title" id="contTitle"></div>
                <div class="qz-cont-meta" id="contMeta"></div>
            </div>
            <button type="button" class="btn btn-institute qz-act js-quiz-action" id="contBtn" data-status="in_progress"></button>
        </section>

        <div id="qzMain">
            <div class="qz-tools">
                <div class="qz-tabs" id="qzTabs" role="group" aria-label="Filter by progress">
                    <button type="button" class="qz-tab active" data-status="all">All <b id="tAll">0</b></button>
                    <button type="button" class="qz-tab" data-status="todo">To do <b id="tTodo">0</b></button>
                    <button type="button" class="qz-tab" data-status="in_progress">In progress <b id="tProgress">0</b></button>
                    <button type="button" class="qz-tab" data-status="completed">Done <b id="tDone">0</b></button>
                </div>

                <div class="qz-filters">
                    <div id="qzSubjectWrap" hidden>
                        <select id="qzSubject" class="form-select" data-placeholder="All subjects" aria-label="Filter by subject"></select>
                    </div>
                    <label class="qz-search">
                        <i class="bi bi-search"></i>
                        <input type="search" id="qzSearch" placeholder="Search by quiz or subject..." aria-label="Search quizzes">
                    </label>
                </div>
            </div>

            <div class="st-list" id="qzList">
                <div class="st-empty"><i class="bi bi-journal-bookmark"></i><h3>Loading quizzes</h3><p>Your available quizzes will appear here.</p></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const S = window.Student;
    const $ = (id) => document.getElementById(id);

    const COPY = {
        junior: {
            title: 'Pick a quiz', sub: 'Tap a quiz to begin.', cont: 'Keep going!',
            start: 'Start', resume: 'Keep going', result: 'See my result',
            groups: { in_progress: 'Keep going', todo: 'New quizzes', completed: 'Finished' }
        },
        senior: {
            title: 'My quizzes', cont: 'Continue where you left off',
            start: 'Start quiz', resume: 'Continue quiz', result: 'View result',
            groups: { in_progress: 'In progress', todo: 'Ready to start', completed: 'Completed' }
        }
    };

    const CSS = { todo: 'todo', in_progress: 'progress', completed: 'done' };   // status -> class in student.css
    const ORDER = { in_progress: 0, todo: 1, completed: 2 };                    // unfinished first

    let quizzes = [];
    let filters = { status: 'all', subject: 'all', search: '' };
    let subjectReady = false;

    const style = () => document.body.dataset.style === 'junior' ? 'junior' : 'senior';

    function statusOf(q) {
        return q.attempt_status === 'completed' ? 'completed' : q.attempt_status === 'in_progress' ? 'in_progress' : 'todo';
    }

    function counts() {
        const done = quizzes.filter(function (q) { return statusOf(q) === 'completed'; }).length;
        const progress = quizzes.filter(function (q) { return statusOf(q) === 'in_progress'; }).length;
        return { all: quizzes.length, done: done, progress: progress, todo: quizzes.length - done - progress };
    }

    function showError(message) {
        $('qzAlertText').textContent = message;
        $('qzAlert').hidden = false;
    }

    function emptyState(icon, title, text) {
        $('qzList').innerHTML = '<div class="st-empty"><i class="bi ' + icon + '"></i><h3>' + S.esc(title) + '</h3><p>' + S.esc(text) + '</p></div>';
    }


    /* ---------- Pieces of a quiz ---------- */

    function label(q) {
        const copy = COPY[style()], status = statusOf(q);
        if (status === 'completed') return '<i class="bi bi-bar-chart-line"></i> ' + copy.result;
        return '<i class="bi bi-play-fill"></i> ' + (status === 'in_progress' ? copy.resume : copy.start);
    }

    function actionHtml(q) {
        const status = statusOf(q);
        if (!Perm.can(status === 'completed' ? 'view_own_results' : 'take_quizzes')) return '';

        return '<button type="button" class="qz-act js-quiz-action ' + (status === 'completed' ? 'st-btn soft' : 'btn btn-institute') + '" ' +
            'data-id="' + Number(q.id) + '" data-status="' + status + '">' + label(q) + '</button>';
    }

    // From the API: max = used + remaining, so nothing is hardcoded
    function attemptsText(q) {
        const used = Number(q.attempts_used) || 0;
        if (!used) return '';

        const left = Math.max(0, Number(q.attempts_remaining) || 0);
        return left > 0 ? S.plural(left, 'attempt') + ' left' : 'All ' + (used + left) + ' attempts used';
    }

    function juniorCard(q) {
        const status = statusOf(q);
        const text = { completed: 'Finished', in_progress: 'Not finished yet', todo: 'New' }[status];
        const icon = { completed: 'bi-check-circle-fill', in_progress: 'bi-hourglass-split', todo: 'bi-stars' }[status];
        const tries = attemptsText(q);

        return '<article class="jr-card">' +
            '<div class="jr-icon"><i class="bi ' + S.subjectIcon(q.subject_name) + '"></i></div>' +
            '<h3 class="st-row-title">' + S.esc(q.title) + '</h3>' +
            '<div class="st-row-sub">' + S.esc(q.subject_name || 'Fun quiz') + '</div>' +
            '<div class="jr-chips">' +
                '<span class="st-pill"><i class="bi bi-clock"></i> ' + (Number(q.time_limit_minutes) || 0) + ' min</span>' +
                '<span class="st-pill ' + CSS[status] + '"><i class="bi ' + icon + '"></i> ' + text + '</span>' +
                (tries ? '<span class="st-pill"><i class="bi bi-arrow-repeat"></i> ' + S.esc(tries) + '</span>' : '') +
            '</div>' + actionHtml(q) + '</article>';
    }

    function seniorRow(q) {
        const status = statusOf(q);
        const text = { completed: 'Completed', in_progress: 'In progress', todo: 'Ready to begin' }[status];
        const where = [q.subject_name || 'General quiz', q.class_name].filter(Boolean).join(', ');
        const tries = attemptsText(q);

        return '<article class="st-row ' + CSS[status] + '">' +
            '<div class="st-icon"><i class="bi ' + S.subjectIcon(q.subject_name) + '"></i></div>' +
            '<div><h3 class="st-row-title">' + S.esc(q.title) + '</h3><div class="st-row-sub">' + S.esc(where) + '</div></div>' +
            '<div class="st-meta">' +
                '<span><i class="bi bi-clock"></i> ' + (Number(q.time_limit_minutes) || 0) + ' minutes</span>' +
                '<span><i class="bi bi-award"></i> ' + (Number(q.total_marks) || 0) + ' marks</span>' +
                (tries ? '<span><i class="bi bi-arrow-repeat"></i> ' + S.esc(tries) + '</span>' : '') +
            '</div>' +
            '<span class="st-pill ' + CSS[status] + '">' + text + '</span>' +
            actionHtml(q) + '</article>';
    }


    /* ---------- Drawing the page ---------- */

    function renderHeader() {
        const c = counts(), junior = style() === 'junior';

        $('tAll').textContent = c.all;
        $('tTodo').textContent = c.todo;
        $('tProgress').textContent = c.progress;
        $('tDone').textContent = c.done;

        $('qzTitle').textContent = COPY[style()].title;
        $('contLabel').textContent = COPY[style()].cont;

        if (junior) { $('qzSub').textContent = COPY.junior.sub; return; }

        const parts = [];
        if (c.progress) parts.push(c.progress + ' in progress');
        if (c.todo) parts.push(c.todo + ' to do');
        if (c.done) parts.push(c.done + ' done');

        $('qzSub').textContent = c.all
            ? S.plural(c.all, 'quiz', 'quizzes') + ': ' + parts.join(', ') + '.'
            : 'No quizzes have been assigned to you yet.';
    }

    function renderSubjects() {
        const names = Array.from(new Set(quizzes.map(function (q) { return q.subject_name; }).filter(Boolean)));
        $('qzSubjectWrap').hidden = names.length < 2;          // one subject: nothing to choose

        if (names.length < 2 || subjectReady) return;

        $('qzSubject').innerHTML = '<option value="all">All subjects</option>' +
            names.map(function (n) { return '<option value="' + S.esc(n) + '">' + S.esc(n) + '</option>'; }).join('');

        S.select('#qzSubject');
        jQuery('#qzSubject').off('change.qz').on('change.qz', function () { filters.subject = this.value; renderList(); });
        subjectReady = true;
    }

    function renderContinue() {
        const open = quizzes.filter(function (q) { return statusOf(q) === 'in_progress'; });

        if (!open.length || !Perm.can('take_quizzes')) { $('qzCont').hidden = true; return; }

        const q = open[0];
        const more = open.length > 1 ? ', plus ' + (open.length - 1) + ' more in progress' : '';

        $('contTitle').textContent = q.title;
        $('contMeta').textContent = [q.subject_name, (Number(q.time_limit_minutes) || 0) + ' min'].filter(Boolean).join(', ') + more;
        $('contBtn').dataset.id = q.id;
        $('contBtn').innerHTML = label(q);
        $('qzCont').hidden = false;
    }

    function renderList() {
        const term = filters.search.toLowerCase();
        const card = style() === 'junior' ? juniorCard : seniorRow;

        const shown = quizzes.filter(function (q) {
            return (filters.status === 'all' || statusOf(q) === filters.status)
                && (filters.subject === 'all' || q.subject_name === filters.subject)
                && [q.title, q.subject_name, q.class_name].join(' ').toLowerCase().includes(term);
        }).sort(function (a, b) { return ORDER[statusOf(a)] - ORDER[statusOf(b)]; });

        if (!shown.length) {
            return quizzes.length
                ? emptyState('bi-search', 'No quizzes found', 'Try a different filter or search.')
                : emptyState('bi-journal-bookmark', 'No quizzes yet', 'When your teacher publishes a quiz for your class, it will show up here.');
        }

        // On "All", group by progress (only when there is more than one group)
        const groups = ['in_progress', 'todo', 'completed']
            .map(function (s) { return { s: s, items: shown.filter(function (q) { return statusOf(q) === s; }) }; })
            .filter(function (g) { return g.items.length; });

        $('qzList').innerHTML = filters.status === 'all' && groups.length > 1
            ? groups.map(function (g) {
                return '<h3 class="qz-group">' + COPY[style()].groups[g.s] + '<span>' + g.items.length + '</span></h3>' + g.items.map(card).join('');
            }).join('')
            : shown.map(card).join('');
    }

    async function load() {
        $('qzAlert').hidden = true;

        try {
            const data = await S.boot();
            quizzes = data.quizzes;

            renderHeader();
            renderSubjects();
            renderContinue();
            renderList();
        } catch (error) {
            showError(error.message);
            emptyState('bi-exclamation-circle', 'Could not load quizzes', 'Please reload the page and try again.');
        }
    }


    /* ---------- Clicks ---------- */

    $('qzTabs').addEventListener('click', function (event) {
        const tab = event.target.closest('.qz-tab');
        if (!tab) return;

        filters.status = tab.dataset.status;
        document.querySelectorAll('.qz-tab').forEach(function (t) { t.classList.toggle('active', t === tab); });
        renderList();
    });

    $('qzSearch').addEventListener('input', function () { filters.search = this.value.trim(); renderList(); });

    // One handler for list buttons and the "continue" button
    $('qzPage').addEventListener('click', async function (event) {
        const button = event.target.closest('.js-quiz-action');
        if (!button) return;

        const id = Number(button.dataset.id);

        if (button.dataset.status === 'completed') {
            if (Perm.can('view_own_results')) window.location.href = '/student/result-quiz/' + id;
            return;
        }

        if (!Perm.can('take_quizzes')) return;

        const original = button.innerHTML;
        button.disabled = true;
        button.textContent = 'Opening...';

        try {
            await S.startQuiz(id);
        } catch (error) {
            button.disabled = false;
            button.innerHTML = original;
            QuizDialog.alert({ type: 'error', title: 'Could not open this quiz', message: error.message });
        }
    });

    $('qzReload').addEventListener('click', function () { S.boot(true).then(load, load); });

    Perm.gate('view_quizzes', load, function () {
        $('qzMain').innerHTML = '<div class="st-empty"><i class="bi bi-lock"></i><h3>No access</h3><p>You do not have permission to view quizzes.</p></div>';
    });
})();
</script>
@endpush