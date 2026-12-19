@extends('layouts.teacher')
@section('title', 'AI Quiz Generator')
@section('page-title', 'AI Quiz Generator')
@section('page-description', 'Create quizzes from your educational material using AI')

@push('styles')
<style>
    .ai-page-header {
        margin-bottom: 24px;
    }

    .ai-card {
        background: rgba(255, 255, 255, 0.88);
        border: 1px solid rgba(255, 255, 255, 0.8);
        border-radius: 18px;
        box-shadow: 0 8px 28px rgba(15, 23, 42, 0.05);
        padding: 26px;
        margin-bottom: 22px;
    }

    .ai-card-title {
        font-size: 17px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .ai-card-description {
        font-size: 13px;
        color: #64748b;
        margin-bottom: 22px;
    }

    .ai-icon-box {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--primary-light);
        color: var(--primary-dark);
        border-radius: 14px;
        font-size: 22px;
    }

    .form-label {
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .form-control, .form-select {
        min-height: 44px;
        border-radius: 9px;
        border-color: #dce3ec;
        font-size: 14px;
    }

    .form-control:focus, .form-select:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary-color) 18%, transparent);
    }

    textarea.form-control {
        min-height: 180px;
        resize: vertical;
    }

    .source-divider {
        display: flex;
        align-items: center;
        gap: 14px;
        color: #94a3b8;
        font-size: 12px;
        font-weight: 700;
        margin: 20px 0;
    }

    .source-divider::before,
    .source-divider::after {
        content: "";
        flex: 1;
        height: 1px;
        background: #e2e8f0;
    }

    .upload-area {
        background: #f8fafc;
        border: 1px dashed #b8c5d6;
        border-radius: 12px;
        padding: 22px;
    }

    .required-star {
        color: #dc3545;
    }

    .ai-submit-btn {
        min-height: 46px;
        padding: 0 25px;
        border-radius: 10px;
    }

    .ai-note {
        background: var(--primary-light);
        color: var(--text-color);
        border-radius: 10px;
        padding: 13px 16px;
        font-size: 13px;
    }

    @media (max-width: 575px) {
        .ai-card {
            padding: 18px;
        }
    }
</style>
@endpush

@section('content')

<div class="ai-page-header d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-3">
        <div class="ai-icon-box">
            <i class="bi bi-magic"></i>
        </div>
        <div>
            <h4 class="fw-bold mb-1">Generate a Quiz with AI</h4>
            <p class="text-secondary small mb-0">
                Turn your teaching material into multiple-choice questions.
            </p>
        </div>
    </div>

    <a href="/teacher/quizzes" class="btn btn-outline-secondary rounded-3">
        <i class="bi bi-arrow-left me-1"></i> My Quizzes
    </a>
</div>

<div id="aiMessage"></div>

<form id="aiQuizForm" enctype="multipart/form-data">

    <div class="ai-card">
        <h5 class="ai-card-title">
            <i class="bi bi-journal-text me-2"></i>Quiz Information
        </h5>
        <p class="ai-card-description">
            Enter the basic information for your new quiz.
        </p>

        <div class="row g-3">

            <div class="col-12">
                <label class="form-label">
                    Quiz Title <span class="required-star">*</span>
                </label>
                <input type="text" name="quiz_title" class="form-control"
                       placeholder="e.g. Photosynthesis Quiz" maxlength="255" required>
            </div>
<div class="col-md-6">
    <label class="form-label">
        Class <span class="required-star">*</span>
    </label>
    <select name="class_id" id="class_id" class="form-select" required>
        <option value="">Loading assigned classes...</option>
    </select>
</div>

<div class="col-md-6">
    <label class="form-label">
        Subject <span class="required-star">*</span>
    </label>
    <select name="subject_id" id="subject_id" class="form-select" required disabled>
        <option value="">Select a class first</option>
    </select>
