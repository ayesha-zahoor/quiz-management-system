
@extends('layouts.student')

@section('title', 'Review Answers')

@section('content')
<style>
    .review-wrap { max-width: 900px; margin: auto; }
    .review-header { margin-bottom: 24px; }
    .review-title { font-size: 30px; font-weight: 800; margin-bottom: 6px; }
    .review-subtitle { color: var(--muted-color); }

    .review-summary {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        padding: 20px;
        margin-bottom: 22px;
        background: var(--surface-color);
        border: 1px solid var(--border-color);
        border-radius: 16px;
    }

    .summary-item { min-width: 110px; }
    .summary-item b { display: block; font-size: 22px; font-weight: 800; }
    .summary-item span { color: var(--muted-color); font-size: 12px; }

    .review-question {
        padding: 22px;
        margin-bottom: 18px;
        background: var(--surface-color);
        border: 1px solid var(--border-color);
        border-radius: 16px;
    }

    .question-heading {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }

    .question-heading h3 { font-size: 16px; font-weight: 800; margin: 0; }
    .question-marks { color: var(--muted-color); font-size: 12px; white-space: nowrap; }

    .question-text { font-size: 16px; font-weight: 600; line-height: 1.7; }
    .question-image { display: block; max-width: 100%; max-height: 260px; object-fit: contain; margin: 12px 0; border-radius: 10px; }

    .review-option {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        margin-top: 9px;
        border: 1px solid var(--border-color);
        border-radius: 11px;
        background: var(--background-color);
    }

    .review-option.correct {
        border-color: #16a34a;
        background: #dcfce7;
        color: #166534;
    }

    .review-option.incorrect {
        border-color: #dc2626;
        background: #fee2e2;
        color: #991b1b;
    }

    .option-letter {
        width: 28px;
        height: 28px;
        flex: 0 0 28px;
        display: grid;
        place-items: center;
        border-radius: 8px;
        background: rgba(0,0,0,.07);
        font-weight: 800;
    }

    .option-content { flex: 1; min-width: 0; }
    .option-image { display: block; max-width: 130px; max-height: 100px; object-fit: contain; margin-top: 8px; }

    .option-status { font-size: 12px; font-weight: 800; white-space: nowrap; }

    .question-feedback {
        margin-top: 13px;
        font-size: 13px;
        font-weight: 700;
    }

    .question-feedback.correct { color: #15803d; }
    .question-feedback.incorrect { color: #b91c1c; }

    .review-error {
        padding: 18px;
        border: 1px solid #fecaca;
        border-radius: 12px;
        background: #fef2f2;
        color: #b91c1c;
    }

    .review-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 22px; }

    @media (max-width: 600px) {
        .review-question { padding: 16px; }
        .question-heading { flex-direction: column; }
        .option-status { white-space: normal; text-align: right; }
    }
</style>

<div class="student-content">
    <div class="review-wrap">
        <header class="review-header">
            <h1 class="review-title">Review Your Answers</h1>
            <p class="review-subtitle" id="reviewQuizTitle">Loading quiz review...</p>
        </header>

        <div id="reviewError" class="review-error" hidden></div>

        <div id="reviewContent" hidden>
            <div class="review-summary">
                <div class="summary-item">
                    <b id="reviewScore">0</b>
                    <span>Your score</span>
                </div>
                <div class="summary-item">
                    <b id="reviewPercentage">0%</b>
                    <span>Percentage</span>
                </div>
                <div class="summary-item">
                    <b id="reviewCorrect">0</b>
                    <span>Correct answers</span>
                </div>
                <div class="summary-item">
                    <b id="reviewIncorrect">0</b>
                    <span>Incorrect answers</span>
                </div>
            </div>

            <div id="reviewQuestions"></div>

            <div class="review-actions">
                <a class="btn btn-institute px-4 py-2" href="{{ url('/student/results') }}">
                    <i class="bi bi-arrow-left me-2"></i>Back to Results
                </a>
                <a class="btn btn-outline-secondary px-4 py-2" href="{{ url('/student/quizzes') }}">
                    Browse Quizzes
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const quizId = @json($quiz->id);
    const token = localStorage.getItem('api_token');
    const letters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

    const headers = {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
    };

    if (token) {
        headers['Authorization'] = 'Bearer ' + token;
    }

    const byId = id => document.getElementById(id);

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    function safeUrl(url) {
        return /^(https?:)?\/\//i.test(url || '') || /^\//.test(url || '') ? url : '';
    }

    function showError(message) {
        byId('reviewError').textContent = message;
        byId('reviewError').hidden = false;
        byId('reviewContent').hidden = true;
    }

    function renderQuestions(questions) {
        let correctCount = 0;

        const html = questions.map(function (question, questionIndex) {
            const options = question.options || [];
            const isCorrect = Boolean(question.is_correct);

            if (isCorrect) correctCount++;

            const optionHtml = options.map(function (option, optionIndex) {
                let css = '';
                let status = '';

                if (option.is_correct) {
                    css = 'correct';
                    status = 'Correct answer';
                } else if (option.is_selected) {
                    css = 'incorrect';
                    status = 'Your answer';
                }

                const image = safeUrl(option.image_url);

                return `
                    <div class="review-option ${css}">
                        <span class="option-letter">${letters[optionIndex] || (optionIndex + 1)}</span>
                        <div class="option-content">
                            <div>${escapeHtml(option.option_text)}</div>
                            ${image ? `<img class="option-image" src="${escapeHtml(image)}" alt="">` : ''}
                        </div>
                        ${status ? `<span class="option-status">${status}</span>` : ''}
                    </div>
                `;
            }).join('');

            const questionImage = safeUrl(question.image_url);
            const feedbackClass = isCorrect ? 'correct' : 'incorrect';
            const feedbackText = isCorrect
                ? 'You answered this question correctly.'
                : 'Your answer was incorrect. The correct answer is highlighted in green.';

            return `
                <article class="review-question">
                    <div class="question-heading">
                        <h3>Question ${questionIndex + 1}</h3>
                        <span class="question-marks">${escapeHtml(question.marks_per_question)} marks</span>
                    </div>

                    <div class="question-text">${escapeHtml(question.question_text)}</div>

                    ${questionImage ? `<img class="question-image" src="${escapeHtml(questionImage)}" alt="Question image">` : ''}

                    <div>${optionHtml}</div>

                    <div class="question-feedback ${feedbackClass}">
                        ${feedbackText}
                    </div>
                </article>
            `;
        }).join('');

        byId('reviewQuestions').innerHTML = html;

        return correctCount;
    }

    async function loadReview() {
        if (!token) {
            showError('Your session has expired. Please log in again.');
            return;
        }

        try {
            const response = await fetch('/api/student/result-quiz/' + quizId, {
                method: 'GET',
                headers: headers,
                credentials: 'same-origin'
            });

            const json = await response.json().catch(() => ({}));

            if (!response.ok || !json.status) {
                throw new Error(json.message || 'Could not load your answer review.');
            }

            const data = json.data || {};
            const questions = data.questions || [];

            if (!questions.length) {
                throw new Error('No question review is available for this quiz.');
            }

            const correctCount = renderQuestions(questions);
            const incorrectCount = questions.length - correctCount;

            byId('reviewQuizTitle').textContent = data.quiz_title || 'Quiz review';
            byId('reviewScore').textContent = data.score + ' / ' + data.total_marks;
            byId('reviewPercentage').textContent = data.percentage + '%';
            byId('reviewCorrect').textContent = correctCount;
            byId('reviewIncorrect').textContent = incorrectCount;

            byId('reviewContent').hidden = false;
            byId('reviewError').hidden = true;
        } catch (error) {
            showError(error.message || 'Something went wrong while loading your review.');
        }
    }

    Perm.gate('view_own_results', loadReview, function () {
        showError('You do not have permission to review your results.');
    });
})();
</script>
@endpush
