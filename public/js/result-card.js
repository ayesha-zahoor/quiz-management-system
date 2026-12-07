/* =====================================================================
   public/js/result-card.js   (loaded by <x-result-card>)

   ResultCard.render(root, apiData, { student, institute })  -> model
       Fills the hero + card, animates the score, celebrates a pass once.
   ResultCard.celebrate(model, force)
   ResultCard.download(root, 'png' | 'pdf')

   apiData is the existing result API payload:
     score, total_marks, pass_marks, percentage, result ("Passed"/"Failed"),
     quiz_title, questions[{ is_correct, options[{ is_selected }] }]
   Optional (shown only when the API sends them):
     subject_name, class_name, submitted_at, time_taken_seconds,
     attempt_number, attempt_id, quiz_id, reference

   Heavy libraries (confetti, html2canvas, jsPDF) load only when needed.
   ===================================================================== */
(function () {
    'use strict';

    const S = window.Student;
    const CIRC = 2 * Math.PI * 52;

    const VENDOR = {
        confetti: 'https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js',
        html2canvas: 'https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js',
        jspdf: 'https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js'
    };

    const QUOTES = {
        pass: [
            'Small efforts, repeated every day, become big results.',
            'You earned this. Now aim a little higher.',
            'Confidence is built one finished quiz at a time.',
            'Great work today is the start of great work tomorrow.'
        ],
        fail: [
            'Every expert was once a beginner who kept going.',
            'Mistakes are proof that you are trying.',
            'Your next attempt starts with everything you learned today.',
            'Progress matters more than perfection.'
        ]
    };

    const TIPS = [
        'Review the answers you missed.',
        'Practise similar questions with AI Practice.',
        'Try again when you feel ready. You can do this.'
    ];

    const reduceMotion = function () {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    };


    /* ---------------------------------------------------------------
       Helpers
    --------------------------------------------------------------- */

    const loading = {};

    function loadScript(url) {
        if (!loading[url]) {
            loading[url] = new Promise(function (resolve, reject) {
                const tag = document.createElement('script');
                tag.src = url;
                tag.onload = resolve;
                tag.onerror = function () {
                    delete loading[url];
                    reject(new Error('Could not load a required library. Check your connection and try again.'));
                };
                document.head.appendChild(tag);
            });
        }
        return loading[url];
    }

    function rgb(hex) {
        let v = String(hex || '').replace('#', '');
        if (v.length === 3) v = v.split('').map(function (c) { return c + c; }).join('');
        if (!/^[0-9a-f]{6}$/i.test(v)) v = '22a06b';
        return [parseInt(v.substr(0, 2), 16), parseInt(v.substr(2, 2), 16), parseInt(v.substr(4, 2), 16)];
    }

    function toHex(c) {
        return '#' + c.map(function (n) { return Math.round(n).toString(16).padStart(2, '0'); }).join('');
    }

    // share = how much of "other" to mix in (0 to 1). Returns a plain #rrggbb.
    function mix(hex, other, share) {
        const a = rgb(hex), b = rgb(other);
        return toHex(a.map(function (n, i) { return n * (1 - share) + b[i] * share; }));
    }

    function brightness(hex) {
        const c = rgb(hex);
        return (c[0] * 299 + c[1] * 587 + c[2] * 114) / 1000;
    }

    function ink(hex) { return brightness(hex) > 150 ? '#0b1120' : '#ffffff'; }

    function themeColors() {
        const css = getComputedStyle(document.documentElement);
        const pick = function (name, fallback) {
            const value = css.getPropertyValue(name).trim();
            return /^#[0-9a-f]{3}(?:[0-9a-f]{3})?$/i.test(value) ? value : fallback;
        };
        return {
            p: pick('--primary-color', '#22a06b'),
            s: pick('--secondary-color', '#14532d'),
            a: pick('--accent-color', '#f59e0b')
        };
    }

    function slug(text) {
        return String(text || 'quiz').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 48) || 'quiz';
    }

    function fmtDuration(seconds) {
        const s = Math.max(0, Math.round(seconds));
        const m = Math.floor(s / 60);
        return m ? m + ' min' + (s % 60 ? ' ' + (s % 60) + ' sec' : '') : s + ' sec';
    }

    function pick(list, seed) {
        return list[Math.abs(Number(seed) || 0) % list.length];
    }


    /* ---------------------------------------------------------------
       API data -> one simple model
    --------------------------------------------------------------- */

    function normalize(api, ctx) {
        api = api || {};
        ctx = ctx || {};

        const total = Number(api.total_marks) || 0;
        const score = Number(api.score) || 0;
        const pass = Number(api.pass_marks) || 0;

        let pct = api.percentage != null && api.percentage !== '' ? Number(api.percentage) : (total ? score / total * 100 : 0);
        pct = Math.max(0, Math.min(100, isFinite(pct) ? Math.round(pct * 10) / 10 : 0));

        const passed = typeof api.result === 'string' ? api.result.toLowerCase() === 'passed' : score >= pass;

        let counts = null;
        const questions = Array.isArray(api.questions) ? api.questions : [];

        if (questions.length) {
            counts = { correct: 0, wrong: 0, skipped: 0 };
            questions.forEach(function (q) {
                if (q.is_correct) counts.correct++;
                else if ((q.options || []).some(function (o) { return o.is_selected; })) counts.wrong++;
                else counts.skipped++;
            });
        }

        const done = new Date(api.submitted_at || api.completed_at || '');
        const hasDate = !isNaN(done.getTime());
        const when = (hasDate ? done : new Date()).toLocaleDateString(undefined, { day: 'numeric', month: 'long', year: 'numeric' });

        const idForRef = api.attempt_id || api.quiz_id;
        const institute = ctx.institute || {};
        const student = ctx.student || {};

        return {
            total: total, score: score, pass: pass, pct: pct, passed: passed,
            gap: Math.max(0, pass - score), counts: counts,
            student: student.name ? String(student.name) : 'Student',
            hasName: !!student.name,
            institute: institute.name ? String(institute.name) : 'Student Portal',
            logo: institute.logo || '',
            quiz: String(api.quiz_title || api.title || ctx.quizTitle || 'Quiz'),
            subtitle: [api.subject_name, api.class_name].filter(Boolean).join(' · '),
            when: when, whenLabel: hasDate ? 'Completed' : 'Issued',
            time: Number(api.time_taken_seconds) > 0 ? fmtDuration(api.time_taken_seconds) : '',
            attempt: Number(api.attempt_number) || 0,
            reference: api.reference || (idForRef ? 'QR-' + String(idForRef).padStart(5, '0') : ''),
            key: [api.quiz_id || api.attempt_id || api.quiz_title || '', score, total, api.attempt_number || ''].join('-')
        };
    }

    function gradeOf(m) {
        if (!m.passed) return 'Keep going';
        if (m.pct >= 90) return 'Outstanding';
        if (m.pct >= 80) return 'Excellent';
        if (m.pct >= 70) return 'Very good';
        return 'Well done';
    }


    /* ---------------------------------------------------------------
       Painting
    --------------------------------------------------------------- */

    function field(root, name) { return root.querySelector('[data-f="' + name + '"]'); }

    function setText(root, name, text) {
        const el = field(root, name);
        if (el) el.textContent = text;
    }

    function pctText(value, whole) { return whole ? String(Math.round(value)) : value.toFixed(1); }

    // p = 0..1 animation progress. Paints the ring and the numbers.
    function paint(root, m, p) {
        const eased = 1 - Math.pow(1 - p, 3);
        const value = m.pct * eased;
        const arc = field(root, 'arc');
        const whole = Number.isInteger(m.pct);

        arc.setAttribute('stroke-dasharray', (CIRC * value / 100) + ' ' + CIRC);
        arc.setAttribute('stroke-opacity', value < 0.5 ? '0' : '1');
        setText(root, 'pct', pctText(p >= 1 ? m.pct : value, whole));
        setText(root, 'score', String(p >= 1 ? m.score : Math.round(m.score * eased)));
    }

    function animate(root, m) {
        const token = {};
        root._rcAnim = token;

        if (reduceMotion()) { paint(root, m, 1); return; }

        const start = performance.now();

        (function step(now) {
            if (root._rcAnim !== token) return;
            const p = Math.min((now - start) / 1100, 1);
            paint(root, m, p);
            if (p < 1) requestAnimationFrame(step);
        })(start);
    }

    function tile(icon, value, label, color) {
        return '<div class="rc-tile"><i class="bi ' + icon + '" style="color:' + color + '"></i>' +
            '<b style="color:' + color + '">' + S.esc(value) + '</b><span>' + S.esc(label) + '</span></div>';
    }

    function fact(icon, text) {
        return '<span><i class="bi ' + icon + '"></i>' + S.esc(text) + '</span>';
    }

    function paintCard(root, m) {
        const card = root.querySelector('[data-rc="card"]');
        const c = themeColors();
        const good = '#16a34a';

        const vars = {
            '--rc-s': c.s,
            '--rc-d': mix(c.s, '#000000', 0.25),
            '--rc-on-s': ink(c.s),
            '--rc-tint': mix(c.p, '#ffffff', 0.9),
            '--rc-line': mix(c.p, '#ffffff', 0.75),
            '--rc-seal': m.passed ? '#f5b82e' : c.a,
            '--rc-v-bg': m.passed ? '#dcfce7' : '#fef3c7',
            '--rc-v-ink': m.passed ? '#166534' : '#92400e'
        };
        Object.keys(vars).forEach(function (k) { card.style.setProperty(k, vars[k]); });

        // Ring colors are SVG attributes (not CSS) so they survive image capture
        const ring = brightness(c.p) > 170 ? c.s : c.p;
        field(root, 'track').setAttribute('stroke', '#e2e8f0');
        field(root, 'arc').setAttribute('stroke', m.passed ? ring : (brightness(c.a) > 200 ? c.s : c.a));

        // Institute
        setText(root, 'institute', m.institute);
        setText(root, 'footInstitute', m.institute);
        setText(root, 'logoText', S.initials(m.institute, 'IN'));

        const img = field(root, 'logo'), letters = field(root, 'logoText'), url = S.mediaUrl(m.logo);
        if (url) {
            img.onload = function () { img.hidden = false; letters.hidden = true; };
            img.onerror = function () { img.hidden = true; letters.hidden = false; };
            img.alt = m.institute + ' logo';
            img.src = url;
        }

        // Student + quiz
        field(root, 'student').classList.remove('st-skel');
        setText(root, 'student', m.student);
        setText(root, 'quiz', m.quiz);
        setText(root, 'subtitle', m.subtitle);

        // Verdict
        field(root, 'seal').className = 'bi ' + (m.passed ? 'bi-trophy-fill' : 'bi-rocket-takeoff-fill');
        field(root, 'badge').innerHTML = '<i class="bi ' + (m.passed ? 'bi-patch-check-fill' : 'bi-arrow-up-circle-fill') + '"></i>' +
            (m.passed ? 'Passed' : 'Keep going');
        setText(root, 'grade', gradeOf(m));
        setText(root, 'total', String(m.total));
        setText(root, 'passline', 'Pass mark: ' + m.pass + ' of ' + m.total + ' marks');

        // Stats: answer breakdown when the API sends questions, otherwise the marks
        const muted = '#64748b', ink2 = mix(c.s, '#000000', 0.1);
        field(root, 'stats').innerHTML = m.counts
            ? tile('bi-check-circle-fill', m.counts.correct, 'Correct', good) +
              tile('bi-x-circle-fill', m.counts.wrong, 'Incorrect', '#dc2626') +
              tile('bi-dash-circle-fill', m.counts.skipped, 'Skipped', muted)
            : tile('bi-bullseye', m.score, 'Your score', ink2) +
              tile('bi-flag-fill', m.pass, 'Pass mark', ink2) +
              tile('bi-collection-fill', m.total, 'Total marks', ink2);

        // Facts: only what we actually know
        const facts = [fact('bi-calendar-check', m.whenLabel + ' ' + m.when)];
        if (m.time) facts.push(fact('bi-stopwatch', 'Time taken ' + m.time));
        if (m.attempt) facts.push(fact('bi-arrow-repeat', 'Attempt ' + m.attempt));
        field(root, 'facts').innerHTML = facts.join('');

        setText(root, 'reference', m.reference ? 'Ref ' + m.reference : '');
    }

    function paintHero(root, m) {
        const hero = root.querySelector('[data-rc="hero"]');
        const first = m.hasName ? m.student.trim().split(/\s+/)[0] : '';
        const name = first ? ', ' + first : '';

        hero.className = 'rc-hero ' + (m.passed ? 'is-pass' : 'is-fail');
        field(root, 'heroIcon').className = 'bi ' + (m.passed ? 'bi-trophy-fill' : 'bi-rocket-takeoff-fill');

        const tips = field(root, 'tips');
        const again = hero.querySelector('[data-rc-action="celebrate"]');
        const seed = m.score + m.total;

        if (m.passed) {
            const margin = m.score > m.pass ? S.plural(m.score - m.pass, 'mark') + ' above the pass mark' : 'right on the pass mark';

            setText(root, 'heroTitle', (m.pct >= 90 ? 'Outstanding work' : 'Congratulations') + name + '!');
            setText(root, 'heroText', 'You passed ' + m.quiz + ' with ' + pctText(m.pct, Number.isInteger(m.pct)) + '%, ' + margin + '.');
            setText(root, 'heroQuote', pick(QUOTES.pass, seed));
            tips.hidden = true;
            again.hidden = reduceMotion();
        } else {
            setText(root, 'heroTitle', 'Keep going' + name + '!');
            setText(root, 'heroText', 'You were ' + S.plural(m.gap, 'mark') + ' short of the pass mark on ' + m.quiz + '. This is not the end, it is a step forward.');
            setText(root, 'heroQuote', pick(QUOTES.fail, seed));
            tips.innerHTML = TIPS.map(function (t) { return '<li>' + S.esc(t) + '</li>'; }).join('');
            tips.hidden = false;
            again.hidden = true;
        }

        hero.hidden = false;
    }

    function render(root, api, ctx) {
        if (!root) return null;

        const m = normalize(api, ctx);
        root._rcModel = m;

        paintCard(root, m);
        paintHero(root, m);
        root.classList.remove('is-loading');
        animate(root, m);
        celebrate(m, false);

        return m;
    }


    /* ---------------------------------------------------------------
       Celebration (passed only, once per result per tab)
    --------------------------------------------------------------- */

    async function celebrate(m, force) {
        if (!m || !m.passed || reduceMotion()) return;

        const seen = 'rc_celebrated_' + m.key;
        if (!force) {
            try { if (sessionStorage.getItem(seen)) return; sessionStorage.setItem(seen, '1'); } catch (e) { /* ignore */ }
        }

        try { await loadScript(VENDOR.confetti); } catch (e) { return; }

        const c = themeColors();
        const colors = [c.p, c.s, c.a, '#f5b82e', '#ffffff'];
        const fire = function (opts) {
            window.confetti(Object.assign({ zIndex: 3000, colors: colors, disableForReducedMotion: true }, opts));
        };

        fire({ particleCount: 110, spread: 80, origin: { y: 0.55 } });

        const end = Date.now() + (m.pct >= 90 ? 3500 : 1800);
        (function cannons() {
            fire({ particleCount: 3, angle: 60, spread: 60, origin: { x: 0, y: 0.75 } });
            fire({ particleCount: 3, angle: 120, spread: 60, origin: { x: 1, y: 0.75 } });
            if (Date.now() < end) requestAnimationFrame(cannons);
        })();

        if (m.pct >= 90) {
            setTimeout(function () {
                fire({ particleCount: 70, spread: 360, startVelocity: 32, ticks: 90, shapes: ['star'], scalar: 1.2, origin: { x: 0.5, y: 0.3 } });
            }, 700);
        }
    }


    /* ---------------------------------------------------------------
       Download (PNG or PDF)
    --------------------------------------------------------------- */

    async function capture(root) {
        const m = root._rcModel;
        const card = root.querySelector('[data-rc="card"]');

        await loadScript(VENDOR.html2canvas);

        root._rcAnim = null;          // stop any running animation
        paint(root, m, 1);            // and show the final numbers
        card.classList.add('is-capturing');

        try {
            if (document.fonts && document.fonts.ready) await document.fonts.ready;

            return await window.html2canvas(card, {
                scale: 2,
                useCORS: true,
                backgroundColor: null,
                logging: false,
                onclone: function (doc, el) {                // fixed width, so the file looks the same on every device
                    el.style.width = '720px';
                    el.style.maxWidth = 'none';
                    el.style.boxShadow = 'none';
                }
            });
        } finally {
            card.classList.remove('is-capturing');
        }
    }

    function save(url, name) {
        const link = document.createElement('a');
        link.href = url;
        link.download = name;
        document.body.appendChild(link);
        link.click();
        link.remove();
    }

    async function download(root, type) {
        if (!root || !root._rcModel) return;

        const name = slug(root._rcModel.quiz) + '-result';
        const canvas = await capture(root);

        if (type === 'pdf') {
            await loadScript(VENDOR.jspdf);

            const pdf = new window.jspdf.jsPDF({ orientation: 'portrait', unit: 'pt', format: 'a4' });
            const pageW = pdf.internal.pageSize.getWidth(), pageH = pdf.internal.pageSize.getHeight();
            const margin = 40;

            let w = pageW - margin * 2;
            let h = w * canvas.height / canvas.width;

            if (h > pageH - margin * 2) {
                h = pageH - margin * 2;
                w = h * canvas.width / canvas.height;
            }

            pdf.addImage(canvas.toDataURL('image/png'), 'PNG', (pageW - w) / 2, margin, w, h);
            pdf.save(name + '.pdf');
            return;
        }

        await new Promise(function (resolve, reject) {
            canvas.toBlob(function (blob) {
                if (!blob) return reject(new Error('Could not create the image.'));
                const url = URL.createObjectURL(blob);
                save(url, name + '.png');
                setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
                resolve();
            }, 'image/png');
        });
    }

    document.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-rc-action]');
        if (!button) return;

        const root = button.closest('[data-result-card]');
        if (!root || !root._rcModel) return;

        const action = button.dataset.rcAction;

        if (action === 'celebrate') { celebrate(root._rcModel, true); return; }

        const label = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Preparing...';

        try {
            await download(root, action);
        } catch (error) {
            S.toast((error && error.message) || 'Could not create the download. Please try again.');
        } finally {
            button.disabled = false;
            button.innerHTML = label;
        }
    });


    window.ResultCard = { render: render, normalize: normalize, celebrate: celebrate, download: download };
})();