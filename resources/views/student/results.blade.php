{{-- resources/views/student/results.blade.php --}}
@extends('layouts.student')

@section('title', 'My Results')

@section('content')
<style>
    .rs-kpis { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 22px; }
    .rs-kpi { display: flex; align-items: center; gap: 14px; padding: 16px 18px; }
    .rs-kpi b { display: block; font: 800 26px/1 'Plus Jakarta Sans', sans-serif; letter-spacing: -.03em; }
    .rs-kpi span { font-size: 12px; color: var(--muted-color); }
    .rs-bar { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
    .rs-bar > div { flex: 1 1 180px; max-width: 260px; }
    .rs-bar label { margin-bottom: 6px; font-size: 12px; font-weight: 700; color: var(--muted-color); }
    .rs-score { min-width: 72px; text-align: right; }
    .rs-score b { display: block; font: 800 24px/1 'Plus Jakarta Sans', sans-serif; letter-spacing: -.03em; }
    .rs-score span { font-size: 11px; color: var(--muted-color); }
    @media (max-width: 760px) {
        .rs-kpis { gap: 8px; }
        .rs-kpi { flex-direction: column; align-items: flex-start; gap: 8px; padding: 14px; }
        .rs-kpi b { font-size: 22px; }
        .rs-bar > div { max-width: none; }
        .st-row > .rs-score { grid-column: 2; text-align: left; }
    }
</style>

<div class="student-content">
    <div class="st-page">

        <header class="st-head">
            <div>
                <h1 class="st-title">My results</h1>
                <p class="st-sub">Every quiz you have finished, with your score.</p>
            </div>
        </header>

        <div class="st-alert" id="rsAlert" hidden>
            <i class="bi bi-exclamation-circle fs-5"></i>
            <span id="rsAlertText"></span>
            <button type="button" id="rsReload">Reload</button>
        </div>

        <section class="rs-kpis" id="rsKpis" hidden aria-label="Results summary">
            <div class="st-card rs-kpi"><span class="st-icon"><i class="bi bi-check2-circle"></i></span><div><b id="kDone">0</b><span>Quizzes finished</span></div></div>
            <div class="st-card rs-kpi"><span class="st-icon"><i class="bi bi-trophy"></i></span><div><b id="kPassed">-</b><span>Passed</span></div></div>
            <div class="st-card rs-kpi"><span class="st-icon"><i class="bi bi-graph-up-arrow"></i></span><div><b id="kAvg">-</b><span>Average score</span></div></div>
        </section>

        <section class="rs-bar" id="rsBar" hidden aria-label="Filter results">
            <div id="rsSubjectWrap" hidden>
                <label for="rsSubject">Subject</label>
                <select id="rsSubject" class="form-select"></select>
            </div>
            <div>
                <label for="rsResult">Result</label>
                <select id="rsResult" class="form-select js-select">
                    <option value="all">All results</option>
                    <option value="passed">Passed</option>
                    <option value="failed">Not passed</option>
                </select>
            </div>
            <div>
                <label for="rsSort">Sort by</label>
                <select id="rsSort" class="form-select js-select">
                    <option value="default">Default order</option>
                    <option value="high">Highest score</option>
                    <option value="low">Lowest score</option>
                </select>
            </div>
        </section>

        <div class="st-list" id="rsList">
            <div class="st-empty"><i class="bi bi-hourglass-split"></i><h3>Loading your results</h3></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const S = window.Student;
    const $ = (id) => document.getElementById(id);

    let items = [];                                    // { quiz, res: {pct, score, total, passed} | null, state }
    const filter = { subject: 'all', result: 'all', sort: 'default' };
    let queued = false;

    function empty(icon, title, text, withButton) {
        $('rsList').innerHTML =
            '<div class="st-empty"><i class="bi ' + icon + '"></i><h3>' + S.esc(title) + '</h3><p>' + S.esc(text) + '</p>' +
            (withButton ? '<a class="btn btn-institute px-4 py-2" href="/student/quizzes">Go to my quizzes</a>' : '') + '</div>';
    }

    function showError(message) {
        $('rsAlertText').textContent = message;
        $('rsAlert').hidden = false;
    }

    // Score taken straight from the quiz list when the API sends it (no extra requests)
    function fromList(q) {
        if (q.last_percentage == null || !q.last_result) return null;
        return {
            pct: Number(q.last_percentage) || 0, score: Number(q.last_score) || 0,
            total: Number(q.total_marks) || 0, passed: String(q.last_result).toLowerCase() === 'passed'
        };
    }

    function fromApi(d) {
        return {
            pct: Number(d.percentage) || 0, score: Number(d.score) || 0,
            total: Number(d.total_marks) || 0, passed: String(d.result || '').toLowerCase() === 'passed'
        };
    }

    // Runs `worker` over the list, a few at a time, so 30 results never means 30 requests at once
    async function pool(list, limit, worker) {
        let next = 0;
        await Promise.all(Array.from({ length: Math.min(limit, list.length) }, async function () {
            while (next < list.length) await worker(list[next++]);
        }));
    }

    async function loadScore(item) {
        try {
            const res = await S.api('GET', '/api/student/result-quiz/' + Number(item.quiz.id));
            item.res = fromApi(res.data || {});
            item.state = 'ready';
        } catch (e) {
            item.state = 'none';
        }
        schedule();
    }

    function visible() {
        const missing = filter.sort === 'high' ? -1 : 101;     // unknown scores go last

        return items.filter(function (it) {
            if (filter.subject !== 'all' && it.quiz.subject_name !== filter.subject) return false;
            if (filter.result === 'passed') return !!(it.res && it.res.passed);
            if (filter.result === 'failed') return !!(it.res && !it.res.passed);
            return true;
        }).sort(function (a, b) {
            if (filter.sort === 'default') return 0;
            const x = a.res ? a.res.pct : missing, y = b.res ? b.res.pct : missing;
            return filter.sort === 'high' ? y - x : x - y;
        });
    }

    function row(it) {
        const q = it.quiz, r = it.res;
        const where = [q.subject_name, q.class_name].filter(Boolean).join(', ') || 'Quiz';

        const score = r
            ? '<div class="rs-score"><b>' + S.esc(r.pct) + '%</b><span>' + S.esc(r.score) + ' of ' + S.esc(r.total) + '</span></div>'
            : '<div class="rs-score"><b>' + (it.state === 'loading' ? '...' : '-') + '</b><span>Score</span></div>';

        const pill = r
            ? '<span class="st-pill ' + (r.passed ? 'passed' : 'failed') + '">' + (r.passed ? 'Passed' : 'Not passed') + '</span>'
            : '<span class="st-pill">' + (it.state === 'loading' ? 'Checking' : 'Result ready') + '</span>';

        return '<article class="st-row' + (r && !r.passed ? ' failed' : '') + '">' +
            '<div class="st-icon"><i class="bi ' + S.subjectIcon(q.subject_name) + '"></i></div>' +
            '<div><h3 class="st-row-title">' + S.esc(q.title) + '</h3><div class="st-row-sub">' + S.esc(where) + '</div></div>' +
            score + pill +
            '<a class="st-btn soft sm" href="/student/result-quiz/' + Number(q.id) + '"><i class="bi bi-trophy"></i> View result</a>' +
            '</article>';
    }

    function renderKpis() {
        const ready = items.filter(function (it) { return it.res; });
        const pending = ready.length < items.length;

        $('kDone').textContent = items.length;
        $('kPassed').textContent = pending && !ready.length ? '-' : ready.filter(function (it) { return it.res.passed; }).length;
        $('kAvg').textContent = ready.length
            ? Math.round(ready.reduce(function (sum, it) { return sum + it.res.pct; }, 0) / ready.length) + '%'
            : '-';
    }

    function render() {
        queued = false;
        renderKpis();

        const shown = visible();

        if (!shown.length) {
            empty('bi-search', 'No results found', 'Try a different filter.', false);
            return;
        }

        $('rsList').innerHTML = shown.map(row).join('');
    }

    function schedule() {
        if (queued) return;
        queued = true;
        requestAnimationFrame(render);
    }

    function setupFilters() {
        const subjects = Array.from(new Set(items.map(function (it) { return it.quiz.subject_name; }).filter(Boolean)));

        if (subjects.length > 1) {
            $('rsSubject').innerHTML = '<option value="all">All subjects</option>' +
                subjects.map(function (s) { return '<option value="' + S.esc(s) + '">' + S.esc(s) + '</option>'; }).join('');
            $('rsSubjectWrap').hidden = false;
            S.select('#rsSubject');
        }

        const bind = { rsSubject: 'subject', rsResult: 'result', rsSort: 'sort' };

        Object.keys(bind).forEach(function (id) {
            jQuery('#' + id).off('change.rs').on('change.rs', function () { filter[bind[id]] = this.value; schedule(); });
        });

        $('rsBar').hidden = items.length < 2;
    }

    async function load() {
        $('rsAlert').hidden = true;

        let data;

        try {
            data = await S.boot();
        } catch (error) {
            showError(error.message);
            empty('bi-exclamation-circle', 'Something went wrong', 'We could not load your quizzes.', false);
            return;
        }

        items = data.quizzes
            .filter(function (q) { return q.attempt_status === 'completed'; })
            .map(function (q) {
                const res = fromList(q);
                return { quiz: q, res: res, state: res ? 'ready' : 'loading' };
            });

        if (!items.length) {
            empty('bi-graph-up-arrow', 'No results yet', 'Finish a quiz and your score will show up here.', true);
            return;
        }

        $('rsKpis').hidden = false;
        setupFilters();
        render();

        pool(items.filter(function (it) { return it.state === 'loading'; }), 4, loadScore);
    }

    $('rsReload').addEventListener('click', load);

    Perm.gate('view_own_results', load, function () {
        empty('bi-lock', 'No access', 'You do not have permission to view results.', false);
    });
})();
</script>
@endpush