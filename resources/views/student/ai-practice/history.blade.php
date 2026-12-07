@extends('layouts.student')

@section('title', 'My Practice Questions')

@section('content')
<div class="student-content">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1">My Practice Questions</h3>
            <p class="text-secondary mb-0">All your AI practice quizzes and results in one place.</p>
        </div>
        <a href="/student/ai-practice" class="btn btn-institute">
            <i class="bi bi-stars me-2"></i>Create New Practice Quiz
        </a>
    </div>

    <div id="historyList" class="row g-3">
        <div class="col-12 text-secondary">Loading your practice quizzes...</div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .history-card { border: 1px solid var(--border-color); border-radius: 16px; background: var(--surface-color); height: 100%; padding: 20px; }
    .attempt-row { display: flex; justify-content: space-between; align-items: center; gap: 10px;
        padding: 10px 12px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 13px; }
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

    function fmtDate(value) {
        if (!value) return '';
        const d = new Date(value);
        return isNaN(d) ? '' : d.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
    }

    function load() {
        $.ajax({ url: API + '/history', method: 'GET', headers: headers() })
        .done(function (response) {
            const quizzes = response.data || [];

            if (!quizzes.length) {
                $('#historyList').html('<div class="col-12"><div class="card border-0 shadow-sm rounded-4"><div class="card-body text-center p-5"><i class="bi bi-journal-text fs-1 text-secondary"></i><h6 class="fw-bold mt-3">No practice history yet</h6><p class="text-secondary mb-3">Generate a practice quiz to get started.</p><a href="/student/ai-practice" class="btn btn-institute btn-sm">Create Practice Quiz</a></div></div></div>');
                return;
            }

            let html = '';
            quizzes.forEach(function (quiz) {
                const attempts = quiz.attempts || [];

                const rows = attempts.length ? attempts.map(function (a, i) {
                    // Adjust these field names to match your attempts table if needed.
                    const score = a.score ?? a.obtained_marks ?? a.total_score;
                    const when = fmtDate(a.submitted_at || a.completed_at || a.created_at);
                    return `<div class="attempt-row">
                        <div><strong>Attempt ${attempts.length - i}</strong>
                            <span class="text-secondary ms-2">${esc(when)}</span>
                            ${score !== undefined && score !== null ? `<span class="badge ms-2" style="background:var(--primary-soft);color:var(--text-color)">${esc(score)} / ${esc(quiz.total_marks)}</span>` : ''}
                        </div>
                        <a class="btn btn-outline-secondary btn-sm" href="/student/ai-practice/practice-result/${a.id}">View Result</a>
                    </div>`;
                }).join('') : '<div class="text-secondary small">No completed attempts yet.</div>';

                html += `
                <div class="col-lg-6">
                    <div class="history-card">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="badge" style="background:var(--primary-soft);color:var(--text-color)">${esc(quiz.difficulty)}</span>
                            <small class="text-secondary">${quiz.questions_count} questions · ${quiz.total_marks} marks</small>
                        </div>
                        <h6 class="fw-bold mb-3">${esc(quiz.title)}</h6>
                        <div class="d-grid gap-2 mb-3">${rows}</div>
                        <button class="btn btn-institute btn-sm retake-btn" data-id="${quiz.id}">
                            <i class="bi bi-arrow-repeat me-1"></i>Practice Again
                        </button>
                    </div>
                </div>`;
            });

            $('#historyList').html(html);
        })
        .fail(function () {
            $('#historyList').html('<div class="col-12"><div class="alert alert-danger">Could not load your practice history. Please refresh the page.</div></div>');
        });
    }

    $(document).on('click', '.retake-btn', function () {
        const id = $(this).data('id');
        $.ajax({ url: API + '/' + id + '/start', method: 'POST', headers: headers(), data: { retake: 1 } })
        .done(function (r) { window.location.href = '/student/ai-practice/take/' + r.attempt_id; })
        .fail(function (xhr) {
            QuizDialog.alert({ type: 'error', title: 'Unable to start quiz',
                message: xhr.responseJSON?.message || 'Could not start this practice quiz. Please try again.' });
        });
    });

    load();
});
</script>
@endpush