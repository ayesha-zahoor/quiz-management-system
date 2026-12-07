@extends('layouts.student')

@section('title', 'Take Practice Quiz')

@section('content')
<div class="student-content tq-page">

    <div class="tq-header">
        <div>
            <span class="tq-tag"><i class="bi bi-stars"></i> AI Practice</span>
            <h3 id="quizTitle">Practice Quiz</h3>
            <p>Select the best answer for each question. Your answers are saved automatically.</p>
        </div>
        <button type="button" class="btn btn-outline-secondary" id="exitQuiz">
            <i class="bi bi-box-arrow-left me-1"></i>Exit
        </button>
    </div>

    {{-- Loading skeleton --}}
    <div id="loading">
        <div class="tq-skeleton" style="height:56px"></div>
        <div class="tq-skeleton" style="height:340px;margin-top:16px"></div>
    </div>

    <div id="quizArea" class="d-none">
        {{-- Sticky progress --}}
        <div class="tq-sticky">
            <div class="tq-sticky-row">
                <strong id="answeredText">0 of 0 answered</strong>
                <span id="saveStatus" class="tq-save"></span>
            </div>
            <div class="tq-bar"><div id="progressBar"></div></div>
        </div>

        <div class="tq-layout">
            {{-- Question --}}
            <section>
                <div class="tq-card" id="questionCard"></div>

                <div class="tq-controls">
                    <button type="button" class="btn btn-outline-secondary" id="prevBtn">
                        <i class="bi bi-arrow-left me-1"></i>Previous
                    </button>
                    <button type="button" class="btn btn-link tq-flag" id="flagBtn">
                        <i class="bi bi-flag me-1"></i><span>Mark for review</span>
                    </button>
                    <button type="button" class="btn btn-institute" id="nextBtn">
                        Next<i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </div>
            </section>

            {{-- Navigator --}}
            <aside class="tq-side">
                <h6>Question navigator</h6>
                <div class="tq-grid" id="navGrid"></div>

                <div class="tq-legend">
                    <span><i class="lg answered"></i>Answered</span>
                    <span><i class="lg flagged"></i>Marked</span>
                    <span><i class="lg"></i>Unanswered</span>
                </div>

                <button class="btn btn-institute w-100 mt-3" id="submitQuiz" type="button">
                    <i class="bi bi-check2-circle me-1"></i>Submit Practice Quiz
                </button>
            </aside>
        </div>
    </div>

    <div id="errorBox" class="tq-error d-none">
        <i class="bi bi-exclamation-circle-fill"></i>
        <div>
            <strong>Something went wrong</strong>
            <p class="mb-3" id="errorText"></p>
            <a href="/student/ai-practice" class="btn btn-institute btn-sm">Back to AI Practice</a>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .tq-page { --tq-border: var(--border-color, #e5e7eb); --tq-surface: var(--surface-color, #fff); --tq-muted: var(--muted-color, #6b7280); max-width: 1200px; }

    /* Header */
    .tq-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 22px; }
    .tq-header h3 { font-weight: 800; margin: 10px 0 4px; }
    .tq-header p { color: var(--tq-muted); margin: 0; }
    .tq-tag { display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; background: var(--primary-soft); color: var(--text-color); }

    /* Sticky progress (sits below the 79px / 69px topbar) */
    .tq-sticky {
        position: sticky; top: 79px; z-index: 1010; margin: 0 -8px 20px; padding: 12px 8px 14px;
        background: var(--background-color); border-bottom: 1px solid transparent;
    }
    .tq-sticky-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; font-size: 13px; }
    .tq-save { color: var(--tq-muted); font-size: 12px; }
    .tq-save.ok { color: #15803d; }
    .tq-bar { height: 10px; border-radius: 999px; background: color-mix(in srgb, var(--tq-border) 80%, transparent); overflow: hidden; }
    #progressBar { height: 100%; width: 0; border-radius: 999px; background: var(--primary-color); transition: width .35s ease; }

    /* Layout */
    .tq-layout { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 22px; align-items: start; }

    /* Question card */
    .tq-card { background: var(--tq-surface); border: 1px solid var(--tq-border); border-radius: 22px; padding: 28px; box-shadow: 0 10px 30px rgba(15,23,42,.05); scroll-margin-top: 170px; }
    .tq-qhead { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
    .tq-qnum { font-weight: 800; color: var(--primary-color); font-size: 13px; text-transform: uppercase; letter-spacing: .08em; }
    .tq-marks { padding: 4px 12px; border-radius: 999px; background: var(--primary-soft); font-size: 12px; font-weight: 700; }
    .tq-question { font-size: 20px; font-weight: 700; line-height: 1.5; margin-bottom: 24px; }

    /* Options */
    .tq-options { display: grid; gap: 12px; }
    .tq-opt {
        position: relative; display: flex; align-items: center; gap: 14px; padding: 14px 16px; cursor: pointer;
        border: 2px solid var(--tq-border); border-radius: 16px; background: var(--tq-surface);
        transition: border-color .15s, background .15s, transform .15s;
    }
    .tq-opt:hover { border-color: color-mix(in srgb, var(--primary-color) 55%, var(--tq-border)); transform: translateX(2px); }
    .tq-opt input { position: absolute; opacity: 0; pointer-events: none; }
    .tq-letter {
        width: 36px; height: 36px; flex: 0 0 auto; display: grid; place-items: center; border-radius: 11px;
        font-weight: 800; background: color-mix(in srgb, var(--tq-border) 70%, transparent); transition: background .15s, color .15s;
    }
    .tq-text { flex: 1; line-height: 1.5; }
    .tq-check { opacity: 0; color: var(--primary-color); font-size: 20px; transition: opacity .15s; }
    .tq-opt.selected { border-color: var(--primary-color); background: var(--primary-soft); }
    .tq-opt.selected .tq-letter { background: var(--primary-color); color: var(--on-primary, #fff); }
    .tq-opt.selected .tq-check { opacity: 1; }
    .tq-opt:has(input:focus-visible) { outline: 3px solid color-mix(in srgb, var(--primary-color) 40%, transparent); outline-offset: 2px; }

    /* Controls */
    .tq-controls { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-top: 18px; }
    .tq-controls .btn { border-radius: 12px; padding: 10px 20px; font-weight: 700; }
    .tq-flag { color: var(--tq-muted); text-decoration: none; font-weight: 700; }
    .tq-flag.on { color: #b45309; }
    #prevBtn:disabled { opacity: .45; }

    /* Navigator */
    .tq-side { position: sticky; top: 175px; background: var(--tq-surface); border: 1px solid var(--tq-border); border-radius: 22px; padding: 20px; }
    .tq-side h6 { font-weight: 800; margin-bottom: 14px; }
    .tq-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; max-height: 260px; overflow-y: auto; padding: 3px; }
    .tq-n {
        aspect-ratio: 1; border-radius: 12px; border: 2px solid var(--tq-border); background: var(--tq-surface);
        font-weight: 700; position: relative; transition: transform .15s, border-color .15s;
    }
    .tq-n:hover { transform: translateY(-2px); }
    .tq-n.answered { background: var(--primary-color); border-color: var(--primary-color); color: var(--on-primary, #fff); }
    .tq-n.current { box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary-color) 35%, transparent); border-color: var(--primary-color); }
    .tq-n.flagged::after { content: ""; position: absolute; top: -4px; right: -4px; width: 12px; height: 12px; border-radius: 50%; background: #f59e0b; border: 2px solid var(--tq-surface); }
    .tq-legend { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 14px; font-size: 12px; color: var(--tq-muted); }
    .tq-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .lg { width: 12px; height: 12px; border-radius: 4px; border: 2px solid var(--tq-border); display: inline-block; }
    .lg.answered { background: var(--primary-color); border-color: var(--primary-color); }
    .lg.flagged { background: #f59e0b; border-color: #f59e0b; border-radius: 50%; }
    #submitQuiz { padding: 12px; border-radius: 14px; }

    /* Skeleton + error */
    .tq-skeleton { border-radius: 20px; background: linear-gradient(90deg, #eef0f3 25%, #f7f8fa 50%, #eef0f3 75%); background-size: 200% 100%; animation: tqShine 1.3s infinite; }
    @keyframes tqShine { to { background-position: -200% 0; } }
    .tq-error { display: flex; gap: 14px; padding: 22px; border-radius: 18px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    .tq-error i { font-size: 24px; }
    .tq-error p { color: #7f1d1d; margin-top: 4px; }

    @media (max-width: 991px) {
        .tq-layout { grid-template-columns: 1fr; }
        .tq-side { position: static; }
        .tq-grid { grid-template-columns: repeat(8, 1fr); max-height: none; }
    }
    @media (max-width: 767px) {
        .tq-sticky { top: 69px; }
        .tq-card { padding: 20px; }
        .tq-question { font-size: 17px; }
        .tq-header { flex-direction: column; }
        .tq-grid { grid-template-columns: repeat(5, 1fr); }
        .tq-controls .btn { padding: 10px 14px; }
        .tq-flag span { display: none; }
    }
</style>
@endpush

@push('scripts')
<script>
$(function () {
    const attemptId = @json($attemptId);
    const API = '/api/student/ai-practice';
    const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F'];

    let questions = [];
    let selected = {};
    let flagged = {};
    let current = 0;
    let saving = 0;

    function authHeaders() {
        const token = localStorage.getItem('api_token') || localStorage.getItem('token') ||
                      localStorage.getItem('auth_token') || localStorage.getItem('access_token');
        return { Authorization: 'Bearer ' + token, Accept: 'application/json' };
    }
    function esc(v) { return $('<div>').text(v ?? '').html(); }
    function answeredCount() { return Object.values(selected).filter(Boolean).length; }

    /* ---------- Rendering ---------- */
    function renderQuestion() {
        const q = questions[current];
        if (!q) return;

        const options = q.options.map(function (o, i) {
            const isSel = Number(selected[q.id]) === Number(o.id);
            return `
                <label class="tq-opt ${isSel ? 'selected' : ''}">
                    <input type="radio" name="question_${q.id}" value="${o.id}" data-question="${q.id}" ${isSel ? 'checked' : ''}>
                    <span class="tq-letter">${LETTERS[i] || i + 1}</span>
                    <span class="tq-text">${esc(o.option_text)}</span>
                    <i class="bi bi-check-circle-fill tq-check"></i>
                </label>`;
        }).join('');

        $('#questionCard').html(`
            <div class="tq-qhead">
                <span class="tq-qnum">Question ${current + 1} of ${questions.length}</span>
                <span class="tq-marks">${q.marks} ${Number(q.marks) === 1 ? 'mark' : 'marks'}</span>
            </div>
            <div class="tq-question">${esc(q.question_text)}</div>
            <div class="tq-options">${options}</div>`);

        $('#prevBtn').prop('disabled', current === 0);
        const last = current === questions.length - 1;
        $('#nextBtn').html(last
            ? 'Finish<i class="bi bi-check2 ms-1"></i>'
            : 'Next<i class="bi bi-arrow-right ms-1"></i>');

        const isFlagged = !!flagged[q.id];
        $('#flagBtn').toggleClass('on', isFlagged)
            .find('i').attr('class', 'bi me-1 ' + (isFlagged ? 'bi-flag-fill' : 'bi-flag'))
            .end().find('span').text(isFlagged ? 'Marked for review' : 'Mark for review');
    }

    function renderNav() {
        $('#navGrid').html(questions.map(function (q, i) {
            const cls = [
                selected[q.id] ? 'answered' : '',
                i === current ? 'current' : '',
                flagged[q.id] ? 'flagged' : ''
            ].join(' ');
            return `<button type="button" class="tq-n ${cls}" data-index="${i}" aria-label="Go to question ${i + 1}">${i + 1}</button>`;
        }).join(''));
    }

    function updateProgress() {
        const answered = answeredCount();
        const percent = questions.length ? (answered / questions.length) * 100 : 0;
        $('#progressBar').css('width', percent + '%');
        $('#answeredText').text(answered + ' of ' + questions.length + ' answered');
    }

    function refresh() { renderQuestion(); renderNav(); updateProgress(); }

    function goTo(index, scroll) {
        if (index < 0 || index >= questions.length) return;
        current = index;
        refresh();
        if (scroll !== false) document.getElementById('questionCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    /* ---------- Load attempt ---------- */
    function showError(msg) {
        $('#loading').addClass('d-none');
        $('#errorText').text(msg);
        $('#errorBox').removeClass('d-none');
    }

    function loadAttempt() {
        $.ajax({ url: API + '/attempts/' + attemptId, method: 'GET', headers: authHeaders() })
        .done(function (response) {
            const data = response.data;
            questions = data.questions || [];
            $('#quizTitle').text(data.quiz_title || 'Practice Quiz');

            if (!questions.length) { showError('This quiz has no questions.'); return; }

            questions.forEach(function (q) { selected[q.id] = q.selected_option_id || null; });

            // Resume at the first unanswered question
            const firstOpen = questions.findIndex(q => !selected[q.id]);
            current = firstOpen === -1 ? 0 : firstOpen;

            $('#loading').addClass('d-none');
            $('#quizArea').removeClass('d-none');
            refresh();
        })
        .fail(function (xhr) {
            const msg = xhr.responseJSON?.message || 'Unable to load this attempt.';
            $('#loading').addClass('d-none');

            if (/already been submitted/i.test(msg)) {
                QuizDialog.alert({
                    type: 'info',
                    title: 'Attempt already submitted',
                    message: 'You have already completed this attempt. You can review your result now.',
                    confirmText: 'View Result'
                }).then(() => window.location.href = '/student/ai-practice/result/' + attemptId);
                return;
            }
            showError(msg);
        });
    }

    /* ---------- Answer saving ---------- */
    $(document).on('change', '.tq-opt input', function () {
        const questionId = $(this).data('question');
        const optionId = $(this).val();
        const previous = selected[questionId];

        selected[questionId] = optionId;
        saving++;
        refresh();
        $('#saveStatus').removeClass('ok').text('Saving...');

        $.ajax({
            url: API + '/answers', method: 'POST', headers: authHeaders(),
            data: { attempt_id: attemptId, question_id: questionId, option_id: optionId }
        }).done(function () {
            $('#saveStatus').addClass('ok').html('<i class="bi bi-check2-circle"></i> Saved');
        }).fail(function (xhr) {
            selected[questionId] = previous;   // roll back so the screen matches the server
            refresh();
            $('#saveStatus').removeClass('ok').text('Not saved');
            QuizDialog.alert({
                type: 'error', title: 'Answer not saved',
                message: xhr.responseJSON?.message || 'Could not save your answer. Please try again.'
            });
        }).always(function () {
            saving--;
        });
    });

    /* ---------- Navigation ---------- */
    $('#prevBtn').on('click', function () { goTo(current - 1); });
    $('#nextBtn').on('click', function () {
        if (current === questions.length - 1) { $('#submitQuiz').trigger('click'); }
        else { goTo(current + 1); }
    });
    $(document).on('click', '.tq-n', function () { goTo(Number($(this).data('index'))); });

    $('#flagBtn').on('click', function () {
        const q = questions[current];
        flagged[q.id] = !flagged[q.id];
        refresh();
    });

    // Keyboard: ← → to move, 1-6 to choose an option
    $(document).on('keydown', function (e) {
        if ($('.modal.show').length || $(e.target).is('input[type="text"], textarea')) return;
        if (!$('#quizArea').is(':visible')) return;

        if (e.key === 'ArrowRight') { goTo(current + 1); }
        else if (e.key === 'ArrowLeft') { goTo(current - 1); }
        else if (/^[1-6]$/.test(e.key)) {
            const $inputs = $('.tq-opt input');
            const target = $inputs.get(Number(e.key) - 1);
            if (target) $(target).prop('checked', true).trigger('change');
        }
    });

    /* ---------- Exit ---------- */
    $('#exitQuiz').on('click', async function () {
        const ok = await QuizDialog.confirm({
            type: 'info', title: 'Leave this quiz?',
            message: 'Your answers are saved automatically. You can continue later from AI Practice.',
            confirmText: 'Leave Quiz', cancelText: 'Stay Here'
        });
        if (ok) window.location.href = '/student/ai-practice';
    });

    /* ---------- Submit ---------- */
    $('#submitQuiz').on('click', async function () {
        if (saving > 0) {
            await QuizDialog.alert({
                type: 'info', title: 'Saving your answers',
                message: 'Please wait a moment while your answers are being saved.'
            });
            return;
        }

        const missing = questions
            .map((q, i) => selected[q.id] ? null : i + 1)
            .filter(Boolean);

        let message = 'Once submitted, you cannot change your answers.';
        if (missing.length) {
            const list = missing.length > 8 ? missing.slice(0, 8).join(', ') + '...' : missing.join(', ');
            message = 'You have ' + missing.length + ' unanswered question(s): ' + list + '.\n' + message;
        }

        const ok = await QuizDialog.confirm({
            type: 'warning', title: 'Submit practice quiz?', message: message,
            confirmText: 'Submit Quiz', cancelText: 'Keep Working'
        });
        if (!ok) return;

        const $btn = $('#submitQuiz').prop('disabled', true).text('Submitting...');

        $.ajax({ url: API + '/attempts/' + attemptId + '/submit', method: 'POST', headers: authHeaders() })
        .done(function () { window.location.href = '/student/ai-practice/practice-result/' + attemptId; })
        .fail(function (xhr) {
            QuizDialog.alert({
                type: 'error', title: 'Submission failed',
                message: xhr.responseJSON?.message || 'Could not submit your practice quiz.'
            });
            $btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i>Submit Practice Quiz');
        });
    });

    loadAttempt();
});
</script>
@endpush