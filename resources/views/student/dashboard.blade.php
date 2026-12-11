{{-- resources/views/student/dashboard.blade.php --}}
@extends('layouts.student')

@section('title', 'Dashboard')

@section('content')
<style>
    .sd { --st-w: 1180px; --ring-track: color-mix(in srgb, var(--text-color) 12%, var(--surface-color)); }
    .sd h2 { margin: 0; font-size: 19px; font-weight: 800; }

    /* ---------- Top: greeting + the next quiz ---------- */
    .sd-top { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: 28px; align-items: stretch; margin-bottom: 22px; }
    .sd-greet { display: flex; flex-direction: column; justify-content: center; gap: 14px; padding: 8px 0; }
    .sd-date { font-size: 15px; font-weight: 600; color: var(--muted-color); }
    .sd-hello { margin: 0; font-size: clamp(36px, 5vw, 56px); font-weight: 800; line-height: 1.04; letter-spacing: -.045em; overflow-wrap: anywhere; }
    .sd-lead { max-width: 34ch; margin: 0; font-size: 18px; line-height: 1.55; color: var(--muted-color); }

    .sd-next { display: flex; flex-direction: column; gap: 18px; padding: 28px; border: 0; background: var(--secondary-color); color: var(--on-secondary); box-shadow: 0 24px 48px -26px color-mix(in srgb, var(--secondary-color) 85%, transparent); }
    .sd-next-head { display: flex; align-items: center; gap: 14px; font-size: 15px; font-weight: 700; opacity: .92; }
    .sd-next-icon { width: 52px; height: 52px; flex: 0 0 auto; display: grid; place-items: center; border-radius: 16px; background: rgba(255, 255, 255, .18); font-size: 24px; }
    .sd-next h2 { font-size: clamp(24px, 2.6vw, 30px); line-height: 1.2; letter-spacing: -.03em; overflow-wrap: anywhere; }
    .sd-next p { margin: 0; font-size: 16px; line-height: 1.55; opacity: .9; }
    .sd-next-meta { display: flex; flex-wrap: wrap; gap: 8px 20px; margin: 0; padding: 0; list-style: none; font-size: 15px; font-weight: 600; }
    .sd-next-meta li { display: inline-flex; align-items: center; gap: 8px; }
    .sd-go { align-self: flex-start; margin-top: auto; min-height: 52px; display: inline-flex; align-items: center; gap: 10px; padding: 0 26px; border: 0; border-radius: 14px; background: var(--on-secondary); color: var(--secondary-color); font-size: 16px; font-weight: 800; transition: transform .2s ease, box-shadow .2s ease; }
    .sd-go:hover:not(:disabled) { color: var(--secondary-color); transform: translateY(-2px); box-shadow: 0 10px 24px -10px rgba(0, 0, 0, .5); }
    .sd-go:disabled { opacity: .7; cursor: wait; }
    .sd-next :focus-visible { outline-color: var(--on-secondary); }

    /* ---------- Tally: four counts in one card ---------- */
    .sd-tally { display: grid; grid-template-columns: repeat(4, 1fr); margin-bottom: 16px; overflow: hidden; }
    .sd-cell { display: block; padding: 22px 24px; color: inherit; transition: background .2s ease; }
    .sd-cell + .sd-cell { border-left: 1px solid var(--border-color); }
    .sd-cell:hover { background: var(--primary-soft); color: inherit; }
    .sd-cell-top { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; font-size: 15px; font-weight: 700; }
    .sd-cell-top .st-icon { width: 38px; height: 38px; border-radius: 12px; font-size: 18px; }
    .sd-num { min-width: 48px; font: 800 46px/1 'Plus Jakarta Sans', sans-serif; letter-spacing: -.04em; }
    .is-loading .sd-num { width: 60px; height: 46px; }
    .sd-cap { margin-top: 8px; font-size: 14px; color: var(--muted-color); }
    .tone-grey { background: var(--border-color); color: var(--text-color); }
    .tone-done { background: color-mix(in srgb, var(--primary-color) 24%, var(--surface-color)); }
    .tone-open { background: color-mix(in srgb, var(--accent-color) 22%, var(--surface-color)); color: color-mix(in srgb, var(--accent-color) 65%, #000); }

    /* ---------- Progress ring + milestones ---------- */
    .sd-row { display: grid; grid-template-columns: 1.25fr 1fr; gap: 16px; margin-bottom: 16px; }
    .sd-progress { display: flex; align-items: center; flex-wrap: wrap; gap: 34px; padding: 30px; }
    .sd-ring { position: relative; width: 220px; height: 220px; flex: 0 0 auto; }
    .sd-ring svg { width: 100%; height: 100%; transform: rotate(-90deg); }
    .sd-ring circle { fill: none; stroke-width: 14; }
    .sd-ring .track { stroke: var(--ring-track); }
    .sd-ring .done { stroke: var(--primary-color); stroke-linecap: round; transition: stroke-dasharray 1s cubic-bezier(.2, .7, .2, 1); }
    .sd-ring-center { position: absolute; inset: 0; display: grid; place-content: center; text-align: center; }
    .sd-ring-value { display: flex; align-items: baseline; justify-content: center; font: 800 60px/1 'Plus Jakarta Sans', sans-serif; letter-spacing: -.05em; }
    .sd-ring-value small { margin-left: 3px; font-size: 26px; letter-spacing: 0; color: var(--muted-color); }
    .sd-ring-label { margin-top: 6px; font-size: 15px; font-weight: 600; color: var(--muted-color); }

    .sd-legend { flex: 1 1 230px; min-width: 210px; }
    .sd-legend p { margin: 6px 0 16px; font-size: 16px; line-height: 1.5; color: var(--muted-color); }
    .sd-legend ul { margin: 0; padding: 0; list-style: none; }
    .sd-legend li { display: flex; align-items: center; gap: 12px; padding: 12px 0; border-top: 1px solid var(--border-color); font-size: 16px; font-weight: 600; }
    .sd-legend li i { width: 12px; height: 12px; flex: 0 0 auto; border-radius: 50%; }
    .sd-legend li b { margin-left: auto; font: 800 20px 'Plus Jakarta Sans', sans-serif; }

    .sd-miles { padding: 28px; }
    .sd-miles > p { margin: 6px 0 18px; font-size: 15px; color: var(--muted-color); }
    .sd-badges { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 0; padding: 0; list-style: none; }
    .sd-badge { display: flex; align-items: center; gap: 12px; padding: 14px; border: 1px solid var(--border-color); border-radius: 16px; }
    .sd-badge.on { border-color: color-mix(in srgb, var(--primary-color) 45%, var(--border-color)); background: var(--primary-soft); }
    .sd-badge-ico { width: 44px; height: 44px; flex: 0 0 auto; display: grid; place-items: center; border-radius: 14px; background: var(--border-color); color: var(--muted-color); font-size: 20px; }
    .sd-badge.on .sd-badge-ico { background: var(--primary-color); color: var(--on-primary); }
    .sd-badge b { display: block; font-size: 15px; line-height: 1.25; }
    .sd-badge small { display: block; margin-top: 2px; font-size: 13px; line-height: 1.35; color: var(--muted-color); }
    .sd-badge.on small { color: var(--secondary-color); font-weight: 700; }

    /* ---------- More quizzes ---------- */
    .sd-more { padding: 24px 24px 20px; }
    .sd-more-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
    .sd-more-head a { font-weight: 700; color: var(--secondary-color); }
    .sd-more-head a:hover { text-decoration: underline; }

    body[data-style="junior"] .sd-lead { font-size: 21px; }
    body[data-style="junior"] .sd-num { font-size: 54px; }
    body[data-style="junior"] .sd-go { min-height: 60px; font-size: 18px; border-radius: 18px; }

    @media (max-width: 1000px) {
        .sd-top, .sd-row { grid-template-columns: 1fr; }
        .sd-tally { grid-template-columns: 1fr 1fr; }
        .sd-cell:nth-child(3) { border-left: 0; }
        .sd-cell:nth-child(n+3) { border-top: 1px solid var(--border-color); }
    }
    @media (max-width: 560px) {
        .sd-progress { padding: 22px; gap: 22px; justify-content: center; }
        .sd-badges { grid-template-columns: 1fr; }
        .sd-next { padding: 22px; }
        .sd-go { width: 100%; justify-content: center; }
    }
</style>

<div class="student-content">
    <div class="st-page sd is-loading" id="sd" aria-busy="true">

        <div class="visually-hidden" id="sdStatus" role="status" aria-live="polite"></div>

        <div class="st-alert" id="sdAlert" role="alert" hidden>
            <i class="bi bi-exclamation-circle fs-5" aria-hidden="true"></i>
            <span id="sdAlertText"></span>
            <button type="button" id="sdRetry">Try again</button>
        </div>

        {{-- Greeting and the one thing to do next --}}
        <header class="sd-top">
            <div class="sd-greet">
                <div class="sd-date" id="sdDate"></div>
                <h1 class="sd-hello"><span id="sdGreeting">Welcome</span><span id="sdName"></span></h1>
                <p class="sd-lead" id="sdLead">Loading your numbers...</p>
            </div>

            <section class="st-card sd-next" aria-labelledby="nextTitle">
                <div class="sd-next-head"><span class="sd-next-icon"><i class="bi bi-lightning-charge" id="nextIcon" aria-hidden="true"></i></span><span id="nextKicker">Next up</span></div>
                <div>
                    <h2 id="nextTitle">Checking your quizzes</h2>
                    <p id="nextText">One moment while we load your activity.</p>
                </div>
                <ul class="sd-next-meta" id="nextMeta" hidden></ul>
                <a class="sd-go" id="nextBtn" href="{{ url('/student/quizzes') }}"><i class="bi bi-play-fill" aria-hidden="true"></i><span id="nextLabel">Open my quizzes</span></a>
            </section>
        </header>

        {{-- Counts (each one opens the page where you can act on it) --}}
        <section class="st-card sd-tally" aria-label="Quiz summary">
            <a class="sd-cell" href="{{ url('/student/quizzes') }}" data-permission="view_quizzes">
                <div class="sd-cell-top"><span class="st-icon"><i class="bi bi-journal-check" aria-hidden="true"></i></span>Available</div>
                <div class="sd-num st-skel" id="kAvailable">0</div>
                <div class="sd-cap">Quizzes ready for you</div>
            </a>
            <a class="sd-cell" href="{{ url('/student/results') }}" data-permission="view_own_results">
                <div class="sd-cell-top"><span class="st-icon tone-grey"><i class="bi bi-collection" aria-hidden="true"></i></span>Attempts</div>
                <div class="sd-num st-skel" id="kTotal">0</div>
                <div class="sd-cap">Every quiz you have started</div>
            </a>
            <a class="sd-cell" href="{{ url('/student/results') }}" data-permission="view_own_results">
                <div class="sd-cell-top"><span class="st-icon tone-done"><i class="bi bi-check2-circle" aria-hidden="true"></i></span>Completed</div>
                <div class="sd-num st-skel" id="kDone">0</div>
                <div class="sd-cap">Submitted and scored</div>
            </a>
            <a class="sd-cell" href="{{ url('/student/quizzes') }}" data-permission="view_quizzes">
                <div class="sd-cell-top"><span class="st-icon tone-open"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>In progress</div>
                <div class="sd-num st-skel" id="kOpen">0</div>
                <div class="sd-cap">Waiting to be finished</div>
            </a>
        </section>

        <div class="sd-row">
            <section class="st-card sd-progress" aria-labelledby="progTitle">
                <div class="sd-ring" id="sdRing" role="img" aria-label="Score progress">
                    <svg viewBox="0 0 120 120" aria-hidden="true">
                        <circle class="track" cx="60" cy="60" r="52"/>
                        <circle class="done" id="sdArc" cx="60" cy="60" r="52" stroke-dasharray="0 327"/>
                    </svg>
                    <div class="sd-ring-center" aria-hidden="true">
                        <div class="sd-ring-value"><span id="sdPct">0</span><small>%</small></div>
                        <div class="sd-ring-label">score earned</div>
                    </div>
                </div>

                <div class="sd-legend">
                    <h2 id="progTitle">Your progress</h2>
                    <p id="sdSummary">Loading your numbers...</p>
                    <ul>
                        <li><i style="background:var(--primary-color)" aria-hidden="true"></i>Marks earned<b id="lEarned">0</b></li>
                        <li><i style="background:var(--ring-track)" aria-hidden="true"></i>Marks not earned<b id="lMissed">0</b></li>
                        <li><i style="background:var(--accent-color)" aria-hidden="true"></i>Quizzes in progress<b id="lOpen">0</b></li>
                    </ul>
                </div>
            </section>

            <section class="st-card sd-miles" aria-labelledby="milesTitle">
                <h2 id="milesTitle">Milestones</h2>
                <p id="milesSub">Your achievements will appear here.</p>
                <ul class="sd-badges" id="sdBadges"></ul>
            </section>
        </div>

        {{-- Only when more than one quiz is waiting --}}
        <section class="st-card sd-more" id="sdMore" aria-labelledby="moreTitle" hidden>
            <div class="sd-more-head">
                <h2 id="moreTitle">More quizzes waiting</h2>
                <a href="{{ url('/student/quizzes') }}" data-permission="view_quizzes">See all quizzes</a>
            </div>
            <div class="st-list" id="sdMoreList"></div>
        </section>

    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const S = window.Student;
    const $ = (id) => document.getElementById(id);
    const CIRC = 2 * Math.PI * 52;
    const URL_QUIZZES = @json(url('/student/quizzes'));
    const URL_RESULTS = @json(url('/student/results'));

    let data = null;            // the dashboard numbers
    let quizzes;                // undefined = still loading, null = could not load, array = ready
    let canTake = null;         // null = permission not known yet

    const hour = new Date().getHours();
    $('sdGreeting').textContent = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';
    $('sdDate').textContent = new Date().toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric' });

    const num = (v) => Number(v) || 0;
    const kindOf = (q) => q.attempt_status === 'in_progress' ? 'in_progress' : q.attempt_status === 'completed' ? 'completed' : 'todo';


    /* ---------- Numbers, ring, lead sentence ---------- */

    function performance(pct, has) {
        if (!has) return 'Finish a quiz and your score will appear here.';
        if (pct >= 90) return 'Outstanding work. Keep it up.';
        if (pct >= 75) return 'Great results. You are well on track.';
        if (pct >= 50) return 'Good progress. A few more quizzes will lift your average.';
        return 'Every quiz is practice. Review your answers and try again.';
    }

    function leadText(d) {
        const open = num(d.in_progress_attempts), available = num(d.available_quizzes);

        if (open > 0) return 'You have ' + S.plural(open, 'unfinished quiz', 'unfinished quizzes') + '. Pick up where you left off.';
        if (available > 0) return S.plural(available, 'quiz', 'quizzes') + (available === 1 ? ' is' : ' are') + ' ready for you.';
        if (num(d.total_attempts) > 0) return 'You are all caught up. Nice work.';
        return 'No quizzes yet. New ones from your teachers will appear here.';
    }

    function renderBadges(d) {
        const done = num(d.completed_attempts), pct = num(d.score_percentage);
        const list = [
            { icon: 'bi-flag-fill', title: 'First step', on: done >= 1, hint: 'Finish your first quiz' },
            { icon: 'bi-fire', title: 'On a roll', on: done >= 5, hint: S.plural(Math.max(0, 5 - done), 'more quiz', 'more quizzes') + ' to finish' },
            { icon: 'bi-lightbulb-fill', title: 'Sharp mind', on: done >= 1 && pct >= 80, hint: 'Reach an 80% average' },
            { icon: 'bi-trophy-fill', title: 'Top performer', on: done >= 1 && pct >= 90, hint: 'Reach a 90% average' }
        ];

        $('milesSub').textContent = list.filter(function (b) { return b.on; }).length + ' of ' + list.length + ' unlocked';
        $('sdBadges').innerHTML = list.map(function (b) {
            return '<li class="sd-badge ' + (b.on ? 'on' : '') + '"><span class="sd-badge-ico"><i class="bi ' + (b.on ? b.icon : 'bi-lock-fill') + '" aria-hidden="true"></i></span>' +
                '<div><b>' + b.title + '</b><small>' + (b.on ? 'Unlocked' : 'Locked. ' + S.esc(b.hint)) + '</small></div></li>';
        }).join('');
    }

    function renderNumbers(d) {
        $('sd').classList.remove('is-loading');
        $('sd').setAttribute('aria-busy', 'false');

        S.countUp($('kAvailable'), d.available_quizzes);
        S.countUp($('kTotal'), d.total_attempts);
        S.countUp($('kDone'), d.completed_attempts);
        S.countUp($('kOpen'), d.in_progress_attempts);

        const earned = num(d.earned_marks), possible = num(d.possible_marks);
        const pct = Math.min(100, Math.max(0, num(d.score_percentage)));
        const shown = Number.isInteger(pct) ? String(pct) : pct.toFixed(1);

        $('lEarned').textContent = earned;
        $('lMissed').textContent = Math.max(0, possible - earned);
        $('lOpen').textContent = num(d.in_progress_attempts);

        S.countUp($('sdPct'), pct, Number.isInteger(pct) ? 0 : 1);
        $('sdSummary').textContent = possible > 0 ? 'You earned ' + earned + ' out of ' + possible + ' marks. ' + performance(pct, true) : performance(pct, false);
        $('sdRing').setAttribute('aria-label', possible > 0 ? 'Score ' + shown + ' percent. ' + earned + ' of ' + possible + ' marks earned.' : 'No score yet.');

        requestAnimationFrame(function () { $('sdArc').setAttribute('stroke-dasharray', (CIRC * pct / 100) + ' ' + CIRC); });

        $('sdLead').textContent = leadText(d);
        renderBadges(d);
        $('sdStatus').textContent = 'Dashboard loaded. ' + leadText(d);
    }


    /* ---------- The next quiz (needs the quiz list and the permission) ---------- */

    function setNext(o) {
        $('nextIcon').className = 'bi ' + o.icon;
        $('nextKicker').textContent = o.kicker;
        $('nextTitle').textContent = o.title;
        $('nextText').textContent = o.text || '';
        $('nextText').hidden = !o.text;
        $('nextLabel').textContent = o.label;
        $('nextBtn').href = o.url;

        if (o.quizId) $('nextBtn').dataset.start = o.quizId; else delete $('nextBtn').dataset.start;

        const meta = $('nextMeta');
        meta.hidden = !o.meta || !o.meta.length;
        meta.innerHTML = (o.meta || []).map(function (m) { return '<li><i class="bi ' + m[0] + '" aria-hidden="true"></i>' + S.esc(m[1]) + '</li>'; }).join('');
    }

    function moreRow(q) {
        const open = kindOf(q) === 'in_progress';

        return '<article class="st-row ' + (open ? 'progress' : 'todo') + '">' +
            '<div class="st-icon"><i class="bi ' + S.subjectIcon(q.subject_name) + '" aria-hidden="true"></i></div>' +
            '<div><h3 class="st-row-title">' + S.esc(q.title) + '</h3><div class="st-row-sub">' + S.esc([q.subject_name, q.class_name].filter(Boolean).join(', ') || 'Quiz') + '</div></div>' +
            '<div class="st-meta"><span><i class="bi bi-clock" aria-hidden="true"></i> ' + num(q.time_limit_minutes) + ' minutes</span></div>' +
            '<span class="st-pill ' + (open ? 'progress' : 'todo') + '">' + (open ? 'In progress' : 'Ready to begin') + '</span>' +
            (canTake ? '<button type="button" class="st-btn primary sm" data-start="' + num(q.id) + '"><i class="bi bi-play-fill" aria-hidden="true"></i>' + (open ? 'Continue' : 'Start') + '</button>' : '') +
            '</article>';
    }

    function renderQuizParts() {
        if (!data || quizzes === undefined || canTake === null) return;     // wait until everything is known

        const pending = Array.isArray(quizzes)
            ? quizzes.filter(function (q) { return kindOf(q) !== 'completed'; })
                     .sort(function (a, b) { return (kindOf(a) === 'in_progress' ? 0 : 1) - (kindOf(b) === 'in_progress' ? 0 : 1); })
            : [];

        if (quizzes === null) {                                              // quiz list not available for this account
            setNext({ icon: 'bi-journal-check', kicker: 'Your quizzes', title: 'Open your quizzes', text: 'See what your teachers have assigned.', label: 'My quizzes', url: URL_QUIZZES });
        } else if (pending.length) {
            const q = pending[0], open = kindOf(q) === 'in_progress';

            setNext({
                icon: S.subjectIcon(q.subject_name), kicker: open ? 'Continue where you left off' : 'Next up', title: q.title,
                label: open ? 'Continue quiz' : 'Start quiz', url: URL_QUIZZES, quizId: canTake ? q.id : null,
                meta: [['bi-book', q.subject_name || 'General'], ['bi-clock', num(q.time_limit_minutes) + ' minutes'], ['bi-award', S.plural(num(q.total_marks), 'mark')]]
            });
        } else if (num(data.completed_attempts) > 0) {
            setNext({ icon: 'bi-patch-check', kicker: 'All done', title: 'You are all caught up', text: 'No pending quizzes right now. Review your results while you wait for new ones.', label: 'View my results', url: URL_RESULTS });
        } else {
            setNext({ icon: 'bi-hourglass', kicker: 'Nothing yet', title: 'Your first quiz is coming', text: 'New quizzes from your teachers will appear here.', label: 'My quizzes', url: URL_QUIZZES });
        }

        const rest = pending.slice(1, 5);
        $('sdMore').hidden = !rest.length;
        $('sdMoreList').innerHTML = rest.map(moreRow).join('');
    }


    /* ---------- Loading ---------- */

    async function load() {
        $('sd').classList.add('is-loading');
        $('sd').setAttribute('aria-busy', 'true');
        $('sdAlert').hidden = true;

        try {
            const results = await Promise.all([
                S.api('GET', '/api/student/dashboard'),
                S.boot().catch(function () { return null; })          // student name + quiz list (shared call, no extra request)
            ]);

            data = results[0].data || {};
            const boot = results[1];

            if (boot && boot.student && boot.student.name) $('sdName').textContent = ', ' + String(boot.student.name).trim().split(/\s+/)[0];
            quizzes = boot ? boot.quizzes : null;

            renderNumbers(data);
            renderQuizParts();
        } catch (error) {
            $('sd').classList.remove('is-loading');
            $('sd').setAttribute('aria-busy', 'false');
            $('sdAlertText').textContent = error.message;
            $('sdAlert').hidden = false;
            $('sdLead').textContent = 'We could not load your activity.';
            $('nextTitle').textContent = 'Could not load your activity';
            $('nextText').textContent = 'You can still open your quizzes from here.';
            $('nextText').hidden = false;
            $('sdSummary').textContent = 'Progress is unavailable right now.';
        }
    }

    // Start / continue from the big card or the list
    $('sd').addEventListener('click', async function (event) {
        const button = event.target.closest('[data-start]');
        if (!button) return;

        event.preventDefault();
        if (button.dataset.busy) return;                       // ignore double clicks

        const original = button.innerHTML;
        button.dataset.busy = '1';
        button.disabled = true;
        button.textContent = 'Opening...';

        try {
            await S.startQuiz(button.dataset.start);
        } catch (error) {
            delete button.dataset.busy;
            button.disabled = false;
            button.innerHTML = original;
            QuizDialog.alert({ type: 'error', title: 'Could not open this quiz', message: error.message });
        }
    });

    $('sdRetry').addEventListener('click', load);

    Perm.gate('take_quizzes',
        function () { canTake = true; renderQuizParts(); },
        function () { canTake = false; renderQuizParts(); });

    load();
})();
</script>
@endpush