/* =====================================================================
   public/js/student.js
   Shared core for every student page. Plain JavaScript, no jQuery.
   Load it in the layout <head>, right after permissions.js (no defer),
   so the theme is applied before the page paints.

   Student.api(method, url, body)   fetch + token + errors + 401 redirect
   Student.boot([force])            ONE call for student, institute, theme,
                                    quizzes. Cached, so pages share it.
   Student.esc / safeUrl / mediaUrl / initials / plural / countUp / toast
   Student.subjectIcon / decideLevel / applyStyle
   ===================================================================== */
(function () {
    'use strict';
$(document).ajaxError(function (event, xhr) {
    if (xhr.status === 403 && xhr.responseJSON && xhr.responseJSON.code === 'institute_inactive') {
        localStorage.removeItem('api_token');
        sessionStorage.setItem('login_notice', xhr.responseJSON.message);
        window.location.href = '/login';
    }
});
    const TOKEN_KEYS = ['api_token', 'token', 'auth_token', 'access_token'];
    const LOGIN_URL = '/';
    const BOOT_ENDPOINT = '/api/student/quizzes';   // returns { data: { student, institute, configuration, quizzes } }

    const DEFAULT_THEME = {
        primary_color: '#22a06b',
        secondary_color: '#14532d',
        accent_color: '#f59e0b',
        background_color: '#f4f7f4',
        text_color: '#0f172a'
    };

    const COLOR_VARS = {
        primary_color: '--primary-color',
        secondary_color: '--secondary-color',
        accent_color: '--accent-color',
        background_color: '--background-color',
        text_color: '--text-color'
    };

    const HEX = /^#[0-9a-f]{3}(?:[0-9a-f]{3})?$/i;


    /* ---------------------------------------------------------------
       Small utilities
    --------------------------------------------------------------- */

    function ready(fn) {
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
        else fn();
    }

    function byId(id) { return document.getElementById(id); }

    function readJSON(key) {
        try { return JSON.parse(localStorage.getItem(key) || 'null'); } catch (e) { return null; }
    }

    function writeJSON(key, value) {
        try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* storage full or blocked */ }
    }

    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c];
        });
    }

    // Only http(s) and same-site paths. Blocks javascript:, data: and //other-host
    function safeUrl(url) {
        const value = String(url || '').trim();
        return /^https?:\/\//i.test(value) || /^\/(?![\/\\])/.test(value) ? value : '';
    }

    // Stored files (logos, profile pictures): a bare path becomes /storage/path
    function mediaUrl(path) {
        const value = String(path || '').trim();
        if (!value) return '';
        if (safeUrl(value)) return value;

        const base = String(window.STORAGE_BASE || '/storage').replace(/\/+$/, '');
        return base + '/' + value.replace(/^\/+/, '').replace(/^storage\//, '');
    }

    function initials(name, fallback) {
        const letters = String(name || '').trim().split(/\s+/).filter(Boolean)
            .slice(0, 2).map(function (w) { return w.charAt(0).toUpperCase(); }).join('');
        return letters || fallback || '';
    }

    function plural(n, one, many) {
        return n + ' ' + (Number(n) === 1 ? one : (many || one + 's'));
    }

    // Animates a number. decimals = 0 gives whole numbers.
    function countUp(el, to, decimals) {
        if (!el) return;
        to = Number(to) || 0;
        decimals = decimals || 0;

        const final = decimals ? to.toFixed(decimals) : String(Math.round(to));
        const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (reduce || to === 0) { el.textContent = final; return; }

        const start = performance.now();
        const duration = 800;

        (function step(now) {
            const p = Math.min((now - start) / duration, 1);
            const value = to * (1 - Math.pow(1 - p, 3));
            el.textContent = p < 1 ? (decimals ? value.toFixed(decimals) : String(Math.round(value))) : final;
            if (p < 1) requestAnimationFrame(step);
        })(start);
    }

    function toast(text) {
        let box = byId('stToast');

        if (!box) {
            box = document.createElement('div');
            box.id = 'stToast';
            box.className = 'st-toast';
            box.setAttribute('role', 'status');
            box.setAttribute('aria-live', 'polite');
            document.body.appendChild(box);
        }

        box.textContent = text;
        box.hidden = false;
        clearTimeout(toast.timer);
        toast.timer = setTimeout(function () { box.hidden = true; }, 4000);
    }

    function subjectIcon(subject) {
        const s = String(subject || '').toLowerCase();

        if (s.includes('math')) return 'bi-calculator';
        if (s.includes('science') || s.includes('biology')) return 'bi-activity';
        if (s.includes('computer') || /\bit\b/.test(s)) return 'bi-pc-display';
        if (s.includes('english') || s.includes('urdu')) return 'bi-book';
        if (s.includes('physics')) return 'bi-lightning-charge';
        if (s.includes('chemistry')) return 'bi-droplet-half';

        return 'bi-journal-text';
    }


    // Select2 with the portal look. Usage: add class "js-select" to a <select> (auto),
    // or call Student.select('#myId', { placeholder: 'Choose...' }).
    // Works inside Bootstrap modals too. Needs jQuery + Select2 (loaded by the layout).
    function select(target, options) {
        const $ = window.jQuery;
        if (!$ || !$.fn || !$.fn.select2) return;

        $(target).each(function () {
            const $el = $(this);
            if ($el.hasClass('select2-hidden-accessible')) return;

            const modal = $el.closest('.modal');

            $el.select2(Object.assign({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: $el.data('placeholder') || undefined,
                allowClear: !!$el.data('allow-clear'),
                minimumResultsForSearch: $el.find('option').length > 7 ? 0 : Infinity,   // search box only for long lists
                dropdownParent: modal.length ? modal : $(document.body)
            }, options || {}));
        });
    }


    /* ---------------------------------------------------------------
       Session and API
    --------------------------------------------------------------- */

    function token() {
        for (let i = 0; i < TOKEN_KEYS.length; i++) {
            const value = localStorage.getItem(TOKEN_KEYS[i]);
            if (value) return value;
        }
        return null;
    }

    let leaving = false;

    function endSession() {
        if (leaving) return;
        leaving = true;

        try { localStorage.clear(); sessionStorage.clear(); } catch (e) { /* ignore */ }
        window.location.replace(LOGIN_URL);
    }

    class ApiError extends Error {
        constructor(status, data) {
            super(ApiError.messageFrom(status, data));
            this.name = 'ApiError';
            this.status = status;
            this.data = data || {};
        }

        static messageFrom(status, data) {
            data = data || {};
            if (data.errors && typeof data.errors === 'object') {
                const flat = Object.values(data.errors).flat().join(' ');
                if (flat) return flat;
            }
            if (data.message) return data.message;
            if (status === 0) return 'Could not reach the server. Check your internet and try again.';
            if (status === 401) return 'Your session has expired. Please log in again.';
            if (status === 403) return 'You do not have permission to do this.';
            return 'Something went wrong. Please try again.';
        }
    }

    // Throws ApiError when the request fails OR the API answers success:false / status:false.
    // A 401 sends the student back to login.
    async function api(method, url, body) {
        const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        const t = token();
        const verb = String(method || 'GET').toUpperCase();

        if (t) headers.Authorization = 'Bearer ' + t;

        if (body !== undefined && body !== null) headers['Content-Type'] = 'application/json';

        if (verb !== 'GET') {
            const csrf = document.querySelector('meta[name="csrf-token"]');
            if (csrf && csrf.content) headers['X-CSRF-TOKEN'] = csrf.content;
        }

        let response;

        try {
            response = await fetch(url, {
                method: verb,
                headers: headers,
                body: body !== undefined && body !== null ? JSON.stringify(body) : undefined,
                credentials: 'same-origin'
            });
        } catch (e) {
            throw new ApiError(0, {});
        }

        const data = await response.json().catch(function () { return {}; });

        if (response.status === 401) {
            endSession();
            throw new ApiError(401, data);
        }

        if (!response.ok || data.success === false || data.status === false) {
            throw new ApiError(response.status, data);
        }

        return data;
    }


    // Starts (or resumes) an attempt for a quiz and opens it. Throws when it fails.
    async function startQuiz(quizId) {
        const res = await api('POST', '/api/student/quizzes/' + Number(quizId) + '/start');
        const data = res.data || {};
        const attemptId = (data.attempt && data.attempt.id) || data.attempt_id || (res.attempt && res.attempt.id) || res.attempt_id;

        if (!attemptId) throw new Error('The quiz was opened, but no attempt was returned. Please try again.');

        window.location.href = '/student/takeQuiz/' + attemptId;
    }


    /* ---------------------------------------------------------------
       Theme (colors from the institute, with safe defaults)
    --------------------------------------------------------------- */

    function readableText(hex) {
        let v = String(hex || '').replace('#', '').trim();
        if (v.length === 3) v = v.split('').map(function (c) { return c + c; }).join('');
        if (!/^[0-9a-f]{6}$/i.test(v)) return '#FFFFFF';

        const r = parseInt(v.substr(0, 2), 16), g = parseInt(v.substr(2, 2), 16), b = parseInt(v.substr(4, 2), 16);
        return (r * 299 + g * 587 + b * 114) / 1000 > 150 ? '#0B1120' : '#FFFFFF';
    }

    function applyTheme(config) {
        const root = document.documentElement.style;
        const theme = Object.assign({}, DEFAULT_THEME);

        Object.keys(COLOR_VARS).forEach(function (key) {
            const value = config && typeof config[key] === 'string' ? config[key].trim() : '';
            if (HEX.test(value)) theme[key] = value;
        });

        Object.keys(COLOR_VARS).forEach(function (key) { root.setProperty(COLOR_VARS[key], theme[key]); });

        root.setProperty('--on-primary', readableText(theme.primary_color));
        root.setProperty('--on-secondary', readableText(theme.secondary_color));
        root.setProperty('--on-accent', readableText(theme.accent_color));
        root.setProperty('--primary-soft', 'color-mix(in srgb, var(--primary-color) 16%, white)');
        root.setProperty('--primary-dark', 'color-mix(in srgb, var(--primary-color) 78%, black)');
    }


    /* ---------------------------------------------------------------
       Institute branding and student header
    --------------------------------------------------------------- */

    let baseTitle = null;

    function applyBranding(institute) {
        if (!institute || !institute.name) return;

        const name = String(institute.name).trim();

        const nameEl = byId('brandName');
        if (nameEl) nameEl.textContent = name;

        const mark = byId('brandSymbol');
        const img = byId('brandLogo');

        if (mark) mark.textContent = initials(name, 'IN');

        const logo = mediaUrl(institute.logo);

        if (mark && img && logo) {
            img.onload = function () { img.classList.remove('d-none'); mark.classList.add('d-none'); };
            img.onerror = function () { img.classList.add('d-none'); mark.classList.remove('d-none'); };
            img.alt = name + ' logo';
            img.src = logo;
        }

        const footer = byId('footerInstitute');
        if (footer) footer.textContent = name;

        if (baseTitle === null) baseTitle = document.title;
        document.title = baseTitle + ' | ' + name;
    }

    function applyStudent(student) {
        if (!student || !student.name) return;

        const name = String(student.name);
        const nameEl = byId('studentDisplayName');
        const letters = byId('studentAvatarInitials');
        const img = byId('studentAvatarImage');

        if (nameEl) nameEl.textContent = name;
        if (letters) letters.textContent = initials(name, 'ST');

        const photo = mediaUrl(student.profile_image);

        if (img && letters && photo) {
            img.onload = function () { img.classList.remove('d-none'); letters.classList.add('d-none'); };
            img.onerror = function () { img.classList.add('d-none'); letters.classList.remove('d-none'); };
            img.src = photo;
        }
    }


    /* ---------------------------------------------------------------
       Level -> style (junior for primary/elementary, senior otherwise)
    --------------------------------------------------------------- */

    // 'Higher Secondary', 'higher_secondary', 'higher' all become 'higher'
    function normalizeLevel(value) {
        const t = String(value || '').toLowerCase().replace(/[\s_-]/g, '');

        if (t.includes('highersecondary') || t === 'higher') return 'higher';
        if (t.includes('primary')) return 'primary';
        if (t.includes('elementary')) return 'elementary';
        if (t.includes('secondary')) return 'secondary';

        return null;
    }

    function levelOfQuiz(quiz) {
        const fromGroup = normalizeLevel(quiz && quiz.class_group);
        if (fromGroup) return fromGroup;

        const match = String((quiz && quiz.class_name) || '').match(/\d+/);
        if (!match) return null;

        const n = parseInt(match[0], 10);
        if (n <= 5) return 'primary';
        if (n <= 8) return 'elementary';
        if (n <= 10) return 'secondary';
        return 'higher';
    }

    function decideLevel(data) {
        data = data || {};
        const student = data.student || {};

        const fromApi = normalizeLevel(student.level || student.class_group || student.group);
        if (fromApi) return fromApi;

        const counts = {};
        (Array.isArray(data.quizzes) ? data.quizzes : []).forEach(function (quiz) {
            const level = levelOfQuiz(quiz);
            if (level) counts[level] = (counts[level] || 0) + 1;
        });

        const best = Object.keys(counts).sort(function (a, b) { return counts[b] - counts[a]; })[0];

        return best || localStorage.getItem('student_level') || 'secondary';
    }

    function styleOf(level) {
        return level === 'primary' || level === 'elementary' ? 'junior' : 'senior';
    }

    // Sets data-style / data-level on <body> so CSS can switch the look
    function applyStyle(level) {
        const style = styleOf(level);

        document.body.dataset.style = style;
        document.body.dataset.level = level;

        try {
            localStorage.setItem('student_level', level);
            localStorage.setItem('student_style', style);
        } catch (e) { /* ignore */ }

        return style;
    }


    /* ---------------------------------------------------------------
       boot(): one API call for the whole portal, shared by every script
    --------------------------------------------------------------- */

    let bootPromise = null;

    function boot(force) {
        if (bootPromise && !force) return bootPromise;

        bootPromise = api('GET', BOOT_ENDPOINT).then(function (response) {
            const data = response.data || {};
            const student = data.student || data.user || {};
            const institute = data.institute || {};
            const config = data.configuration || institute.configuration || null;

            if (config) {
                writeJSON('institute_config', config);
                applyTheme(config);
            }

            if (institute.name) {
                writeJSON('student_institute', { name: institute.name, logo: institute.logo || null });
                applyBranding(institute);
            }

            applyStudent(student);
            applyStyle(decideLevel(data));

            data.student = student;
            data.institute = institute;
            data.quizzes = Array.isArray(data.quizzes) ? data.quizzes : [];

            document.dispatchEvent(new CustomEvent('student:ready', { detail: data }));
            return data;
        });

        bootPromise.catch(function () { bootPromise = null; });   // allow a retry after a failure

        return bootPromise;
    }


    /* ---------------------------------------------------------------
       Layout behaviour: cached theme first, sidebar, logout
    --------------------------------------------------------------- */

    applyTheme(readJSON('institute_config'));   // runs while the <head> loads, so there is no flash

    ready(function () {
        const cached = readJSON('student_institute');
        if (cached) applyBranding(cached);

        select('select.js-select');

        const sidebar = byId('studentSidebar');
        const toggle = byId('studentMenuToggle');

        if (toggle && sidebar) {
            toggle.addEventListener('click', function () { sidebar.classList.toggle('open'); });

            document.addEventListener('click', function (event) {
                if (window.innerWidth <= 767 && !event.target.closest('#studentSidebar, #studentMenuToggle')) {
                    sidebar.classList.remove('open');
                }
            });
        }

        const logout = byId('studentLogout');

        if (logout) {
            logout.addEventListener('click', async function (event) {
                event.preventDefault();
                logout.style.pointerEvents = 'none';

                const label = logout.querySelector('span');
                if (label) label.textContent = 'Logging out...';

                try {
                    const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
                    const t = token();
                    if (t) headers.Authorization = 'Bearer ' + t;
                    await fetch('/api/logout', { method: 'POST', headers: headers });
                } catch (e) { /* still log out on this device */ }

                endSession();
            });
        }

        if (!token()) { endSession(); return; }

        boot().catch(function () { /* each page shows its own error */ });
    });


    window.Student = {
        token: token, api: api, startQuiz: startQuiz, ApiError: ApiError, boot: boot, endSession: endSession,
        esc: esc, safeUrl: safeUrl, mediaUrl: mediaUrl, initials: initials, plural: plural,
        countUp: countUp, toast: toast, subjectIcon: subjectIcon, select: select,
        normalizeLevel: normalizeLevel, levelOfQuiz: levelOfQuiz, decideLevel: decideLevel,
        styleOf: styleOf, applyStyle: applyStyle, applyTheme: applyTheme
    };
})();