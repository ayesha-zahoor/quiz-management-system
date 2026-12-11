@extends('layouts.teacher')

@section('title', 'Create Quiz')
@section('page-title', 'Create Quiz')
@section('page-description', 'Set up a new quiz for your class')

@section('content')
<div class="container-fluid px-0">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="/teacher/dashboard" class="text-decoration-none text-secondary small">
                <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
            </a>
            <h2 class="fw-bold mt-2 mb-1">Create New Quiz</h2>
            <p class="text-secondary mb-0">Set up your quiz before adding questions and answer options.</p>
        </div>

        <span class="badge rounded-pill px-3 py-2 theme-badge">
            <i class="bi bi-file-earmark-plus me-1"></i> New Quiz
        </span>
    </div>

    <div id="message"></div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="ui-glass-card p-4 p-lg-5">

                <form id="quizForm">

                    {{-- Quiz details --}}
                    <div class="section-head">
                        <span class="section-icon"><i class="bi bi-pencil-square"></i></span>
                        <div>
                            <h5 class="fw-bold mb-0">Quiz Details</h5>
                            <p class="text-secondary small mb-0">Give your quiz a clear title.</p>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="title" class="form-label fw-semibold">Quiz Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg" id="title" name="title"
                               placeholder="e.g. Mathematics Chapter 1 Quiz" maxlength="255" required>
                        <div class="form-text">Use a clear title that describes the quiz.</div>
                    </div>

                    {{-- Class and subject --}}
                    <div class="section-head section-gap">
                        <span class="section-icon"><i class="bi bi-mortarboard"></i></span>
                        <div>
                            <h5 class="fw-bold mb-0">Class and Subject</h5>
                            <p class="text-secondary small mb-0">Choose where this quiz belongs.</p>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="class_id" class="form-label fw-semibold">Class <span class="text-danger">*</span></label>
                            <select class="form-select" id="class_id" name="class_id" required>
                                <option value="">Loading classes...</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="subject_id" class="form-label fw-semibold">Subject <span class="text-danger">*</span></label>
                            <select class="form-select" id="subject_id" name="subject_id" required>
                                <option value="">Select a class first</option>
                            </select>
                        </div>
                    </div>

                    {{-- Time and marks --}}
                    <div class="section-head section-gap">
                        <span class="section-icon"><i class="bi bi-stopwatch"></i></span>
                        <div>
                            <h5 class="fw-bold mb-0">Time and Marks</h5>
                            <p class="text-secondary small mb-0">How long students get and what counts as a pass.</p>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="time_limit_minutes" class="form-label fw-semibold">Time Limit <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="time_limit_minutes" name="time_limit_minutes"
                                   min="1" max="600" placeholder="30" required>
                            <span class="input-group-text">Minutes</span>
                        </div>
                        <div class="form-text">Enter the time students will have to complete the quiz.</div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="total_marks" class="form-label fw-semibold">Total Marks <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="total_marks" name="total_marks"
                                   min="1" step="0.01" placeholder="20" required>
                        </div>

                        <div class="col-md-6">
                            <label for="pass_marks" class="form-label fw-semibold">Pass Marks <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="pass_marks" name="pass_marks"
                                   min="0" step="0.01" placeholder="10" required>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
                        <a href="/teacher/dashboard" class="btn btn-light border px-4 py-2">Cancel</a>

                        <button type="submit" class="btn btn-primary px-4 py-2" id="saveQuizBtn">
                            <i class="bi bi-check2-circle me-1"></i> Save Quiz
                        </button>
                    </div>

                </form>

            </div>
        </div>

        <div class="col-lg-4">
            <div class="ui-glass-card mb-4">
                <div class="section-icon mb-3"><i class="bi bi-list-check"></i></div>

                <h5 class="fw-bold">What's Next?</h5>
                <p class="text-secondary small">After saving your quiz, add questions and their answer options.</p>

                <div class="d-flex gap-3 mb-3">
                    <span class="step-dot step-active">1</span>
                    <div>
                        <div class="fw-semibold">Create Quiz</div>
                        <div class="small text-secondary">Enter the quiz details.</div>
                    </div>
                </div>

                <div class="d-flex gap-3 mb-3">
                    <span class="step-dot">2</span>
                    <div>
                        <div class="fw-semibold">Add Questions</div>
                        <div class="small text-secondary">Write questions and assign marks.</div>
                    </div>
                </div>

                <div class="d-flex gap-3">
                    <span class="step-dot">3</span>
                    <div>
                        <div class="fw-semibold">Add Options & Publish</div>
                        <div class="small text-secondary">Set correct answers and publish when ready.</div>
                    </div>
                </div>
            </div>

            <div class="ui-glass-card tip-card">
                <i class="bi bi-lightbulb fs-4 mb-2 d-block tip-icon"></i>
                <h6 class="fw-bold">Before You Save</h6>
                <p class="small text-secondary mb-0">
                    Make sure the selected class and subject are assigned to you.
                    The total marks should match the marks assigned to your questions
                    when you finish preparing the quiz.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .form-control,
    .form-select {
        border-color: #dce3ec;
        border-radius: 10px;
        padding: 11px 14px;
        background-color: rgba(255, 255, 255, 0.92);
    }

    .form-control:focus,
    .form-select:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem color-mix(in srgb, var(--primary-color) 22%, transparent);
    }

    .input-group > .form-control { border-radius: 10px 0 0 10px; }
    .input-group-text {
        border-color: #dce3ec;
        border-radius: 0 10px 10px 0;
        background: #f8fafc;
        color: var(--slate);
        font-weight: 600;
    }

    .btn { border-radius: 10px; }
    .btn:focus-visible {
        outline: 3px solid color-mix(in srgb, var(--primary-color) 55%, transparent);
        outline-offset: 2px;
    }

    .theme-badge { background: var(--primary-light); color: var(--primary-dark); font-weight: 600; }

    .section-head { display: flex; align-items: center; gap: 14px; margin-bottom: 1.25rem; }
    .section-head.section-gap {
        margin-top: 2rem;
        padding-top: 1.75rem;
        border-top: 1px solid var(--line);
    }

    .section-icon {
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        font-size: 1.2rem;
        background: var(--primary-light);
        color: var(--primary-dark);
    }

    .step-dot {
        width: 30px;
        height: 30px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-size: .85rem;
        background: #f1f5f9;
        color: #475569;
    }
    .step-dot.step-active {
        background: var(--primary-color);
        color: var(--on-primary);
        font-weight: 700;
    }

    .tip-card {
        background: color-mix(in srgb, var(--primary-color) 9%, rgba(255, 255, 255, 0.92));
    }
    .tip-icon { color: var(--primary-dark); }

    /* Page-specific Select2 sizing & icon styling */
    .select2-container--default .select2-selection--single {
        min-height: 48px;
        height: auto;
        padding: 10px 38px 10px 14px;
        border-radius: 10px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 46px;
    }
    .s2-item { display: inline-flex; align-items: center; gap: 10px; }
    .s2-item i { color: var(--primary-dark); font-size: 1rem; }
    .select2-results__option--highlighted.select2-results__option--selectable .s2-item i {
        color: var(--on-primary);
    }
