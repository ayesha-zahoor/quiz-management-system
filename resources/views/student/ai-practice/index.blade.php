@extends('layouts.student')

@section('title', 'AI Practice')

@section('content')
<div class="student-content ap-page">

    {{-- Hero --}}
    <section class="ap-hero">
        <div class="ap-hero-copy">
            <span class="ap-pill"><i class="bi bi-stars"></i> AI-powered learning</span>
            <h2>Turn any topic into a practice quiz</h2>
            <p>Type a topic, paste your notes or upload a document. We'll prepare questions with explanations so you can learn from every answer.</p>
            <a href="/student/ai-practice/history" class="ap-hero-link">
                <i class="bi bi-clock-history"></i> View my practice history
            </a>
        </div>
        <div class="ap-hero-stats">
            <div class="ap-stat"><strong id="statQuizzes">0</strong><span>Quizzes</span></div>
            <div class="ap-stat"><strong id="statCompleted">0</strong><span>Completed</span></div>
            <div class="ap-stat"><strong id="statProgress">0</strong><span>In progress</span></div>
            <div class="ap-stat"><strong id="statAttempts">0</strong><span>Total attempts</span><small>incl. retakes</small></div>
        </div>
    </section>

    {{-- Generator --}}
    <form id="generateForm" class="ap-card" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="source_type" id="sourceType" value="topic">
        <input type="hidden" name="question_count" id="questionCount" value="5">
        <input type="hidden" name="difficulty" id="difficulty" value="easy">
        <input type="hidden" name="language" id="language" value="English">

        {{-- Step 1 --}}
        <div class="ap-step">
            <div class="ap-step-head">
                <span class="ap-step-num">1</span>
                <div>
                    <h5>Choose your material</h5>
                    <small>What should the quiz be based on?</small>
                </div>
            </div>

            <div class="ap-source-grid" role="tablist">
                <button type="button" class="ap-source active" data-source="topic">
                    <i class="bi bi-lightbulb"></i>
                    <strong>Enter a topic</strong>
                    <small>Quick &amp; simple</small>
                </button>
                <button type="button" class="ap-source" data-source="text">
                    <i class="bi bi-card-text"></i>
                    <strong>Paste notes</strong>
                    <small>Your own material</small>
                </button>
                <button type="button" class="ap-source" data-source="file">
                    <i class="bi bi-file-earmark-arrow-up"></i>
                    <strong>Upload file</strong>
                    <small>PDF, DOCX, PPTX, TXT</small>
                </button>
            </div>

            <div class="ap-field" id="topicField">
                <label class="ap-label" for="topicInput">Topic</label>
                <div class="ap-input-icon">
                    <i class="bi bi-search"></i>
                    <input type="text" id="topicInput" class="form-control" name="topic" maxlength="255"
                           placeholder="e.g. Photosynthesis, Computer Networks, World War II">
                </div>
            </div>

            <div class="ap-field d-none" id="textField">
                <label class="ap-label" for="sourceTextInput">Study material</label>
                <textarea id="sourceTextInput" class="form-control" name="source_text" rows="7"
                          placeholder="Paste your notes or study material here..."></textarea>
                <div class="ap-counter"><span id="charCount">0</span> / 30,000 characters · minimum 20</div>
            </div>

            <div class="ap-field d-none" id="fileField">
                <label class="ap-label">Document</label>
                <label class="ap-drop" id="dropZone" for="fileInput">
                    <i class="bi bi-cloud-arrow-up"></i>
                    <strong id="dropTitle">Click to upload or drag &amp; drop</strong>
                    <small id="dropHint">PDF, DOCX, PPTX or TXT · up to 10 MB</small>
                    <input type="file" id="fileInput" name="file" accept=".pdf,.docx,.pptx,.txt" hidden>
                </label>
            </div>
        </div>

        {{-- Step 2 --}}
        <div class="ap-step">
            <div class="ap-step-head">
                <span class="ap-step-num">2</span>
                <div>
                    <h5>Customize your quiz</h5>
                    <small>Pick the length, level and language.</small>
                </div>
            </div>

            <div class="ap-options">
                <div>
                    <div class="ap-label">Number of questions</div>
                    <div class="ap-seg" data-target="questionCount">
                        <button type="button" class="active" data-value="5">5</button>
                        <button type="button" data-value="10">10</button>
                        <button type="button" data-value="15">15</button>
                    </div>
                </div>
                <div>
                    <div class="ap-label">Difficulty</div>
                    <div class="ap-seg" data-target="difficulty">
                        <button type="button" class="active" data-value="easy"><i class="dot easy"></i>Easy</button>
                        <button type="button" data-value="medium"><i class="dot medium"></i>Medium</button>
                        <button type="button" data-value="hard"><i class="dot hard"></i>Hard</button>
                    </div>
                </div>
                <div>
                    <div class="ap-label">Language</div>
                    <div class="ap-seg" data-target="language">
                        <button type="button" class="active" data-value="English">English</button>
                        <button type="button" data-value="Urdu">اردو</button>
                    </div>
                </div>
            </div>
        </div>

        <div id="generateError" class="ap-error d-none" role="alert">
            <i class="bi bi-exclamation-circle-fill"></i><span></span>
        </div>

        <div class="ap-actions">
            <button type="submit" class="btn btn-institute ap-generate" id="generateButton">
                <i class="bi bi-stars me-2"></i>Generate Practice Quiz
            </button>
            <div id="generationProgress" class="ap-progress d-none">
                <div class="spinner-border spinner-border-sm" role="status"></div>
                <span>AI is preparing your questions. This can take up to a minute...</span>
            </div>
        </div>
    </form>

    {{-- Quiz list --}}
    <div class="ap-list-head">
        <div>
            <h5>My Practice Quizzes</h5>
            <small>Continue a quiz, retake it or review your results.</small>
        </div>
        <button class="btn btn-outline-secondary btn-sm" id="refreshQuizzes" type="button">
            <i class="bi bi-arrow-clockwise me-1"></i>Refresh
        </button>
    </div>

    <div id="quizList" class="row g-3">
        <div class="col-12 text-secondary">Loading your practice quizzes...</div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .ap-page { --ap-border: var(--border-color, #e5e7eb); --ap-surface: var(--surface-color, #fff); --ap-muted: var(--muted-color, #6b7280); }

    /* Hero */
    .ap-hero {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 24px;
        padding: 32px 34px; border-radius: 24px; margin-bottom: 24px;
        color: var(--on-secondary, #fff);
        background: linear-gradient(135deg, var(--secondary-color) 0%, color-mix(in srgb, var(--primary-color) 70%, var(--secondary-color)) 100%);
        box-shadow: 0 18px 40px -18px color-mix(in srgb, var(--secondary-color) 70%, transparent);
        position: relative; overflow: hidden;
    }
    .ap-hero::after {
        content: ""; position: absolute; right: -60px; top: -60px; width: 240px; height: 240px; border-radius: 50%;
        background: rgba(255,255,255,.08); pointer-events: none;
    }
    .ap-hero-copy { max-width: 560px; position: relative; z-index: 1; }
    .ap-hero h2 { font-size: 28px; font-weight: 800; margin: 14px 0 8px; }
    .ap-hero p { margin: 0 0 16px; opacity: .85; line-height: 1.6; }
    .ap-pill {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 999px;
        background: rgba(255,255,255,.16); font-size: 12px; font-weight: 700;
    }
    .ap-hero-link { color: inherit; font-weight: 700; border-bottom: 1px dashed rgba(255,255,255,.6); padding-bottom: 2px; }
    .ap-hero-link:hover { color: inherit; opacity: .85; }
    .ap-hero-stats { display: flex; gap: 12px; position: relative; z-index: 1; }
    .ap-stat {
        min-width: 96px; padding: 16px 14px; text-align: center; border-radius: 16px;
        background: rgba(255,255,255,.14); backdrop-filter: blur(6px);
    }
    .ap-stat strong { display: block; font-size: 26px; font-weight: 800; line-height: 1.1; }
    .ap-stat span { font-size: 12px; opacity: .85; }
    .ap-stat small { display: block; font-size: 11px; opacity: .7; margin-top: 2px; }

    /* Card + steps */
    .ap-card {
        background: var(--ap-surface); border: 1px solid var(--ap-border); border-radius: 22px;
        padding: 30px; margin-bottom: 36px; box-shadow: 0 10px 30px rgba(15,23,42,.05);
    }
    .ap-step + .ap-step { margin-top: 30px; padding-top: 28px; border-top: 1px dashed var(--ap-border); }
    .ap-step-head { display: flex; align-items: center; gap: 14px; margin-bottom: 18px; }
    .ap-step-head h5 { margin: 0; font-weight: 800; }
    .ap-step-head small { color: var(--ap-muted); }
    .ap-step-num {
        width: 36px; height: 36px; border-radius: 12px; display: grid; place-items: center; flex: 0 0 auto;
        font-weight: 800; background: var(--primary-color); color: var(--on-primary, #fff);
    }
    .ap-label { font-weight: 700; font-size: 13px; margin-bottom: 8px; display: block; }
    .ap-field { margin-top: 20px; }

    /* Source cards */
    .ap-source-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
    .ap-source {
        text-align: left; padding: 16px; border-radius: 16px; background: var(--ap-surface);
        border: 2px solid var(--ap-border); display: grid; gap: 2px; color: inherit;
        transition: border-color .2s, background .2s, transform .2s;
    }
    .ap-source i { font-size: 22px; color: var(--primary-color); margin-bottom: 6px; }
    .ap-source small { color: var(--ap-muted); }
    .ap-source:hover { transform: translateY(-2px); border-color: color-mix(in srgb, var(--primary-color) 50%, var(--ap-border)); }
    .ap-source.active { border-color: var(--primary-color); background: var(--primary-soft); }

    /* Inputs */
    .ap-page .form-control { border-radius: 12px; padding: 12px 14px; border: 1px solid var(--ap-border); }
    .ap-page .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 4px color-mix(in srgb, var(--primary-color) 18%, transparent);
    }
    .ap-input-icon { position: relative; }
    .ap-input-icon i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--ap-muted); }
    .ap-input-icon .form-control { padding-left: 42px; }
    .ap-counter { margin-top: 6px; font-size: 12px; color: var(--ap-muted); text-align: right; }

    /* Drop zone */
    .ap-drop {
        display: grid; place-items: center; gap: 4px; text-align: center; padding: 34px 20px; cursor: pointer;
        border: 2px dashed var(--ap-border); border-radius: 16px; transition: border-color .2s, background .2s;
    }
    .ap-drop i { font-size: 34px; color: var(--primary-color); }
    .ap-drop small { color: var(--ap-muted); }
    .ap-drop:hover, .ap-drop.dragover { border-color: var(--primary-color); background: var(--primary-soft); }
    .ap-drop.has-file { border-style: solid; border-color: var(--primary-color); background: var(--primary-soft); }

    /* Segmented controls */
    .ap-options { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 22px; }
    .ap-seg { display: flex; padding: 4px; gap: 4px; border-radius: 14px; background: color-mix(in srgb, var(--ap-border) 55%, transparent); }
    .ap-seg button {
        flex: 1; border: 0; background: transparent; padding: 10px 8px; border-radius: 11px; font-weight: 700;
        color: var(--ap-muted); display: inline-flex; align-items: center; justify-content: center; gap: 7px;
        transition: background .2s, color .2s, box-shadow .2s;
    }
    .ap-seg button.active { background: var(--ap-surface); color: var(--text-color); box-shadow: 0 2px 8px rgba(15,23,42,.1); }
    .dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }
    .dot.easy { background: #22c55e; } .dot.medium { background: #f59e0b; } .dot.hard { background: #ef4444; }

    /* Error + actions */
    .ap-error {
        display: flex; gap: 10px; align-items: flex-start; margin-top: 24px; padding: 14px 16px;
        border-radius: 14px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; white-space: pre-line;
    }
    .ap-actions { margin-top: 28px; display: flex; align-items: center; flex-wrap: wrap; gap: 16px; }
    .ap-generate { padding: 14px 28px; font-size: 15px; border-radius: 14px; }
    .ap-generate:disabled { opacity: .7; transform: none; }
    .ap-progress { display: flex; align-items: center; gap: 10px; color: var(--ap-muted); }

    /* List */
    .ap-list-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; gap: 12px; }
    .ap-list-head h5 { margin: 0 0 2px; font-weight: 800; }
    .ap-list-head small { color: var(--ap-muted); }

    .ap-quiz {
        height: 100%; display: flex; flex-direction: column; padding: 20px; border-radius: 18px;
        background: var(--ap-surface); border: 1px solid var(--ap-border); position: relative; overflow: hidden;
        transition: transform .2s, box-shadow .2s;
    }
    .ap-quiz::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 4px; background: var(--primary-color); }
    .ap-quiz.processing::before { background: #f59e0b; }
    .ap-quiz.failed::before { background: #ef4444; }
    .ap-quiz:hover { transform: translateY(-3px); box-shadow: 0 16px 34px rgba(15,23,42,.09); }
    .ap-quiz h6 { font-weight: 800; margin: 12px 0 14px; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .ap-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 11px; border-radius: 999px; font-size: 12px; font-weight: 700; text-transform: capitalize; }
    .ap-chip.easy { background: #dcfce7; color: #166534; }
    .ap-chip.medium { background: #fef3c7; color: #92400e; }
    .ap-chip.hard { background: #fee2e2; color: #991b1b; }
    .ap-status { font-size: 12px; font-weight: 700; }
    .ap-status.done { color: #15803d; } .ap-status.running { color: #b45309; } .ap-status.new { color: var(--ap-muted); }
    .ap-meta { display: flex; flex-wrap: wrap; gap: 14px; color: var(--ap-muted); font-size: 13px; margin-bottom: 18px; }
    .ap-meta i { margin-right: 4px; }
    .ap-quiz-actions { margin-top: auto; display: flex; flex-wrap: wrap; gap: 8px; }
    .ap-empty { text-align: center; padding: 48px 20px; border-radius: 20px; border: 2px dashed var(--ap-border); }
    .ap-empty i { font-size: 40px; color: var(--primary-color); }

    @media (max-width: 767px) {
        .ap-hero { padding: 24px 20px; }
        .ap-hero h2 { font-size: 22px; }
        .ap-card { padding: 20px; }
        .ap-source-grid { grid-template-columns: 1fr; }
        .ap-source { grid-template-columns: auto 1fr; column-gap: 12px; align-items: center; }
        .ap-source i { grid-row: span 2; margin: 0; }
        .ap-generate { width: 100%; }
    }
</style>
@endpush

@push('scripts')
<script>
$(function () {
    const API = '/api/student/ai-practice';

    function token() {
        return localStorage.getItem('api_token') || localStorage.getItem('token') ||
               localStorage.getItem('auth_token') || localStorage.getItem('access_token');
    }
    function headers() { return { Authorization: 'Bearer ' + token(), Accept: 'application/json' }; }
    function esc(v) { return $('<div>').text(v ?? '').html(); }
    function plural(n, word) { return n + ' ' + word + (Number(n) === 1 ? '' : 's'); }

    /* ---------- Source type cards ---------- */
    function showSourceField(type) {
        $('#sourceType').val(type);
        $('.ap-source').removeClass('active').filter('[data-source="' + type + '"]').addClass('active');
        $('#topicField').toggleClass('d-none', type !== 'topic');
        $('#textField').toggleClass('d-none', type !== 'text');
        $('#fileField').toggleClass('d-none', type !== 'file');
    }
    $('.ap-source').on('click', function () { showSourceField($(this).data('source')); });

    /* ---------- Segmented controls ---------- */
    $('.ap-seg').on('click', 'button', function () {
        const $seg = $(this).closest('.ap-seg');
        $seg.find('button').removeClass('active');
        $(this).addClass('active');
        $('#' + $seg.data('target')).val($(this).data('value'));
    });

    /* ---------- Character counter ---------- */
    $('#sourceTextInput').on('input', function () {
        $('#charCount').text(this.value.length.toLocaleString());
    });

    /* ---------- File drop zone ---------- */
    const $drop = $('#dropZone');
    function showFile(file) {
        if (!file) {
            $drop.removeClass('has-file');
            $('#dropTitle').text('Click to upload or drag & drop');
            $('#dropHint').text('PDF, DOCX, PPTX or TXT · up to 10 MB');
            return;
        }
        $drop.addClass('has-file');
        $('#dropTitle').text(file.name);
        $('#dropHint').text((file.size / 1024 / 1024).toFixed(2) + ' MB · click to change');
    }
    $('#fileInput').on('change', function () { showFile(this.files[0]); });
    $drop.on('dragover dragenter', function (e) { e.preventDefault(); $drop.addClass('dragover'); })
         .on('dragleave drop', function () { $drop.removeClass('dragover'); })
         .on('drop', function (e) {
             e.preventDefault();
             const files = e.originalEvent.dataTransfer.files;
             if (files.length) { $('#fileInput')[0].files = files; showFile(files[0]); }
         });

    /* ---------- Quiz list ---------- */
    function loadQuizzes() {
        $('#quizList').html('<div class="col-12 text-secondary">Loading...</div>');

        $.ajax({ url: API, method: 'GET', headers: headers() })
        .done(function (response) {
            const quizzes = response.data || [];

            const ready = quizzes.filter(q => q.status === 'ready');
            const latestStatus = q => (q.attempts && q.attempts[0]) ? q.attempts[0].status : null;
            $('#statQuizzes').text(ready.length);
            $('#statCompleted').text(ready.filter(q => latestStatus(q) === 'completed').length);
            $('#statProgress').text(ready.filter(q => latestStatus(q) === 'in_progress').length);
            $('#statAttempts').text(ready.reduce((n, q) => n + (q.attempts_count || 0), 0));

            if (!quizzes.length) {
                $('#quizList').html(`
                    <div class="col-12"><div class="ap-empty">
                        <i class="bi bi-journal-plus"></i>
                        <h6 class="fw-bold mt-3">No practice quizzes yet</h6>
                        <p class="text-secondary mb-0">Generate your first quiz using the form above.</p>
                    </div></div>`);
                return;
            }

            let html = '';
            quizzes.forEach(function (quiz) {
                const latest = quiz.attempts && quiz.attempts.length ? quiz.attempts[0] : null;
                let action = '', status = '';

                if (quiz.status === 'ready') {
                    if (latest && latest.status === 'in_progress') {
                        status = '<span class="ap-status running"><i class="bi bi-hourglass-split"></i> In progress</span>';
                        action = `<button class="btn btn-institute btn-sm continue-btn" data-id="${quiz.id}"><i class="bi bi-play-fill me-1"></i>Continue</button>`;
                    } else if (latest && latest.status === 'completed') {
                        status = '<span class="ap-status done"><i class="bi bi-check-circle-fill"></i> Completed</span>';
                        action = `<button class="btn btn-institute btn-sm retake-btn" data-id="${quiz.id}"><i class="bi bi-arrow-repeat me-1"></i>Retake</button>
                                  <a class="btn btn-outline-secondary btn-sm" href="/student/ai-practice/result/${latest.id}"><i class="bi bi-bar-chart me-1"></i>Review Result</a>`;
                    } else {
                        status = '<span class="ap-status new"><i class="bi bi-circle"></i> Not started</span>';
                        action = `<button class="btn btn-institute btn-sm start-btn" data-id="${quiz.id}"><i class="bi bi-play-fill me-1"></i>Start Quiz</button>`;
                    }
                } else if (quiz.status === 'processing') {
                    status = '<span class="ap-status running"><i class="bi bi-hourglass-split"></i> Processing</span>';
                } else {
                    status = '<span class="ap-status" style="color:#b91c1c"><i class="bi bi-x-circle-fill"></i> Generation failed</span>';
                }

                // Trash button (shown on every card)
                action += `<button type="button" class="btn btn-outline-danger btn-sm delete-btn ms-auto" data-id="${quiz.id}" title="Remove quiz" aria-label="Remove quiz"><i class="bi bi-trash"></i></button>`;

                const diff = esc(quiz.difficulty);
                html += `
                <div class="col-md-6 col-xl-4">
                    <div class="ap-quiz ${esc(quiz.status)}">
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <span class="ap-chip ${diff}">${diff}</span>
                            ${status}
                        </div>
                        <h6>${esc(quiz.title)}</h6>
                        <div class="ap-meta">
                            <span><i class="bi bi-question-circle"></i>${plural(quiz.question_count, 'question')}</span>
                            <span><i class="bi bi-award"></i>${quiz.total_marks} marks</span>
                            <span><i class="bi bi-arrow-repeat"></i>${plural(quiz.attempts_count || 0, 'attempt')}</span>
                        </div>
                        <div class="ap-quiz-actions">${action}</div>
                        ${quiz.status === 'failed' && quiz.error_message ? '<p class="text-danger small mt-3 mb-0">This quiz could not be generated. Please create a new one.</p>' : ''}
                    </div>
                </div>`;
            });

            $('#quizList').html(html);
        })
        .fail(function () {
            $('#quizList').html('<div class="col-12"><div class="alert alert-danger">Could not load your practice quizzes. Please refresh.</div></div>');
        });
    }

    /* ---------- Generate ---------- */
    function showError(message) {
        $('#generateError').removeClass('d-none').find('span').text(message);
        $('#generateError')[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    $('#generateForm').on('submit', function (e) {
        e.preventDefault();
        const form = this;

        $('#generateError').addClass('d-none');
        $('#generateButton').prop('disabled', true);
        $('#generationProgress').removeClass('d-none');

        $.ajax({
            url: API + '/generate', method: 'POST', headers: headers(),
            data: new FormData(form), processData: false, contentType: false
        }).done(function (response) {
            form.reset();
            showSourceField('topic');
            $('.ap-seg').each(function () {
                $(this).find('button').removeClass('active').first().addClass('active');
            });
            $('#questionCount').val('5'); $('#difficulty').val('easy'); $('#language').val('English');
            $('#charCount').text('0');
            showFile(null);
            loadQuizzes();

            QuizDialog.alert({
                type: 'success', title: 'Your quiz is ready',
                message: response.message || 'Your practice quiz has been generated.',
                confirmText: 'Great'
            });
        }).fail(function (xhr) {
            let message = xhr.responseJSON?.message || 'Quiz generation failed. Please try again.';
            if (xhr.responseJSON?.errors) {
                message = Object.values(xhr.responseJSON.errors).flat().join('\n');
            }
            showError(message);
        }).always(function () {
            $('#generateButton').prop('disabled', false);
            $('#generationProgress').addClass('d-none');
        });
    });

    /* ---------- Start / continue / retake ---------- */
    function startQuiz(id, retake) {
        $.ajax({
            url: API + '/' + id + '/start', method: 'POST', headers: headers(),
            data: { retake: retake ? 1 : 0 }
        }).done(function (response) {
            window.location.href = '/student/ai-practice/take/' + response.attempt_id;
        }).fail(function (xhr) {
            QuizDialog.alert({
                type: 'error', title: 'Unable to start quiz',
                message: xhr.responseJSON?.message || 'Could not start this practice quiz. Please try again.'
            });
        });
    }

    $(document).on('click', '.start-btn, .continue-btn', function () { startQuiz($(this).data('id'), false); });
    $(document).on('click', '.retake-btn', function () { startQuiz($(this).data('id'), true); });
    /* ---------- Delete ---------- */
    $(document).on('click', '.delete-btn', async function () {
        const id = $(this).data('id');
        const title = $(this).closest('.ap-quiz').find('h6').text();

        const ok = await QuizDialog.confirm({
            type: 'error',
            danger: true,
            title: 'Remove this practice quiz?',
            message: '"' + title + '" and all of its attempts and results will be permanently deleted. This cannot be undone.',
            confirmText: 'Remove Quiz',
            cancelText: 'Keep It'
        });
        if (!ok) return;

        $.ajax({ url: API + '/' + id, method: 'DELETE', headers: headers() })
        .done(function () {
            loadQuizzes();
            QuizDialog.alert({ type: 'success', title: 'Quiz removed', message: 'The practice quiz was removed.' });
        })
        .fail(function (xhr) {
            QuizDialog.alert({ type: 'error', title: 'Could not remove quiz',
                message: xhr.responseJSON?.message || 'Please try again.' });
        });
    });

    $('#refreshQuizzes').on('click', loadQuizzes);

    loadQuizzes();
});
</script>
@endpush