{{-- resources/views/student/result-quiz.blade.php --}}
@extends('layouts.student')

@section('title', 'Quiz result')

@section('content')
<div class="student-content">
    <div class="st-page">

        <a class="st-back" href="{{ url('/student/results') }}"><i class="bi bi-arrow-left"></i> My results</a>

        <div class="st-alert" id="rvAlert" hidden>
            <i class="bi bi-exclamation-circle fs-5"></i>
            <span id="rvAlertText"></span>
            <button type="button" id="rvReload">Reload</button>
        </div>

        <x-result-card id="resultCard">
            <div class="rc-row">
                <a class="st-btn primary" href="{{ url('/student/review-answers/' . $quiz->id) }}"><i class="bi bi-card-checklist"></i>Review answers</a>
                <button type="button" class="st-btn" id="rvTryAgain" hidden><i class="bi bi-arrow-repeat"></i>Try again</button>
            </div>
            <div class="rc-row rc-row-links">
                <a class="st-btn" href="{{ url('/student/results') }}"><i class="bi bi-graph-up-arrow"></i>All my results</a>
                <a class="st-btn" href="{{ url('/student/quizzes') }}"><i class="bi bi-journal-check"></i>Browse quizzes</a>
            </div>
        </x-result-card>

        <p class="text-center text-secondary small mt-3 mb-0" id="rvAttempts"></p>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const S = window.Student;
    const QUIZ = { id: @json($quiz->id), title: @json($quiz->title ?? 'Quiz result') };

    const $ = (id) => document.getElementById(id);
    const root = $('resultCard');

    function showError(message, canReload) {
        root.hidden = true;
        $('rvAlertText').textContent = message;
        $('rvReload').hidden = !canReload;
        $('rvAlert').hidden = false;
    }

    // "2 of 3 attempts used" and the Try again button. max = used + remaining, so nothing is hardcoded.
    function showAttempts(quizzes) {
        const row = quizzes.find(function (q) { return Number(q.id) === QUIZ.id; });
        if (!row) return;

        const used = Number(row.attempts_used) || 0;
        const left = Math.max(0, Number(row.attempts_remaining) || 0);
        const max = used + left;

        $('rvAttempts').textContent = left > 0
            ? used + ' of ' + max + ' attempts used. ' + S.plural(left, 'attempt') + ' remaining.'
            : 'You have used all ' + max + ' attempts for this quiz.';

        $('rvTryAgain').hidden = !(left > 0 && Perm.can('take_quizzes'));
    }

    async function load() {
        $('rvAlert').hidden = true;
        root.hidden = false;

        try {
            const results = await Promise.all([
                S.api('GET', '/api/student/result-quiz/' + QUIZ.id),
                S.boot().catch(function () { return {}; })     // student + institute for the card
            ]);

            const boot = results[1] || {};

            ResultCard.render(root, results[0].data || {}, {
                student: boot.student, institute: boot.institute, quizTitle: QUIZ.title
            });

            showAttempts(boot.quizzes || []);
        } catch (error) {
            showError(error.message || 'Could not load the result.', true);
        }
    }

    $('rvTryAgain').addEventListener('click', async function () {
        const button = this, label = button.innerHTML;

        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Opening...';

        try {
            await S.startQuiz(QUIZ.id);
        } catch (error) {
            button.disabled = false;
            button.innerHTML = label;
            QuizDialog.alert({ type: 'error', title: 'Could not start another attempt', message: error.message });
        }
    });

    $('rvReload').addEventListener('click', load);

    Perm.gate('view_own_results', load, function () {
        showError('You do not have permission to view results.', false);
    });
})();
</script>
@endpush