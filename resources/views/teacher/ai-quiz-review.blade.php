
@extends('layouts.teacher')

@section('title', 'Review AI Quiz')
@section('page-title', 'Review AI Generated Quiz')
@section('page-description', 'Review and edit your generated questions before approving the quiz')

@push('styles')
<style>
    .review-wrapper {
        max-width: 1100px;
        margin: auto;
    }

    .review-info {
        background: var(--background-color);
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 24px;
    }

    .question-card {
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 22px;
        margin-bottom: 20px;
    }

    .question-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
    }

    .question-number {
        font-weight: 700;
        color: var(--primary-color);
    }

    .option-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        margin-bottom: 10px;
    }

    .option-row.correct-option {
        background: #ecfdf3;
        border-color: #86efac;
    }

    .option-row input[type="text"] {
        flex: 1;
        min-width: 0;
    }

    .correct-label {
        font-size: 12px;
        color: #15803d;
        font-weight: 600;
        white-space: nowrap;
    }

    .question-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 18px;
    }

    .loading-area {
        text-align: center;
        padding: 50px 20px;
    }

    .empty-area {
        text-align: center;
        padding: 40px;
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
    }

    .review-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 20px;
        margin: 25px 0;
    }

    .review-footer .btn-approve {
        background: var(--primary-color);
        color: white;
        border: none;
        padding: 11px 22px;
        border-radius: 8px;
    }

    .review-footer .btn-approve:hover {
        opacity: 0.9;
    }

    .review-footer .btn-approve:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    .question-card.regenerated {
    border: 2px solid var(--primary-color);
    box-shadow: 0 0 12px rgba(0, 0, 0, 0.12);
    transition: border 0.3s ease;
}
#alertArea { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 2000; width: min(420px, 90vw); }
#alertArea .alert { box-shadow: 0 12px 30px rgba(0,0,0,.2); text-align: center; }
</style>
@endpush