</style>
@endpush

@push('scripts')
<script>
$(function () {
    const ui = window.teacherUi;
    const classes = {};
    let assignedSubjects = [];

    function showMessage(message, type) {
        $('#message').html(
            $('<div>')
                .addClass('alert alert-' + type + ' alert-dismissible fade show')
                .attr('role', 'alert')
                .text(message)
                .append($('<button>').attr({ type: 'button', 'data-bs-dismiss': 'alert', 'aria-label': 'Close' }).addClass('btn-close'))
        );

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function addClass(id, name) {
        if (!id) return;
        if (!classes[id]) {
            classes[id] = { id: id, name: name || 'Class ' + id, subjects: {} };
        }
    }

    function addSubject(classId, subjectId, subjectName) {
        if (!classes[classId] || !subjectId) return;
        classes[classId].subjects[subjectId] = subjectName || 'Subject ' + subjectId;
    }

    function readQuizzes(response) {
        const list = Array.isArray(response.data) ? response.data : (response.data && response.data.data) || [];

        list.forEach(function (quiz) {
            const className = quiz.academic_class ? quiz.academic_class.class_name : null;
            const subject = quiz.subject || {};

            addClass(quiz.class_id, className);
            addSubject(quiz.class_id, quiz.subject_id, subject.subject_name || subject.name);
        });
    }

    function fillClasses() {
        const chosen = $('#class_id').val();
        const all = Object.values(classes);
        const $select = $('#class_id').empty();

        if (!all.length) {
            $select.append($('<option>').val('').text('No classes found'));
            ui.refreshSelect2($select);
            return;
        }

        $select.append($('<option>').val('').text('Select Class'));

        all.forEach(function (item) {
            $select.append($('<option>').val(item.id).text(item.name));
        });

        if (chosen) $select.val(chosen);
        ui.refreshSelect2($select);
    }

    function fillSubjects(classId) {
        const $select = $('#subject_id').empty().append($('<option>').val('').text('Select Subject'));

        if (!classId || !classes[classId]) {
            $select.prop('disabled', true);
            ui.refreshSelect2($select);
            return;
        }

        let subjects = Object.entries(classes[classId].subjects).map(function (pair) {
            return { id: pair[0], name: pair[1] };
        });

        if (!subjects.length) {
            const seen = new Set();

            subjects = assignedSubjects
                .map(function (item) {
                    return { id: item.id ?? item.subject_id, name: item.subject_name || item.name };
                })
                .filter(function (item) {
                    if (seen.has(String(item.id))) return false;
                    seen.add(String(item.id));
                    return true;
                });
        }

        if (!subjects.length) {
            $select.empty().append($('<option>').val('').text('No subjects found for this class')).prop('disabled', true);
            ui.refreshSelect2($select);
            return;
        }

        subjects.forEach(function (item) {
            $select.append($('<option>').val(item.id).text(item.name));
        });

        $select.prop('disabled', false);
        ui.refreshSelect2($select);
    }

    $('#class_id').on('change', function () {
        fillSubjects($(this).val());
    });

    function selectTemplate(icon) {
        return function (item) {
            if (!item.id) return item.text;
            return $('<span class="s2-item"><i class="bi ' + icon + '"></i><span></span></span>')
                .find('span').text(item.text).end();
        };
    }

    function initCustomSelect2($el, icon, placeholder) {
        if ($el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }
        $el.select2({
            width: '100%',
            placeholder: placeholder,
            minimumResultsForSearch: 6,
            templateResult: selectTemplate(icon),
            templateSelection: selectTemplate(icon),
            language: { noResults: function () { return 'No matches found'; } }
        });
    }

    initCustomSelect2($('#class_id'), 'bi-building', 'Select Class');
    initCustomSelect2($('#subject_id'), 'bi-book', 'Select Subject');
    $('#subject_id').prop('disabled', true);
    ui.refreshSelect2('#subject_id');

    ui.apiRequest({ url: '/api/teacher/quizzes', type: 'GET' })
        .done(readQuizzes)
        .fail(function () { showMessage('Could not load your quizzes to find your classes.', 'warning'); })
        .always(fillClasses);

    window.teacherDashboard
        .done(function (response) {
            const data = (response && response.data) || {};

            (data.classes || []).forEach(function (item) {
                addClass(item.id, item.class_name);
            });

            assignedSubjects = data.subjects || [];
        })
        .always(fillClasses);

    $('#quizForm').on('submit', function (event) {
        event.preventDefault();
        if (!Perm.can('create_quizzes')) return;

        const totalMarks = Number($('#total_marks').val());
        const passMarks = Number($('#pass_marks').val());

        if (passMarks > totalMarks) {
            showMessage('Pass marks cannot be greater than total marks.', 'warning');
            return;
        }

        const body = {
            title: $('#title').val().trim(),
            class_id: Number($('#class_id').val()),
            subject_id: Number($('#subject_id').val()),
            time_limit_minutes: Number($('#time_limit_minutes').val()),
            total_marks: totalMarks,
            pass_marks: passMarks,
            is_published: 0
        };

        const $button = $('#saveQuizBtn');
        ui.setButtonLoading($button, true, '<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

        ui.apiRequest({
            url: '/api/teacher/quizzes',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(body),

            success: function (response) {
                const quiz = (response.data && response.data.quiz) || response.data || response.quiz || {};

                if (quiz.id) {
                    window.location.href = Perm.can('view_questions')
                        ? '/teacher/' + quiz.id + '/questions'
                        : '/teacher/quizzes';
                    return;
                }

                showMessage('Quiz saved.', 'success');
                setTimeout(function () { window.location.href = '/teacher/quizzes'; }, 1200);
            },

            error: function (xhr) {
                showMessage(ui.getErrorMessage(xhr, 'Could not save the quiz.'), 'danger');
                ui.setButtonLoading($button, false);
            }
        });
    });

    Perm.gate('create_quizzes', function () {}, function () {
        $('#quizForm').closest('.row').replaceWith(
            '<div class="ui-glass-card p-5 text-center text-secondary">' +
            '<i class="bi bi-lock fs-1 d-block mb-2"></i><h5>No access</h5>' +
            '<p class="mb-0">You do not have permission to create quizzes.</p></div>'
        );
    });
});
</script>
@endpush