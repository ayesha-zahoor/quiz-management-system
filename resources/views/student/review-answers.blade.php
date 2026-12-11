{{-- resources/views/student/review-answers.blade.php --}}
@extends('layouts.student')

@section('title', 'Review Answers')

@section('content')
<style>
    .rv { --st-w: 900px; }

    .rv-summary { display: grid; grid-template-columns: repeat(5, 1fr); gap: 1px; margin-bottom: 20px; overflow: hidden; background: var(--border-color); }
    .rv-stat { padding: 18px 20px; background: var(--surface-color); }
    .rv-stat b { display: block; font: 800 24px/1.1 'Plus Jakarta Sans', sans-serif; letter-spacing: -.03em; }
    .rv-stat span { font-size: 12px; color: var(--muted-color); }
    .rv-stat.ok b { color: var(--success); }
    .rv-stat.bad b { color: var(--danger); }

    .rv-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
    .rv-tab { display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border: 1px solid var(--border-color); border-radius: 999px; background: var(--surface-color); color: var(--text-color); font-size: 13px; font-weight: 700; }
    .rv-tab b { padding: 0 8px; border-radius: 999px; background: var(--background-color); color: var(--muted-color); font-size: 11px; line-height: 20px; }
    .rv-tab:hover { border-color: var(--primary-color); }
    .rv-tab.active { border-color: var(--primary-color); background: var(--primary-soft); color: var(--secondary-color); }

    .rv-q { margin-bottom: 16px; padding: 22px; border-left: 4px solid var(--border-color); animation: st-appear .3s ease both; }
    .rv-q.correct { border-left-color: var(--success); }
    .rv-q.wrong { border-left-color: var(--danger); }
    .rv-q.skipped { border-left-color: var(--warning); }
    .rv-q-head { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .rv-q-head h3 { margin: 0; font-size: 16px; font-weight: 800; }
    .rv-q-head small { margin-left: auto; color: var(--muted-color); }
    .rv-text { font-size: 16px; font-weight: 600; line-height: 1.7; overflow-wrap: anywhere; }
    .rv-img { display: block; max-width: 100%; max-height: 260px; margin: 12px 0; border-radius: 12px; object-fit: contain; }

    .rv-opt { display: flex; align-items: center; gap: 12px; margin-top: 9px; padding: 12px 14px; border: 1px solid var(--border-color); border-radius: 12px; background: var(--background-color); }
    .rv-opt.correct { border-color: var(--success); background: var(--success-soft); color: var(--success-ink); }
    .rv-opt.wrong { border-color: var(--danger); background: var(--danger-soft); color: var(--danger-ink); }
    .rv-letter { width: 28px; height: 28px; flex: 0 0 28px; display: grid; place-items: center; border-radius: 8px; background: rgba(0, 0, 0, .07); font-weight: 800; }
    .rv-opt-body { flex: 1; min-width: 0; overflow-wrap: anywhere; }
    .rv-opt-img { display: block; max-width: 130px; max-height: 100px; margin-top: 8px; object-fit: contain; }
    .rv-tag { font-size: 12px; font-weight: 800; white-space: nowrap; }

    .rv-note { margin-top: 14px; font-size: 13px; font-weight: 700; color: var(--muted-color); }
    .correct > .rv-note { color: var(--success-ink); }
    .wrong > .rv-note { color: var(--danger-ink); }
    .skipped > .rv-note { color: var(--warning-ink); }

    .rv-foot { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 24px; }

    @media (max-width: 700px) {
        .rv-summary { grid-template-columns: repeat(2, 1fr); }
        .rv-q { padding: 16px; }
        .rv-tag { white-space: normal; text-align: right; }
    }
</style>

<div class="student-content">
    <div class="st-page rv">

        <a class="st-back" href="{{ url('/student/result-quiz/' . $quiz->id) }}"><i class="bi bi-arrow-left"></i> Back to my result</a>

        <header class="st-head">
            <div>
                <h1 class="st-title">Review your answers</h1>
                <p class="st-sub" id="rvQuiz">Loading quiz review...</p>
            </div>
        </header>

        <div class="st-alert" id="rvAlert" hidden>
            <i class="bi bi-exclamation-circle fs-5"></i>
            <span id="rvAlertText"></span>
            <button type="button" id="rvReload">Reload</button>
        </div>

        <div id="rvContent" hidden>
            <section class="st-card rv-summary" aria-label="Summary">
                <div class="rv-stat"><b id="sScore">0</b><span>Your score</span></div>
                <div class="rv-stat"><b id="sPct">0%</b><span>Percentage</span></div>
                <div class="rv-stat ok"><b id="sCorrect">0</b><span>Correct</span></div>
                <div class="rv-stat bad"><b id="sWrong">0</b><span>Incorrect</span></div>
                <div class="rv-stat"><b id="sSkipped">0</b><span>Skipped</span></div>
            </section>

            <div class="rv-tabs" id="rvTabs" role="group" aria-label="Filter questions"></div>
            <div id="rvList"></div>

            <div class="rv-foot">
                <a class="btn btn-institute px-4 py-2" href="{{ url('/student/results') }}"><i class="bi bi-graph-up-arrow me-2"></i>All my results</a>
                <a class="st-btn" href="{{ url('/student/quizzes') }}"><i class="bi bi-journal-check"></i>Browse quizzes</a>
            </div>
        </div>

        <div class="st-empty" id="rvLoading"><i class="bi bi-hourglass-split"></i><h3>Loading your review</h3></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const S = window.Student;
    const QUIZ_ID = @json($quiz->id);
    const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
    const $ = (id) => document.getElementById(id);

    const NOTES = {
        correct: 'You answered this question correctly.',
        wrong: 'Your answer was incorrect. The correct answer is highlighted in green.',
        skipped: 'You did not answer this question. The correct answer is highlighted in green.'
    };

    const TABS = [['all', 'All'], ['wrong', 'Incorrect'], ['skipped', 'Skipped'], ['correct', 'Correct']];

    let questions = [];     // each with .status: 'correct' | 'wrong' | 'skipped'
    let tab = 'all';

    function statusOf(q) {
        if (q.is_correct) return 'correct';
        return (q.options || []).some(function (o) { return o.is_selected; }) ? 'wrong' : 'skipped';
    }

    function showError(message) {
        $('rvLoading').hidden = true;
        $('rvContent').hidden = true;
        $('rvAlertText').textContent = message;
        $('rvAlert').hidden = false;
    }

    function optionHtml(o, i) {
        let css = '', tag = '';

        if (o.is_correct && o.is_selected) { css = 'correct'; tag = 'Your answer, correct'; }
        else if (o.is_correct) { css = 'correct'; tag = 'Correct answer'; }
        else if (o.is_selected) { css = 'wrong'; tag = 'Your answer'; }

        const img = S.safeUrl(o.image_url);

        return '<div class="rv-opt ' + css + '">' +
            '<span class="rv-letter">' + (LETTERS[i] || (i + 1)) + '</span>' +
            '<div class="rv-opt-body"><div>' + S.esc(o.option_text) + '</div>' +
            (img ? '<img class="rv-opt-img" src="' + S.esc(img) + '" alt="" loading="lazy">' : '') + '</div>' +
            (tag ? '<span class="rv-tag">' + tag + '</span>' : '') +
            '</div>';
    }

    function questionHtml(q, n) {
        const img = S.safeUrl(q.image_url);
        const marks = Number(q.marks_per_question) || 0;
        const pill = { correct: '<span class="st-pill passed">Correct</span>', wrong: '<span class="st-pill failed">Incorrect</span>', skipped: '<span class="st-pill">Skipped</span>' }[q.status];

        return '<article class="st-card rv-q ' + q.status + '">' +
            '<div class="rv-q-head"><h3>Question ' + n + '</h3>' + pill + '<small>' + S.plural(marks, 'mark') + '</small></div>' +
            '<div class="rv-text">' + S.esc(q.question_text) + '</div>' +
            (img ? '<img class="rv-img" src="' + S.esc(img) + '" alt="Question image" loading="lazy">' : '') +
            '<div>' + (q.options || []).map(optionHtml).join('') + '</div>' +
            '<div class="rv-note">' + NOTES[q.status] + '</div>' +
            '</article>';
    }

    function renderTabs() {
        const count = function (key) { return key === 'all' ? questions.length : questions.filter(function (q) { return q.status === key; }).length; };

        $('rvTabs').innerHTML = TABS.filter(function (t) { return t[0] === 'all' || count(t[0]) > 0; }).map(function (t) {
            return '<button type="button" class="rv-tab' + (tab === t[0] ? ' active' : '') + '" data-tab="' + t[0] + '" aria-pressed="' + (tab === t[0]) + '">' +
                t[1] + '<b>' + count(t[0]) + '</b></button>';
        }).join('');
    }

    function renderList() {
        // Numbers stay the same when filtering: Question 7 is always Question 7
        $('rvList').innerHTML = questions.map(function (q, i) { return tab === 'all' || q.status === tab ? questionHtml(q, i + 1) : ''; }).join('');
    }

    async function load() {
        $('rvAlert').hidden = true;
        $('rvLoading').hidden = false;

        try {
            const res = await S.api('GET', '/api/student/result-quiz/' + QUIZ_ID);
            const data = res.data || {};

            questions = (Array.isArray(data.questions) ? data.questions : []).map(function (q) {
                return Object.assign({}, q, { status: statusOf(q) });
            });

            if (!questions.length) throw new Error('No question review is available for this quiz.');

            const count = function (key) { return questions.filter(function (q) { return q.status === key; }).length; };

            $('rvQuiz').textContent = data.quiz_title || 'Quiz review';
            $('sScore').textContent = (data.score ?? 0) + ' / ' + (data.total_marks ?? 0);
            $('sPct').textContent = (data.percentage ?? 0) + '%';
            $('sCorrect').textContent = count('correct');
            $('sWrong').textContent = count('wrong');
            $('sSkipped').textContent = count('skipped');

            tab = 'all';
            renderTabs();
            renderList();

            $('rvLoading').hidden = true;
            $('rvContent').hidden = false;
        } catch (error) {
            showError(error.message || 'Something went wrong while loading your review.');
        }
    }

    $('rvTabs').addEventListener('click', function (event) {
        const button = event.target.closest('[data-tab]');
        if (!button) return;

        tab = button.dataset.tab;
        renderTabs();
        renderList();
    });

    $('rvReload').addEventListener('click', load);

    Perm.gate('view_own_results', load, function () {
        showError('You do not have permission to review your results.');
        $('rvReload').hidden = true;
    });
})();
</script>
@endpush