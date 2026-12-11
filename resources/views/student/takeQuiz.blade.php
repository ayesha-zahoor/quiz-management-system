{{-- resources/views/student/takeQuiz.blade.php --}}
@extends('layouts.student')

@section('title', 'Take Quiz')

@section('content')
<div class="student-content">
<div class="tq">

    <header class="tq-head">
        <div class="tq-head-in">
            <button type="button" class="tq-icon-btn" id="exitBtn" aria-label="Leave quiz"><i class="bi bi-x-lg"></i></button>

            <div class="tq-head-title">
                <h1 id="quizTitle">Quiz</h1>
                <div id="quizSubtitle">Loading...</div>
            </div>

            <div class="tq-timer" id="timerBox" hidden><i class="bi bi-clock"></i><span id="timer">--:--</span></div>
        </div>
    </header>

    <div class="st-card tq-state" id="loadingState">
        <div class="spinner-border mb-3" style="color: var(--primary-color)" role="status"></div>
        <h4>Getting your quiz ready</h4>
        <p>One moment please.</p>
    </div>

    <div class="st-card tq-state" id="errorState" hidden>
        <i class="bi bi-exclamation-circle" style="color: var(--danger)"></i>
        <h4>We couldn't open this quiz</h4>
        <p id="errorMessage">Please try again.</p>
        <div class="tq-state-actions">
            <a href="{{ url('/student/quizzes') }}" class="st-btn">Back to my quizzes</a>
            <button type="button" class="st-btn primary" id="retryBtn">Try again</button>
        </div>
    </div>

    <div id="quizContent" hidden>
        <div class="tq-layout">

            <section>
                <div class="st-card tq-card" id="questionCard">

                    <div class="tq-top">
                        <span class="tq-pill" id="counter">Question 1</span>
                        <span class="tq-marks"><i class="bi bi-award"></i> <span id="marks">1 mark</span></span>
                        <button type="button" class="tq-flag" id="flagBtn"></button>
                    </div>

                    <div class="tq-progress"><div id="progressBar"></div></div>
                    <div class="tq-progress-text" id="progressText">0 of 0 answered</div>

                    <div class="tq-image" id="imageWrap" hidden><img id="qImage" src="" alt="Question picture"></div>

                    <h2 class="tq-text" id="qText"></h2>
                    <p class="tq-urdu" id="qTextUrdu" dir="rtl" lang="ur" hidden></p>

                    <div class="tq-listen-row">
                        <button type="button" class="tq-listen" id="listenBtn">
                            <i class="bi bi-volume-up-fill"></i><span>Listen</span>
                        </button>
                        <div class="tq-lang" id="langToggle" role="group" aria-label="Listen in">
                            <button type="button" data-lang="en" class="active">English</button>
                            <button type="button" data-lang="ur" lang="ur">اردو</button>
                        </div>
                    </div>

                    <div class="tq-options" id="options" role="radiogroup" aria-label="Answer options"></div>

                    <div class="tq-foot">
                        <button type="button" class="st-btn" id="prevBtn"><i class="bi bi-arrow-left"></i> Back</button>
                        <div class="tq-save" id="saveState" aria-live="polite"></div>
                        <button type="button" class="st-btn primary" id="nextBtn">Next <i class="bi bi-arrow-right"></i></button>
                    </div>

                </div>
            </section>

            <aside>
                <div class="st-card tq-side">
                    <h3 id="navTitle">Question navigator</h3>
                    <p>Tap a number to jump to that question.</p>

                    <div class="tq-grid" id="grid"></div>

                    <div class="tq-legend">
                        <span class="l-answered">Answered</span>
                        <span class="l-current">Current</span>
                        <span class="l-flag">For review</span>
                    </div>

                    <div class="tq-stat"><span>Total questions</span><strong id="totalQuestions">0</strong></div>
                    <div class="tq-stat"><span>Answered</span><strong id="answeredCount">0</strong></div>

                    <button type="button" class="st-btn primary tq-finish" id="submitBtn"><i class="bi bi-send"></i> Finish quiz</button>
                </div>
            </aside>

        </div>
    </div>

</div>
</div>