@section('content')
<div class="review-wrapper">

    <div id="alertArea"></div>

    <div id="loadingArea" class="loading-area">
        <div class="spinner-border text-primary"></div>
        <p class="mt-3">Loading your AI generated quiz...</p>
    </div>

    <div id="reviewContent" style="display:none;">

        <div class="review-info">
            <h5 id="quizTitle" class="mb-3"></h5>

            <div class="row g-3">
                <div class="col-md-3">
                    <small class="text-muted">Generated Candidates</small>
                    <div class="fw-bold" id="questionCount">0</div>
                </div>

                <div class="col-md-3">
                    <small class="text-muted">Total Marks</small>
                    <div class="fw-bold" id="totalMarks">0</div>
                </div>

                <div class="col-md-3">
                    <small class="text-muted">Passing Marks</small>
                    <div class="fw-bold" id="passMarks">0</div>
                </div>

                <div class="col-md-3">
                    <small class="text-muted">Time Limit</small>
                    <div class="fw-bold" id="timeLimit">Not set</div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0">Generated Questions</h5>

            <div class="d-flex align-items-center gap-2">
                <button
                    type="button"
                    id="addMoreQuestions"
                    class="btn btn-outline-primary btn-sm"
                >
                    <i class="bi bi-plus-circle me-1"></i>
                    Add More Questions
                </button>

                <span class="badge bg-warning text-dark">Awaiting Review</span>
            </div>
        </div>

        <div class="review-info">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-1">Question Selection</h6>
                    <small class="text-muted">
                        Select the questions you want to include in your final quiz.
                    </small>
                </div>

                <h5 class="mb-0" id="selectedCount">0 / 0 Selected</h5>
            </div>

            <div class="progress mt-3" style="height: 8px;">
                <div
                    id="selectionProgress"
                    class="progress-bar"
                    role="progressbar"
                    style="width: 0%"
                ></div>
            </div>

            <small id="selectionMessage" class="text-muted mt-2 d-block"></small>
        </div>

        <div id="questionsContainer"></div>

        <div class="review-footer">
            <div>
                <h6 class="mb-1">Finished reviewing?</h6>
                <small class="text-muted">
                    Approving will save the selected questions and options into your quiz.
                </small>
            </div>

            <button type="button" id="approveQuiz" class="btn-approve" disabled>
                <i class="bi bi-check-circle me-1"></i>
                Approve Quiz
            </button>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {

    const generationId = @json($generation);
    const apiUrl = '/api/teacher/ai-quiz/' + generationId;

    let currentGeneration = null;

    function escapeHtml(value) {
        return $('<div>').text(value ?? '').html();
    }

   let alertTimer;

function showAlert(message, type = 'danger') {
    clearTimeout(alertTimer);

    $('#alertArea').html(`
        <div class="alert alert-${type} alert-dismissible fade show">
            ${escapeHtml(message)}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `);

    alertTimer = setTimeout(function () {
        const el = document.querySelector('#alertArea .alert');
        if (el) bootstrap.Alert.getOrCreateInstance(el).close();
    }, 3500);
}

    function getErrorMessage(xhr) {
        const response = xhr.responseJSON;

        if (response?.errors) {
            return Object.values(response.errors).flat().join(' ');
        }

        return response?.message || 'Something went wrong. Please try again.';
    }

    function isSelected(question) {
        return question.is_selected === true ||
            question.is_selected === 1 ||
            question.is_selected === '1';
    }

    function updateSelectionUI() {
        const questions = currentGeneration?.draft_questions || [];
        const requestedCount = Number(currentGeneration?.question_count || 0);

        const selectedQuestions = questions.filter(isSelected);
        const selectedCount = selectedQuestions.length;
        const countMatched = selectedCount === requestedCount;

        $('#selectedCount').text(`${selectedCount} / ${requestedCount} Selected`);

        const percentage = requestedCount
            ? Math.min((selectedCount / requestedCount) * 100, 100)
            : 0;

        $('#selectionProgress').css('width', percentage + '%');

        $('#selectionMessage').text(
            countMatched
                ? 'Perfect! You have selected the required number of questions.'
                : selectedCount > requestedCount
                    ? `Please deselect ${selectedCount - requestedCount} extra question(s).`
                    : `Please select ${requestedCount - selectedCount} more question(s).`
        );

        const validQuestions = selectedQuestions.every(function (question) {
            const options = question.options || [];

            return (
                question.question_text?.trim() &&
                options.length === 4 &&
                options.filter(option =>
                    option.is_correct === true ||
                    option.is_correct === 1 ||
                    option.is_correct === '1'
                ).length === 1 &&
                options.every(option => option.option_text?.trim())
            );
        });

        $('#approveQuiz').prop('disabled', !countMatched || !validQuestions);
    }

    function loadGeneration(callback = null) {
        $.ajax({
            url: apiUrl,
            method: 'GET',
            headers: {
                Authorization: 'Bearer ' + window.token,
                Accept: 'application/json'
            },

            success: function (response) {
                if (!response.status || !response.data) {
                    $('#loadingArea').hide();
                    showAlert(response.message || 'Unable to load this draft.');
                    return;
                }

                currentGeneration = response.data;

                renderGeneration(currentGeneration);

                $('#loadingArea').hide();
                $('#reviewContent').show();

                if (typeof callback === 'function') {
                    callback();
                }
            },

            error: function (xhr) {
                $('#loadingArea').hide();
                showAlert(getErrorMessage(xhr));
            }
        });
    }

    function renderGeneration(generation) {
        const questions = generation.draft_questions || [];

        $('#quizTitle').text(generation.quiz_title || 'AI Generated Quiz');
        $('#questionCount').text(questions.length);
        $('#totalMarks').text(generation.total_marks ?? 0);
        $('#passMarks').text(generation.pass_marks ?? 0);
        const isUrdu = String(generation.language || '').toLowerCase() === 'urdu';
        const textDir = isUrdu ? 'rtl' : 'auto';

        $('#timeLimit').text(
            generation.time_limit_minutes
                ? generation.time_limit_minutes + ' minutes'
                : 'Not set'
        );

        $('#questionsContainer').empty();

        if (questions.length === 0) {
            $('#questionsContainer').html(`
                <div class="empty-area">
                    <i class="bi bi-exclamation-circle fs-1 text-warning"></i>
                    <h5 class="mt-3">No questions found</h5>
                    <p class="text-muted">This draft does not contain any questions.</p>
                </div>
            `);

            updateSelectionUI();
            return;
        }

        questions.forEach(function (question, index) {
            const options = question.options || [];
            const selected = isSelected(question);

            let optionsHtml = '';

            options.forEach(function (option) {
                const isCorrect =
                    option.is_correct === true ||
                    option.is_correct === 1 ||
                    option.is_correct === '1';

                optionsHtml += `
                    <div class="option-row ${isCorrect ? 'correct-option' : ''}">
                        <input
                            type="radio"
                            name="correct_${question.id}"
                            value="${option.id}"
                            ${isCorrect ? 'checked' : ''}
                        >

                        <input
                            type="text"
                            class="form-control option-input"
                            data-option-id="${option.id}"
                            value="${escapeHtml(option.option_text)}"
                        >

                        ${isCorrect ? '<span class="correct-label">Correct</span>' : ''}
                    </div>
                `;
            });

            const questionHtml = `
                <div class="question-card" data-question-id="${question.id}">

                    <div class="question-heading">
                        <div class="d-flex align-items-center gap-2">
                            <input
                                type="checkbox"
                                class="form-check-input question-selection"
                                data-question-id="${question.id}"
                                ${selected ? 'checked' : ''}
                            >

                            <span class="question-number">
                                Question ${index + 1}
                            </span>
                        </div>

                        <span class="badge bg-secondary">
                            ${escapeHtml(question.marks)} Marks
                        </span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Question</label>

                        <textarea
                            class="form-control question-text"
                            rows="2"
                            dir="${textDir}"

                        >${escapeHtml(question.question_text)}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Options</label>

                        <small class="d-block text-muted mb-2">
                            Select the radio button beside the correct answer.
                        </small>

                        ${optionsHtml}
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Explanation</label>

                        <textarea
                            class="form-control question-explanation"
                            dir="${textDir}"
                            rows="2"
                            placeholder="Explain why this answer is correct"
                        >${escapeHtml(question.explanation || '')}</textarea>
                    </div>

                    <div class="question-actions">
                        <button type="button" class="btn btn-outline-primary btn-sm regenerate-question">
                            <i class="bi bi-arrow-repeat me-1"></i>
                            Regenerate
                        </button>

                        <button type="button" class="btn btn-primary btn-sm save-question">
                            <i class="bi bi-save me-1"></i>
                            Save Changes
                        </button>

                        <button type="button" class="btn btn-outline-danger btn-sm delete-question">
                            <i class="bi bi-trash me-1"></i>
                            Delete Question
                        </button>
                    </div>

                </div>
            `;

            $('#questionsContainer').append(questionHtml);
        });

        updateSelectionUI();
    }

    $(document).on('change', '.question-selection', function () {
        const checkbox = $(this);
        const questionId = checkbox.data('question-id');
        const isSelected = checkbox.is(':checked');

        checkbox.prop('disabled', true);

        $.ajax({
            url: `${apiUrl}/questions/${questionId}/selection`,
            method: 'PUT',
            headers: {
                Authorization: 'Bearer ' + window.token,
                Accept: 'application/json'
            },
            contentType: 'application/json',
            data: JSON.stringify({ is_selected: isSelected }),

            success: function (response) {
                if (response.status !== true) {
                    checkbox.prop('checked', !isSelected);
                    showAlert(response.message || 'Unable to update selection.');
                    return;
                }

                const question = currentGeneration.draft_questions.find(
                    q => q.id == questionId
                );

                if (question) {
                    question.is_selected = isSelected;
                }

                updateSelectionUI();
            },

            error: function (xhr) {
                checkbox.prop('checked', !isSelected);
                showAlert(getErrorMessage(xhr));
            },

            complete: function () {
                checkbox.prop('disabled', false);
            }
        });
    });

    // ---------- Add more questions ----------
    $('#addMoreQuestions').on('click', function () {
        if (!currentGeneration) {
            return;
        }

        const button = $(this);
        const requestedCount = Number(currentGeneration.question_count);
        const currentCount = currentGeneration.draft_questions.length;
        const missingCount = requestedCount - currentCount;

        if (missingCount <= 0) {
            showAlert('You already have the required number of generated questions.', 'info');
            return;
        }

        confirmBox(`Generate ${missingCount} additional question(s) for this draft?`, function () {

            button.prop('disabled', true).html(
                '<span class="spinner-border spinner-border-sm me-1"></span> Generating...'
            );
          const oldIds = currentGeneration.draft_questions.map(q => q.id);
            $.ajax({
                url: `${apiUrl}/add-questions`,
                method: 'POST',
                headers: {
                    Authorization: 'Bearer ' + window.token,
                    Accept: 'application/json'
                },
                contentType: 'application/json',
                data: JSON.stringify({ question_count: missingCount }),

                success: function (response) {
                    if (response.status === false) {
                        showAlert(response.message || 'Unable to generate additional questions.');
                        return;
                    }

                    showAlert(
                        response.message || 'Additional questions generated successfully.',
                        'success'
                    );

                    loadGeneration(function () {
    const newQuestion = currentGeneration.draft_questions.find(q => !oldIds.includes(q.id));
    const card = $(`.question-card[data-question-id="${newQuestion?.id}"]`);

    if (card.length) {
        $('html, body').animate({ scrollTop: card.offset().top - 100 }, 600);
        card.addClass('regenerated');
        setTimeout(() => card.removeClass('regenerated'), 3000);
        card.find('.question-text')[0].focus({ preventScroll: true });
    }
});
                },

                error: function (xhr) {
                    showAlert(getErrorMessage(xhr));
                },

                complete: function () {
                    button.prop('disabled', false).html(
                        '<i class="bi bi-plus-circle me-1"></i> Add More Questions'
                    );
                }
            });

        }, 'Generate', 'warning');
    });

    $(document).on('change', '.option-row input[type="radio"]', function () {
        const questionId = $(this).attr('name').replace('correct_', '');

        $(`[data-question-id="${questionId}"] .option-row`)
            .removeClass('correct-option');

        $(this).closest('.option-row').addClass('correct-option');

        $(this).closest('.option-row').find('.correct-label').remove();

        $(this).closest('.option-row').append(
            '<span class="correct-label">Correct</span>'
        );

        $(`[data-question-id="${questionId}"] .option-row`)
            .not($(this).closest('.option-row'))
            .find('.correct-label')
            .remove();
    });

    // ---------- Save ----------
    $(document).on('click', '.save-question', function () {
        const button = $(this);
        const card = button.closest('.question-card');
        const questionId = card.data('question-id');

        const options = [];

        card.find('.option-input').each(function () {
            const optionId = $(this).data('option-id');

            options.push({
                id: optionId,
                option_text: $(this).val(),
                is_correct: card.find(
                    `input[type="radio"][value="${optionId}"]`
                ).is(':checked')
            });
        });

        if (options.length !== 4) {
            showAlert('Each question must have exactly four options.');
            return;
        }

        if (options.filter(option => option.is_correct).length !== 1) {
            showAlert('Please select exactly one correct answer.');
            return;
        }

        if (options.some(option => !option.option_text.trim())) {
            showAlert('Please fill in all four options.');
            return;
        }

        const questionText = card.find('.question-text').val().trim();

        if (!questionText) {
            showAlert('Question text cannot be empty.');
            return;
        }

        const payload = {
            question_text: questionText,
            explanation: card.find('.question-explanation').val(),
            options: options
        };

        button.prop('disabled', true).text('Saving...');

        $.ajax({
            url: apiUrl + '/questions/' + questionId,
            method: 'PUT',
            headers: {
                Authorization: 'Bearer ' + window.token,
                Accept: 'application/json'
            },
            contentType: 'application/json',
            data: JSON.stringify(payload),

            success: function (response) {
                if (response.status === false) {
                    showAlert(response.message || 'Unable to save changes.');
                    return;
                }

                showAlert(response.message || 'Question updated successfully.', 'success');

                loadGeneration();
            },

            error: function (xhr) {
                showAlert(getErrorMessage(xhr));
            },

            complete: function () {
                button.prop('disabled', false).html(
                    '<i class="bi bi-save me-1"></i> Save Changes'
                );
            }
        });
    });

    // ---------- Delete ----------
    $(document).on('click', '.delete-question', function () {
        const button = $(this);
        const questionId = button.closest('.question-card').data('question-id');

        confirmBox('Are you sure you want to delete this question?', function () {

            button.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: apiUrl + '/questions/' + questionId,
                method: 'DELETE',
                headers: {
                    Authorization: 'Bearer ' + window.token,
                    Accept: 'application/json'
                },

                success: function (response) {
                    if (response.status === false) {
                        showAlert(response.message || 'Unable to delete question.');
                        button.prop('disabled', false).html(
                            '<i class="bi bi-trash me-1"></i> Delete Question'
                        );
                        return;
                    }

                    showAlert(response.message || 'Question deleted successfully.', 'success');

                    loadGeneration();
                },

                error: function (xhr) {
                    showAlert(getErrorMessage(xhr));

                    button.prop('disabled', false).html(
                        '<i class="bi bi-trash me-1"></i> Delete Question'
                    );
                }
            });

        });
    });

    // ---------- Regenerate ----------
    $(document).on('click', '.regenerate-question', function () {
        const button = $(this);
        const questionId = button.closest('.question-card').data('question-id');

        confirmBox('Are you sure you want to regenerate this question?', function () {

            button.prop('disabled', true).html(
                '<span class="spinner-border spinner-border-sm me-1"></span> Regenerating...'
            );

            $.ajax({
                url: `${apiUrl}/questions/${questionId}/regenerate`,
                method: 'POST',
                headers: {
                    Authorization: 'Bearer ' + window.token,
                    Accept: 'application/json'
                },

                success: function (response) {
                    if (response.status === false) {
                        showAlert(response.message || 'Unable to regenerate question.');
                        return;
                    }

                    showAlert(response.message || 'Question regenerated successfully.', 'success');

                    loadGeneration(function () {
                        const updatedCard = $(
                            `.question-card[data-question-id="${questionId}"]`
                        );

                        if (updatedCard.length) {
                            $('html, body').animate({
                                scrollTop: updatedCard.offset().top - 100
                            }, 600);

                            updatedCard.addClass('regenerated');

                            setTimeout(function () {
                                updatedCard.removeClass('regenerated');
                            }, 3000);
                        }
                    });
                },

                error: function (xhr) {
                    showAlert(getErrorMessage(xhr));
                },

                complete: function () {
                    button.prop('disabled', false).html(
                        '<i class="bi bi-arrow-repeat me-1"></i> Regenerate'
                    );
                }
            });

        }, 'Regenerate');
    });

    // ---------- Approve ----------
    $('#approveQuiz').on('click', function () {
        if (!currentGeneration) {
            return;
        }

        const button = $('#approveQuiz');

        confirmBox('Approve this quiz and save the selected questions?', function () {

            button.prop('disabled', true).text('Approving...');

            $.ajax({
                url: apiUrl + '/approve',
                method: 'POST',
                headers: {
                    Authorization: 'Bearer ' + window.token,
                    Accept: 'application/json'
                },

                success: function (response) {
                    if (response.status === false) {
                        showAlert(response.message || 'Unable to approve quiz.');
                        button.prop('disabled', false).text('Approve Quiz');
                        return;
                    }

                    showAlert(response.message || 'Quiz approved successfully.', 'success');

                    setTimeout(function () {
                        window.location.href = '/teacher/quizzes';
                    }, 1200);
                },

                error: function (xhr) {
                    showAlert(getErrorMessage(xhr));
                    button.prop('disabled', false).text('Approve Quiz');
                }
            });

        }, 'Approve');
    });

    loadGeneration();
});
</script>
@endpush