</div>

        </div>
    </div>

    <div class="ai-card">
        <h5 class="ai-card-title">
            <i class="bi bi-sliders me-2"></i>Quiz Settings
        </h5>
        <p class="ai-card-description">
            Customize the difficulty, language, marks, and number of questions.
        </p>

        <div class="row g-3">

            <div class="col-md-4">
                <label class="form-label">Difficulty</label>
                <select name="difficulty" class="form-select" required>
                    <option value="easy">Easy</option>
                    <option value="medium">Medium</option>
                    <option value="hard">Hard</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Language</label>
                <select name="language" class="form-select" required>
                    <option value="English">English</option>
                    <option value="Urdu">Urdu</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Number of Questions</label>
                <input type="number" name="question_count" class="form-control"
                       min="1" max="30" value="5" required>
            </div>

            <div class="col-md-4">
                <label class="form-label">Total Marks</label>
                <input type="number" name="total_marks" class="form-control"
                       min="1" value="5" required>
            </div>

            <div class="col-md-4">
                <label class="form-label">Passing Marks</label>
                <input type="number" name="pass_marks" class="form-control"
                       min="0" value="3" required>
            </div>

            <div class="col-md-4">
                <label class="form-label">Time Limit (Minutes)</label>
                <input type="number" name="time_limit_minutes" class="form-control"
                       min="1" value="10">
            </div>

        </div>
    </div>

    <div class="ai-card">
        <h5 class="ai-card-title">
            <i class="bi bi-file-earmark-text me-2"></i>Educational Material
        </h5>
        <p class="ai-card-description">
            Paste your notes or upload a document. Provide only one source.
        </p>

        <div>
            <label class="form-label">Paste Educational Notes</label>
            <textarea name="source_text" id="sourceText" class="form-control"
                      placeholder="Paste your chapter content, notes, or educational material here..."></textarea>
        </div>

        <div class="source-divider">OR UPLOAD A DOCUMENT</div>

        <div class="upload-area">
            <label class="form-label">
                <i class="bi bi-cloud-arrow-up me-1"></i> Select Document
            </label>

            <input type="file" name="source_file" id="sourceFile"
                   class="form-control" accept=".pdf,.docx,.txt,.pptx">

            <small class="text-secondary d-block mt-2">
                Supported formats: PDF, DOCX, TXT, PPTX. Maximum file size: 20 MB.
            </small>
        </div>
    </div>

    <div class="ai-note mb-4">
        <i class="bi bi-info-circle me-2"></i>
        AI-generated questions will first be saved as drafts. You must review
        the questions and correct answers before approving the quiz.
    </div>

    <div class="d-flex justify-content-end gap-2 flex-wrap">
        <a href="/teacher/dashboard" class="btn btn-outline-secondary rounded-3 px-4">
            Cancel
        </a>

        <button type="submit" class="btn btn-primary ai-submit-btn" id="generateBtn">
            <i class="bi bi-stars me-2"></i>Generate Quiz
        </button>
    </div>
    <div id="genOverlay" style="display:none;position:fixed;inset:0;z-index:3000;
     background:rgba(15,23,42,.65);align-items:center;justify-content:center;">
    <div class="bg-white rounded-4 p-4 text-center" style="width:min(440px,90vw);">
        <div class="spinner-border text-primary mb-3"></div>
        <h5 id="genMessage" class="mb-2" style="transition:opacity .3s;">Starting…</h5>
        <p class="text-muted small mb-3">
            This can take up to a few minutes for long documents, Urdu, or harder quizzes.
            Please don't close this page.
        </p>
        <div class="progress" style="height:8px;">
            <div id="genBar" class="progress-bar progress-bar-striped progress-bar-animated"
                 style="width:5%"></div>
        </div>
        <small id="genHint" class="text-warning d-block mt-2"></small>
        <small class="text-muted d-block mt-2">Elapsed: <span id="genElapsed">0</span>s</small>
        
    </div>
