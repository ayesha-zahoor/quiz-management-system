/* =====================================================================
   public/js/answer-review.js
   Shows every question with the correct answer, the student's answer and
   (when the API sends one) an explanation. Filter tabs: All / Incorrect / Skipped / Correct.

   const review = AnswerReview.mount({ tabs: HTMLElement, list: HTMLElement });
   const counts = review.set(questions);        // -> { correct, wrong, skipped }

   A question: { question_text, image_url?, marks_per_question | marks, explanation?, is_correct?,
                 options: [{ option_text, image_url?, is_correct, is_selected }] }
   Needs student.js (Student.esc, safeUrl, plural) and css/answer-review.css.
   ===================================================================== */
(function () {
    'use strict';

    const S = window.Student;
    const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

    const NOTES = {
        correct: 'You answered this question correctly.',
        wrong: 'Your answer was incorrect. The correct answer is highlighted in green.',
        skipped: 'You did not answer this question. The correct answer is highlighted in green.'
    };

    const PILLS = {
        correct: '<span class="st-pill passed">Correct</span>',
        wrong: '<span class="st-pill failed">Incorrect</span>',
        skipped: '<span class="st-pill">Skipped</span>'
    };

    const TABS = [['all', 'All'], ['wrong', 'Incorrect'], ['skipped', 'Skipped'], ['correct', 'Correct']];

    function statusOf(q) {
        const options = q.options || [];
        const ok = q.is_correct != null ? !!q.is_correct : options.some(function (o) { return o.is_correct && o.is_selected; });

        if (ok) return 'correct';
        return options.some(function (o) { return o.is_selected; }) ? 'wrong' : 'skipped';
    }

    function optionHtml(o, i) {
        let css = '', tag = '';

        if (o.is_correct && o.is_selected) { css = 'correct'; tag = 'Your answer, correct'; }
        else if (o.is_correct) { css = 'correct'; tag = 'Correct answer'; }
        else if (o.is_selected) { css = 'wrong'; tag = 'Your answer'; }

        const img = S.safeUrl(o.image_url);

        return '<div class="rv-opt ' + css + '">' +
            '<span class="rv-letter">' + (LETTERS[i] || (i + 1)) + '</span>' +
            '<div class="rv-opt-body"><div>' + S.esc(o.option_text) + '</div>' +
            (img ? '<img class="rv-opt-img" src="' + S.esc(img) + '" alt="" loading="lazy">' : '') + '</div>' +
            (tag ? '<span class="rv-tag">' + tag + '</span>' : '') +
            '</div>';
    }

    function questionHtml(q, n) {
        const img = S.safeUrl(q.image_url);
        const marks = Number(q.marks_per_question != null ? q.marks_per_question : q.marks) || 0;

        return '<article class="st-card rv-q ' + q.status + '">' +
            '<div class="rv-q-head"><h3>Question ' + n + '</h3>' + PILLS[q.status] + '<small>' + S.plural(marks, 'mark') + '</small></div>' +
            '<div class="rv-text">' + S.esc(q.question_text) + '</div>' +
            (img ? '<img class="rv-img" src="' + S.esc(img) + '" alt="Question image" loading="lazy">' : '') +
            '<div>' + (q.options || []).map(optionHtml).join('') + '</div>' +
            '<div class="rv-note">' + NOTES[q.status] + '</div>' +
            (q.explanation ? '<div class="rv-explain"><b><i class="bi bi-lightbulb" aria-hidden="true"></i>Explanation</b><p>' + S.esc(q.explanation) + '</p></div>' : '') +
            '</article>';
    }

    function mount(els) {
        let items = [];
        let tab = 'all';

        const count = function (key) {
            return key === 'all' ? items.length : items.filter(function (q) { return q.status === key; }).length;
        };

        function drawTabs() {
            els.tabs.innerHTML = TABS.filter(function (t) { return t[0] === 'all' || count(t[0]) > 0; }).map(function (t) {
                return '<button type="button" class="rv-tab' + (tab === t[0] ? ' active' : '') + '" data-tab="' + t[0] + '" aria-pressed="' + (tab === t[0]) + '">' +
                    t[1] + '<b>' + count(t[0]) + '</b></button>';
            }).join('');
        }

        function drawList() {
            // Numbers stay the same when filtering: Question 7 is always Question 7
            els.list.innerHTML = items.map(function (q, i) { return tab === 'all' || q.status === tab ? questionHtml(q, i + 1) : ''; }).join('');
        }

        els.tabs.addEventListener('click', function (event) {
            const button = event.target.closest('[data-tab]');
            if (!button) return;

            tab = button.dataset.tab;
            drawTabs();
            drawList();
        });

        return {
            set: function (questions) {
                items = (Array.isArray(questions) ? questions : []).map(function (q) { return Object.assign({}, q, { status: statusOf(q) }); });
                tab = 'all';
                drawTabs();
                drawList();

                return { correct: count('correct'), wrong: count('wrong'), skipped: count('skipped') };
            }
        };
    }

    window.AnswerReview = { mount: mount };
})();