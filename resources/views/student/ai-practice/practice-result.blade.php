
@extends('layouts.student')

@section('title', 'Practice Result')

@section('content')
<div class="student-content">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Practice Result</h3>
            <p class="text-secondary mb-0">Review your answers and learn from mistakes.</p>
        </div>
        <a href="/student/ai-practice" class="btn btn-institute">
            <i class="bi bi-arrow-left me-1"></i>My Practice Quizzes
        </a>
    </div>

    <div id="resultLoading" class="text-secondary">Loading result...</div>
    <div id="resultContent" class="d-none">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold" id="quizTitle"></h5>
                <div class="row g-3 mt-2">
                    <div class="col-6 col-md-4">
                        <div class="p-3 rounded-3" style="background:var(--primary-soft)">
                            <small class="text-secondary">Score</small>
                            <h3 class="fw-bold mb-0" id="score"></h3>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="p-3 rounded-3" style="background:var(--primary-soft)">
                            <small class="text-secondary">Percentage</small>
                            <h3 class="fw-bold mb-0" id="percentage"></h3>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="p-3 rounded-3" style="background:var(--primary-soft)">
                            <small class="text-secondary">Correct answers</small>
                            <h3 class="fw-bold mb-0" id="correctCount"></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <h5 class="fw-bold mb-3">Answer Review</h5>
        <div id="reviewQuestions"></div>
    </div>

    <div id="resultError" class="alert alert-danger d-none"></div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const attemptId = @json($attemptId);
    const API = '/api/student/ai-practice/attempts/' + attemptId + '/result';

    const token = localStorage.getItem('api_token') ||
        localStorage.getItem('token') ||
        localStorage.getItem('auth_token') ||
        localStorage.getItem('access_token');

    function escapeHtml(value) {
        return $('<div>').text(value ?? '').html();
    }

    $.ajax({
        url: API,
        method: 'GET',
        headers: {
            Authorization: 'Bearer ' + token,
            Accept: 'application/json'
        }
    }).done(function (response) {
        const data = response.data;
        const questions = data.questions || [];
        const correctCount = questions.filter(q =>
            q.options.some(o => o.is_correct && o.is_selected)
        ).length;

        $('#quizTitle').text(data.quiz_title);
        $('#score').text(data.score + ' / ' + data.total_marks);
        $('#percentage').text(data.percentage + '%');
        $('#correctCount').text(correctCount + ' / ' + questions.length);

        let html = '';

        questions.forEach(function (question, index) {
            html += `
                <div class="card border-0 shadow-sm rounded-4 mb-3">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between gap-2 mb-3">
                            <strong>Question ${index + 1}</strong>
                            <span class="small text-secondary">${question.marks} marks</span>
                        </div>
                        <h6 class="fw-semibold mb-3">${escapeHtml(question.question_text)}</h6>
                        <div class="d-grid gap-2">
                            ${question.options.map(option => {
                                let style = 'border:1px solid var(--border-color);';
                                let label = '';

                                if (option.is_correct) {
                                    style = 'border:1px solid #198754;background:#eaf7ef;';
                                    label = '<span class="badge bg-success ms-auto">Correct answer</span>';
                                } else if (option.is_selected) {
                                    style = 'border:1px solid #dc3545;background:#fff0f0;';
                                    label = '<span class="badge bg-danger ms-auto">Your answer</span>';
                                }

                                return `
                                    <div class="rounded-3 p-3 d-flex align-items-center gap-2"
                                         style="${style}">
                                        <span>${escapeHtml(option.option_text)}</span>
                                        ${label}
                                    </div>`;
                            }).join('')}
                        </div>
                        <div class="mt-3 p-3 rounded-3" style="background:var(--primary-soft)">
                            <strong><i class="bi bi-lightbulb me-1"></i>Explanation</strong>
                            <p class="mb-0 mt-1">${escapeHtml(question.explanation)}</p>
                        </div>
                    </div>
                </div>`;
        });

        $('#reviewQuestions').html(html);
        $('#resultLoading').addClass('d-none');
        $('#resultContent').removeClass('d-none');
    }).fail(function (xhr) {
        $('#resultLoading').addClass('d-none');
        $('#resultError').removeClass('d-none')
            .text(xhr.responseJSON?.message || 'Unable to load this result.');
    });
});
</script>
@endpush