</div>
</form>
@endsection
@push('scripts')
<script>
$(function () {
    let teacherAssignments = [];

if (!window.token) {
    $('#aiMessage').html(
        '<div class="alert alert-danger">Authentication token not found. Please log in again.</div>'
    );
    return;
}

$.ajax({
    url: '/api/teacher/ai-quiz/assignments',
    type: 'GET',
    headers: {
        Authorization: 'Bearer ' + window.token,
        Accept: 'application/json'
    },
    success: function (response) {
        console.log('Assignments API works:', response);

        if (!response.status || !response.data || response.data.length === 0) {
            $('#class_id').html(
                '<option value="">No assigned classes found</option>'
            );
            return;
        }

        teacherAssignments = response.data;
        const classes = {};

        teacherAssignments.forEach(function(assignment){
            classes[assignment.class_id] = assignment.class_name;
          
        });//for getting unique ids of classes
          $('#class_id').html('<option value="">Select Class</option>');
        Object.keys(classes).forEach(function (classId) {
            $('#class_id').append(
                $('<option>', {
              value: classId,
              text: classes[classId]
            })
        );
    });
        // Object.keys(classes).forEach(function (classId) {
        //     $('#class_id').append(
        //         $('<option>', {
        //             value: classId,
        //             text: classes[classId]
        //         })
        //     );
        // });
    },
    error: function (xhr) {
        console.log('Assignments API status:', xhr.status);
        console.log('Assignments API response:', xhr.responseText);

        $('#class_id').html(
            '<option value="">Unable to load classes</option>'
        );

        $('#aiMessage').html(
            '<div class="alert alert-danger">Unable to load assigned classes. Error: ' +
            xhr.status + '</div>'
        );
    }
});

$('#class_id').on('change', function () {
    const selectedClassId = $(this).val();

    $('#subject_id').empty();

    if (!selectedClassId) {
        $('#subject_id')
            .append('<option value="">Select a class first</option>')
            .prop('disabled', true);

        return;
    }

    const subjects = teacherAssignments.filter(function (assignment) {
        return String(assignment.class_id) === String(selectedClassId);
    });

    $('#subject_id')
        .append('<option value="">Select Subject</option>')
        .prop('disabled', false);

    subjects.forEach(function (assignment) {
        $('#subject_id').append(
            $('<option>', {
                value: assignment.subject_id,
                text: assignment.subject_name
            })
        );
    });
});

const btnHtml = '<i class="bi bi-stars me-2"></i>Generate Quiz';
let pollTimer, tickTimer, seconds = 0, lastMsg = '', lastChange = 0;

function startLoading() {
    seconds = 0; lastMsg = ''; lastChange = 0;
    $('#generateBtn').prop('disabled', true).html(
        '<span class="spinner-border spinner-border-sm me-2"></span>Generating...'
    );
    $('#genMessage').text('Starting…');
    $('#genHint').text('');
    $('#genBar').css('width', '3%');
    $('#genElapsed').text(0);
    $('#genOverlay').css('display', 'flex');

    tickTimer = setInterval(function () {
        seconds++;
        $('#genElapsed').text(seconds);
        if (seconds - lastChange > 45) {
            $('#genHint').text(
                'This step is taking longer than usual. The AI service may be busy, or your material is large. Please keep this page open.'
            );
        }
        if (seconds > 900) {
            stopLoading();
            $('#aiMessage').html('<div class="alert alert-danger">Generation is taking too long. Please try again with fewer questions.</div>');
        }
    }, 1000);
}

function stopLoading() {
    clearInterval(pollTimer);
    clearInterval(tickTimer);
    $('#genOverlay').hide();
    $('#generateBtn').prop('disabled', false).html(btnHtml);
}

function pollStatus(id) {
    pollTimer = setInterval(function () {
        $.ajax({
            url: '/api/teacher/ai-quiz/' + id + '/status',
            headers: { Authorization: 'Bearer ' + window.token, Accept: 'application/json' },
            success: function (res) {
                const g = res.data;

                if (g.progress_message && g.progress_message !== lastMsg) {
                    lastMsg = g.progress_message;
                    lastChange = seconds;
                    $('#genMessage').text(lastMsg);
                    $('#genHint').text('');
                }
                if (g.progress_percent) $('#genBar').css('width', g.progress_percent + '%');

                if (g.status === 'awaiting_review') {
                    clearInterval(pollTimer); clearInterval(tickTimer);
                    $('#genBar').css('width', '100%');
                    window.location.href = '/teacher/ai-quiz/review/' + id;
                } else if (g.status === 'failed') {
                    stopLoading();
                    $('#aiMessage').html(
                        $('<div class="alert alert-danger">').text(g.error_message || 'Quiz generation failed.')
                    );
                }
            }
            // a single failed poll is ignored; the next one will retry
        });
    }, 2500);
}

window.addEventListener('pageshow', function (e) { if (e.persisted) stopLoading(); });

$('#aiQuizForm').on('submit', function (e) {
    e.preventDefault();

    const formData = new FormData(this);
    const hasFile = $('#sourceFile')[0].files.length > 0;

    if (hasFile && $('#sourceText').val().trim()) {
        $('#aiMessage').html('<div class="alert alert-warning">Please provide either pasted notes or a file, not both.</div>');
        return;
    }
    if (!hasFile) formData.delete('source_file');

    $('#aiMessage').empty();
    startLoading();
    $('#genMessage').text(hasFile ? 'Uploading your document…' : 'Sending your notes…');

    $.ajax({
        url: '/api/teacher/ai-quiz/generate',
        type: 'POST',
        headers: { Authorization: 'Bearer ' + window.token, Accept: 'application/json' },
        data: formData,
        contentType: false,
        processData: false,
        timeout: 120000,
        success: function (response) {
            if (response.status) pollStatus(response.data.id);
            else stopLoading();
        },
        error: function (xhr, textStatus) {
            stopLoading();
            let msg = xhr.responseJSON?.message || 'Quiz generation failed.';
            if (textStatus === 'timeout') msg = 'The upload took too long. Check your connection or use a smaller file.';
            else if (xhr.status === 0) msg = 'Connection lost. Please check your internet and try again.';
            else if (xhr.status === 413) msg = 'The file is too large for the server.';
            else if (xhr.status === 422 && xhr.responseJSON?.errors)
                msg = Object.values(xhr.responseJSON.errors).flat().join(' ');
            $('#aiMessage').html($('<div class="alert alert-danger">').text(msg));
        }
    });
});

});
</script>
@endpush