{{-- Time is up (cannot be dismissed) --}}
<div class="tq-overlay" id="timeUp" role="alertdialog" aria-live="assertive" hidden>
    <div class="tq-overlay-card">
        <div class="spinner-border mb-3" id="timeUpSpinner" style="color: var(--primary-color)" role="status"></div>
        <h4 id="timeUpTitle">Time's up!</h4>
        <p id="timeUpText">Sending your answers...</p>
        <button type="button" class="st-btn primary mt-3" id="timeUpRetry" hidden>Try again</button>
    </div>
</div>
@endsection

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Noto+Nastaliq+Urdu&display=swap" rel="stylesheet">
<style>
    .tq { max-width: 1240px; margin: 0 auto; }

    /* ---------- Header ---------- */
    .tq-head { position: sticky; top: 79px; z-index: 1010; margin-bottom: 20px; background: var(--surface-color); border: 1px solid var(--border-color); border-radius: 18px; box-shadow: var(--shadow-soft); }
    .tq-head-in { display: flex; align-items: center; gap: 14px; padding: 12px 16px; }
    .tq-head-title { flex: 1; min-width: 0; }
    .tq-head-title h1 { margin: 0; overflow: hidden; font-size: 18px; font-weight: 800; white-space: nowrap; text-overflow: ellipsis; }
    .tq-head-title div { margin-top: 2px; font-size: 12px; color: var(--muted-color); }
    .tq-icon-btn { flex: 0 0 auto; width: 42px; height: 42px; display: grid; place-items: center; border: 1px solid var(--border-color); border-radius: 12px; background: var(--surface-color); color: var(--text-color); }
    .tq-icon-btn:hover { background: var(--primary-soft); }

    .tq-timer { display: inline-flex; align-items: center; gap: 8px; padding: 10px 15px; border-radius: 12px; background: var(--primary-soft); color: var(--secondary-color); font-weight: 800; font-variant-numeric: tabular-nums; transition: background .3s, color .3s; }
    .tq-timer.warn { background: var(--danger-soft); color: var(--danger-ink); animation: tq-pulse 1.4s ease-in-out infinite; }
    @keyframes tq-pulse { 50% { transform: scale(1.04); } }

    /* ---------- Layout and cards ---------- */
    .tq-layout { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 22px; align-items: start; }
    .tq-card { padding: 26px; }
    .tq-side { position: sticky; top: 190px; padding: 22px; }
    .tq-state { padding: 70px 20px; text-align: center; }
    .tq-state > i { font-size: 44px; }
    .tq-state p { margin: 0 0 14px; color: var(--muted-color); }
    .tq-state-actions { display: flex; justify-content: center; flex-wrap: wrap; gap: 10px; }

    /* ---------- Question ---------- */
    .tq-top { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 16px; }
    .tq-pill { padding: 7px 13px; border-radius: 10px; background: var(--primary-soft); color: var(--secondary-color); font-size: 13px; font-weight: 800; }
    .tq-marks { font-size: 13px; color: var(--muted-color); }
    .tq-flag { margin-left: auto; display: inline-flex; align-items: center; gap: 7px; padding: 7px 12px; border: 1px solid var(--border-color); border-radius: 10px; background: var(--surface-color); color: var(--muted-color); font-size: 13px; font-weight: 700; }
    .tq-flag.on { border-color: var(--warning); background: var(--warning-soft); color: var(--warning-ink); }

    .tq-progress { height: 8px; overflow: hidden; border-radius: 99px; background: var(--border-color); }
    .tq-progress div { width: 0; height: 100%; border-radius: 99px; background: var(--primary-color); transition: width .4s ease; }
    .tq-progress-text { margin: 8px 0 18px; font-size: 12px; color: var(--muted-color); }

    .tq-image { margin-bottom: 14px; text-align: center; }
    .tq-image img { max-width: 100%; max-height: 300px; border: 1px solid var(--border-color); border-radius: 16px; background: #fff; }
    .tq-text { margin: 4px 0 18px; font-size: 22px; font-weight: 700; line-height: 1.55; overflow-wrap: anywhere; }
    .tq-urdu { margin: -6px 0 16px; padding: 10px 14px; border-radius: 12px; background: var(--primary-soft); font-family: 'Noto Nastaliq Urdu', 'Jameel Noori Nastaleeq', 'Segoe UI', serif; font-size: 20px; line-height: 2.1; }

    .tq-listen-row { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; }
    .tq-listen { display: inline-flex; align-items: center; gap: 10px; padding: 11px 18px; border: 0; border-radius: 14px; background: var(--secondary-color); color: var(--on-secondary); font-weight: 800; transition: transform .2s ease; }
    .tq-listen:hover { transform: translateY(-2px); }
    .tq-listen.playing { background: var(--primary-color); color: var(--on-primary); }
    .tq-listen i { font-size: 20px; }
    .tq-lang { display: inline-flex; gap: 4px; padding: 4px; border: 1px solid var(--border-color); border-radius: 12px; background: var(--surface-color); }
    .tq-lang button { min-width: 64px; padding: 7px 14px; border: 0; border-radius: 9px; background: transparent; color: var(--muted-color); font-size: 14px; font-weight: 700; }
    .tq-lang button.active { background: var(--primary-soft); color: var(--secondary-color); }

    /* ---------- Options ---------- */
    .tq-options { display: grid; gap: 12px; }
    .tq-opt { position: relative; display: flex; align-items: center; gap: 14px; width: 100%; padding: 15px 17px; border: 2px solid var(--border-color); border-radius: 16px; background: var(--surface-color); color: var(--text-color); text-align: left; transition: border-color .2s, background .2s, transform .15s; }
    .tq-opt:hover { border-color: var(--primary-color); }
    .tq-opt:active { transform: scale(.99); }
    .tq-letter { flex: 0 0 auto; width: 38px; height: 38px; display: grid; place-items: center; border-radius: 12px; background: var(--primary-soft); color: var(--secondary-color); font-weight: 800; }
    .tq-opt-text { flex: 1; min-width: 0; overflow-wrap: anywhere; }
    .tq-opt-img { width: 56px; height: 56px; flex: 0 0 auto; object-fit: contain; border-radius: 10px; background: #fff; }
    .tq-check { margin-left: auto; font-size: 22px; color: var(--primary-color); opacity: 0; transform: scale(.6); transition: .2s; }
    .tq-opt.selected { border-color: var(--primary-color); background: color-mix(in srgb, var(--primary-color) 10%, white); }
    .tq-opt.selected .tq-letter { background: var(--primary-color); color: var(--on-primary); }
    .tq-opt.selected .tq-check { opacity: 1; transform: none; }

    .tq-options.picture { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .tq-options.picture .tq-opt { flex-direction: column; justify-content: center; gap: 10px; padding: 16px 12px; text-align: center; }
    .tq-options.picture .tq-opt-img { width: 100%; height: 140px; }
    .tq-options.picture .tq-opt-text { flex: 0 0 auto; }
    .tq-options.picture .tq-check { position: absolute; top: 10px; right: 10px; margin: 0; }

    /* ---------- Footer ---------- */
    .tq-foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 24px; padding-top: 18px; border-top: 1px solid var(--border-color); }
    .tq-save { flex: 1; text-align: center; font-size: 12px; color: var(--muted-color); }
    .tq-save.error { color: var(--danger-ink); font-weight: 700; }
    .tq-save.ok { color: var(--secondary-color); }

    /* ---------- Navigator ---------- */
    .tq-side h3 { margin: 0 0 4px; font-size: 16px; font-weight: 800; }
    .tq-side p { margin: 0 0 14px; font-size: 12px; color: var(--muted-color); }
    .tq-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 9px; margin-bottom: 18px; }
    .tq-grid button { position: relative; height: 42px; border: 1px solid var(--border-color); border-radius: 11px; background: var(--surface-color); color: var(--text-color); font-weight: 700; }
    .tq-grid button.answered { border-color: var(--primary-color); background: var(--primary-soft); color: var(--secondary-color); }
    .tq-grid button.current { border-color: var(--secondary-color); background: var(--secondary-color); color: var(--on-secondary); }
    .tq-grid button.flagged::after { content: ""; position: absolute; top: 4px; right: 4px; width: 8px; height: 8px; border-radius: 50%; background: var(--warning); }
    .tq-legend { display: flex; flex-wrap: wrap; gap: 6px 14px; margin-bottom: 16px; font-size: 12px; color: var(--muted-color); }
    .tq-legend span::before { content: ""; display: inline-block; width: 10px; height: 10px; margin-right: 6px; border: 1px solid var(--border-color); border-radius: 3px; }
    .tq-legend .l-answered::before { background: var(--primary-soft); border-color: var(--primary-color); }
    .tq-legend .l-current::before { background: var(--secondary-color); border-color: var(--secondary-color); }
    .tq-legend .l-flag::before { background: var(--warning); border-color: var(--warning); border-radius: 50%; }
    .tq-stat { display: flex; justify-content: space-between; padding: 10px 0; border-top: 1px solid var(--border-color); font-size: 13px; }
    .tq-stat span { color: var(--muted-color); }
    .tq-finish { width: 100%; margin-top: 12px; }

    /* ---------- Time's up (above Bootstrap modals, which use 1050+) ---------- */
    .tq-overlay { position: fixed; inset: 0; z-index: 2000; display: grid; place-items: center; padding: 20px; background: rgba(15, 23, 42, .6); backdrop-filter: blur(4px); }
    .tq-overlay-card { width: 100%; max-width: 380px; padding: 32px; border-radius: 22px; background: var(--surface-color); text-align: center; }
    .tq-overlay-card p { margin: 0; color: var(--muted-color); }

    /* ---------- Junior: one big thing at a time ---------- */
    body[data-style="junior"] { font-size: 17px; }
    body[data-style="junior"] .tq-layout { grid-template-columns: 1fr; max-width: 860px; margin: 0 auto; }
    body[data-style="junior"] .tq-side { position: static; padding: 18px 22px; }
    body[data-style="junior"] .tq-card { padding: 30px; border-radius: 28px; }
    body[data-style="junior"] .tq-flag, body[data-style="junior"] .tq-marks, body[data-style="junior"] .tq-legend,
    body[data-style="junior"] .tq-stat, body[data-style="junior"] .tq-side p { display: none; }
    body[data-style="junior"] .tq-text { font-size: 28px; }
    body[data-style="junior"] .tq-opt { min-height: 78px; padding: 18px 22px; border-radius: 22px; font-size: 21px; font-weight: 700; }
    body[data-style="junior"] .tq-letter { width: 50px; height: 50px; border-radius: 16px; font-size: 21px; }
    body[data-style="junior"] .tq-check { font-size: 30px; }
    body[data-style="junior"] .tq-options.picture .tq-opt-img { height: 170px; }
    body[data-style="junior"] .tq-options.picture .tq-opt-text { font-size: 20px; }
    body[data-style="junior"] .tq-listen { padding: 15px 26px; border-radius: 18px; font-size: 18px; }
    body[data-style="junior"] .tq-lang button { padding: 10px 18px; font-size: 17px; }
    body[data-style="junior"] .tq-timer { padding: 10px 16px; font-size: 17px; }
    body[data-style="junior"] .tq-grid { grid-template-columns: repeat(auto-fill, minmax(46px, 1fr)); }
    body[data-style="junior"] .tq-grid button { height: 46px; border-radius: 50%; }

    @media (max-width: 991.98px) { .tq-layout { grid-template-columns: 1fr; } .tq-side { position: static; } }
    @media (max-width: 767.98px) { .tq-head { top: 69px; } }
    @media (max-width: 575.98px) {
        .tq-card { padding: 18px; }
        .tq-text { font-size: 19px; }
        body[data-style="junior"] .tq-text { font-size: 24px; }
    }
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/listen.js') }}"></script>
<script>
(function () {
    const S = window.Student;
    const $ = (id) => document.getElementById(id);

    const ATTEMPT_ID = Number(window.location.pathname.split('/').filter(Boolean).pop());
    const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

    let quiz = {};                         // title, id, ...
    let questions = [];                    // each with options
    let answers = {};                      // questionId -> chosen optionId
    let flags = new Set();                 // questions marked for review (this device only)
    let index = 0;                         // the question on screen
    let endAt = null;                      // when the timer ends (ms), or null for no limit
    let timerHandle = null;
    let saveChain = Promise.resolve();     // answers are saved one after another, in order
    let submitting = false;

    const isJunior = () => document.body.dataset.style === 'junior';

    const listen = Listen.init({
        button: $('listenBtn'),
        toggle: $('langToggle'),
        urduBox: $('qTextUrdu'),
        getQuestion: function () { return questions[index]; },
        isJunior: isJunior,
        onError: S.toast
    });

    function isAnswered(question) {
        const value = question && answers[question.id];
        return value !== undefined && value !== null && value !== '';
    }

    const answeredCount = () => questions.filter(isAnswered).length;
    const firstUnanswered = () => questions.findIndex(function (q) { return !isAnswered(q); });

    function setSaveState(kind, text) {
        const box = $('saveState');
        box.textContent = text || '';
        box.className = 'tq-save' + (kind ? ' ' + kind : '');
    }

    function showError(message) {
        $('loadingState').hidden = true;
        $('quizContent').hidden = true;
        $('errorState').hidden = false;
        $('errorMessage').textContent = message;
    }


    /* ---------------------------------------------------------------
       Loading the attempt
    --------------------------------------------------------------- */

    async function loadQuiz() {
        $('loadingState').hidden = false;
        $('errorState').hidden = true;
        $('quizContent').hidden = true;

        if (!ATTEMPT_ID) { showError('This quiz link is not valid.'); return; }

        let payload;

        try {
            payload = (await S.api('GET', '/api/student/attempts/' + ATTEMPT_ID)) || {};
        } catch (error) {
            showError(error.message);
            return;
        }

        const attempt = payload.attempt || {};
        quiz = payload.quiz || {};
        questions = quiz.questions || [];

        if (attempt.status === 'completed') {                   // a finished attempt goes straight to its result
            window.location.href = '/student/result-quiz/' + quiz.id;
            return;
        }

        if (!questions.length) { showError('This quiz has no questions yet. Please tell your teacher.'); return; }

        answers = payload.answers && !Array.isArray(payload.answers) ? payload.answers : {};

        try { flags = new Set(JSON.parse(localStorage.getItem('flags_' + ATTEMPT_ID) || '[]')); } catch (e) { flags = new Set(); }

        // Wait for the shared boot first, so it can never overwrite the style chosen for this quiz
        await S.boot().catch(function () {});
        S.applyStyle(S.levelOfQuiz(quiz) || localStorage.getItem('student_level') || 'secondary');

        $('navTitle').textContent = isJunior() ? 'My questions' : 'Question navigator';
        $('quizTitle').textContent = quiz.title || 'Quiz';
        $('quizSubtitle').textContent = [quiz.subject_name, quiz.class_name].filter(Boolean).join(' · ') || 'Quiz in progress';
        $('totalQuestions').textContent = questions.length;

        const firstOpen = firstUnanswered();                    // a student who comes back continues where they stopped
        index = firstOpen === -1 ? 0 : firstOpen;

        $('loadingState').hidden = true;
        $('quizContent').hidden = false;

        const secondsLeft = remainingSeconds(attempt);
        $('timerBox').hidden = secondsLeft === null;
        if (secondsLeft !== null) startTimer(secondsLeft);

        render();
    }


    /* ---------------------------------------------------------------
       Drawing the page
    --------------------------------------------------------------- */

    function render() {
        const question = questions[index];
        const marks = Number(question.marks_per_question) || 0;

        $('counter').textContent = 'Question ' + (index + 1) + ' of ' + questions.length;
        $('marks').textContent = S.plural(marks, 'mark');
        $('qText').textContent = question.question_text || '';

        const image = S.safeUrl(question.image_url);
        $('imageWrap').hidden = !image;
        if (image) $('qImage').src = image;

        listen.stop();
        $('qTextUrdu').hidden = true;

        renderOptions(question);
        renderGrid();
        renderProgress();
        renderFlag();

        const isLast = index === questions.length - 1;
        const canSubmit = Perm.can('submit_quizzes');

        $('prevBtn').disabled = index === 0;
        $('submitBtn').hidden = !canSubmit;
        $('nextBtn').hidden = isLast && !canSubmit;
        $('nextBtn').innerHTML = isLast ? 'Finish <i class="bi bi-flag"></i>' : 'Next <i class="bi bi-arrow-right"></i>';

        setSaveState('', '');

        const card = $('questionCard');                          // replay the small fade-in for each question
        card.style.animation = 'none';
        void card.offsetHeight;
        card.style.animation = '';
    }

    function renderOptions(question) {
        const options = question.options || [];
        const selected = answers[question.id];
        const hasPictures = options.some(function (o) { return S.safeUrl(o.image_url); });

        $('options').className = 'tq-options' + (hasPictures ? ' picture' : '');

        $('options').innerHTML = options.map(function (option, i) {
            const chosen = String(selected) === String(option.id);
            const picture = S.safeUrl(option.image_url);

            return '<button type="button" class="tq-opt' + (chosen ? ' selected' : '') + '" role="radio" aria-checked="' + chosen + '" data-option="' + Number(option.id) + '">' +
                '<span class="tq-letter">' + (LETTERS[i] || (i + 1)) + '</span>' +
                (picture ? '<img class="tq-opt-img" src="' + S.esc(picture) + '" alt="">' : '') +
                '<span class="tq-opt-text">' + S.esc(option.option_text) + '</span>' +
                '<i class="bi bi-check-circle-fill tq-check"></i></button>';
        }).join('');
    }

    function renderGrid() {
        $('grid').innerHTML = questions.map(function (question, i) {
            const css = [isAnswered(question) ? 'answered' : '', flags.has(question.id) ? 'flagged' : '', i === index ? 'current' : ''].filter(Boolean).join(' ');
            return '<button type="button" class="' + css + '" data-index="' + i + '" aria-label="Question ' + (i + 1) + '">' + (i + 1) + '</button>';
        }).join('');
    }

    function renderProgress() {
        const done = answeredCount();

        $('answeredCount').textContent = done;
        $('progressText').textContent = done + ' of ' + questions.length + ' answered';
        $('progressBar').style.width = (done / questions.length * 100) + '%';
    }

    function renderFlag() {
        const on = flags.has(questions[index].id);

        $('flagBtn').className = 'tq-flag' + (on ? ' on' : '');
        $('flagBtn').innerHTML = '<i class="bi ' + (on ? 'bi-flag-fill' : 'bi-flag') + '"></i> <span>' + (on ? 'Marked for review' : 'Mark for review') + '</span>';
    }


    /* ---------------------------------------------------------------
       Choosing an answer (saved straight away, in order)
    --------------------------------------------------------------- */

    function chooseOption(questionId, optionId) {
        const previous = answers[questionId];
        if (String(previous) === String(optionId)) return;

        answers[questionId] = optionId;

        renderOptions(questions[index]);
        renderGrid();
        renderProgress();
        setSaveState('', 'Saving...');

        saveChain = saveChain.then(async function () {
            try {
                await S.api('POST', '/api/student/quizzesAttempt', { attempt_id: ATTEMPT_ID, question_id: questionId, selected_option_id: optionId });
                setSaveState('ok', 'Answer saved');
            } catch (error) {
                // Put the old answer back so the screen never shows something that was not saved
                if (previous === undefined) delete answers[questionId]; else answers[questionId] = previous;

                if (questions[index] && questions[index].id === questionId) renderOptions(questions[index]);
                renderGrid();
                renderProgress();
                setSaveState('error', 'Not saved. Please tap your answer again.');
                S.toast(error.message);
            }
        });
    }

    async function goTo(newIndex) {
        if (newIndex < 0 || newIndex >= questions.length) return;

        if (newIndex > index) {
            await saveChain;

            const open = firstUnanswered();

            if (open !== -1 && newIndex > open) {
                S.toast('Please answer Question ' + (open + 1) + ' before proceeding.');
                return;
            }

            if (!isAnswered(questions[index])) {
                S.toast('Please select an answer before proceeding.');
                return;
            }
        }

        index = newIndex;
        render();
        $('questionCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    $('options').addEventListener('click', function (event) {
        const button = event.target.closest('.tq-opt');
        if (button) chooseOption(questions[index].id, Number(button.dataset.option));
    });

    $('grid').addEventListener('click', function (event) {
        const button = event.target.closest('button');
        if (button) goTo(Number(button.dataset.index));
    });

    $('prevBtn').addEventListener('click', function () { if (index > 0) goTo(index - 1); });

    $('nextBtn').addEventListener('click', async function () {
        await saveChain;

        if (!isAnswered(questions[index])) { S.toast('Please select an answer before proceeding.'); return; }

        if (index < questions.length - 1) goTo(index + 1);
        else openSubmit();
    });

    $('flagBtn').addEventListener('click', function () {
        const id = questions[index].id;

        if (flags.has(id)) flags.delete(id); else flags.add(id);

        try { localStorage.setItem('flags_' + ATTEMPT_ID, JSON.stringify(Array.from(flags))); } catch (e) { /* ignore */ }
        renderFlag();
        renderGrid();
    });


    /* ---------------------------------------------------------------
       Timer
    --------------------------------------------------------------- */

    function formatTime(seconds) {
        const h = Math.floor(seconds / 3600), m = Math.floor((seconds % 3600) / 60), s = seconds % 60;
        const pad = function (n) { return String(n).padStart(2, '0'); };
        return h > 0 ? h + ':' + pad(m) + ':' + pad(s) : pad(m) + ':' + pad(s);
    }

    function tick() {
        const left = Math.max(0, Math.ceil((endAt - Date.now()) / 1000));

        $('timer').textContent = formatTime(left);
        $('timerBox').classList.toggle('warn', left <= (isJunior() ? 120 : 300));

        if (left <= 0) {
            clearInterval(timerHandle);
            submitQuiz(true);
        }
    }

    // Seconds left. The API's remaining_seconds is best. Without it, started_at is used,
    // but only when it carries a timezone (like "...Z"), because a plain "2026-10-15 07:22:38" would be read in the wrong zone.
    function remainingSeconds(attempt) {
        if (attempt.remaining_seconds !== null && attempt.remaining_seconds !== undefined) return Number(attempt.remaining_seconds);

        const minutes = Number(quiz.time_limit_minutes);
        const started = String(attempt.started_at || '');

        if (minutes > 0 && /T.*(Z|[+-]\d\d:?\d\d)$/.test(started)) {
            return Math.max(0, Math.round((Date.parse(started) + minutes * 60000 - Date.now()) / 1000));
        }

        return null;
    }

    function startTimer(seconds) {
        endAt = Date.now() + seconds * 1000;
        clearInterval(timerHandle);
        tick();
        timerHandle = setInterval(tick, 500);
    }


    /* ---------------------------------------------------------------
       Finishing
    --------------------------------------------------------------- */

    async function openSubmit() {
        if (submitting) return;

        if (!Perm.can('submit_quizzes')) { S.toast('You do not have permission to finish quizzes.'); return; }

        const unanswered = questions.length - answeredCount();

        if (unanswered > 0) {
            S.toast('You still have ' + S.plural(unanswered, 'unanswered question') + '. Please answer all questions before finishing.');

            const open = firstUnanswered();
            if (open !== -1) goTo(open);
            return;
        }

        let text = 'You answered every question.';
        if (flags.size > 0 && !isJunior()) text += ' ' + flags.size + ' marked for review.';

        const ok = await QuizDialog.confirm({
            type: 'info', title: 'Finish your quiz?', message: text + ' You cannot change your answers after finishing.',
            confirmText: 'Yes, finish', cancelText: 'Keep going'
        });

        if (ok) submitQuiz(false);
    }

    async function submitQuiz(auto) {
        if (submitting) return;

        submitting = true;
        clearInterval(timerHandle);
        listen.stop();
        $('submitBtn').disabled = true;

        if (auto) {
            const dialog = document.getElementById('quizDialog');      // close any open dialog, so "Time's up" is the only thing on screen
            const modal = dialog && bootstrap.Modal.getInstance(dialog);
            if (modal) modal.hide();

            $('timeUp').hidden = false;
            $('timeUpSpinner').hidden = false;
            $('timeUpTitle').textContent = "Time's up!";
            $('timeUpText').textContent = 'Sending your answers...';
            $('timeUpRetry').hidden = true;
        }

        await saveChain;                                            // let any answer that is still saving finish first

        try {
            await S.api('POST', '/api/student/submit-quiz', { attempt_id: ATTEMPT_ID });
            window.location.href = '/student/result-quiz/' + quiz.id;
        } catch (error) {
            if (error.status === 405) {                             // already submitted, so just show the result
                window.location.href = '/student/result-quiz/' + quiz.id;
                return;
            }

            submitting = false;
            $('submitBtn').disabled = false;

            if (auto) {
                $('timeUpSpinner').hidden = true;
                $('timeUpTitle').textContent = "We couldn't send your answers";
                $('timeUpText').textContent = error.message;
                $('timeUpRetry').hidden = false;
            } else {
                S.toast(error.message);
            }
        }
    }

    $('timeUpRetry').addEventListener('click', function () { submitQuiz(true); });
    $('submitBtn').addEventListener('click', openSubmit);
    $('retryBtn').addEventListener('click', loadQuiz);

    $('exitBtn').addEventListener('click', async function () {
        const leave = await QuizDialog.confirm({
            type: 'warning', title: 'Leave the quiz?', message: 'Your answers are saved, but the timer keeps running while you are away.',
            confirmText: 'Leave', cancelText: 'Stay here'
        });

        if (leave) window.location.href = '/student/quizzes';
    });

    Perm.gate('take_quizzes', loadQuiz, function () {
        $('retryBtn').hidden = true;
        showError('You do not have permission to take quizzes.');
    });
})();
</script>
@endpush