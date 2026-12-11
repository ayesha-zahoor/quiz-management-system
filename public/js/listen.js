/* =====================================================================
   public/js/listen.js
   "Listen" for quiz questions: reads the question, then each answer.
   Reusable on any quiz page (quiz, AI practice).

   const listen = Listen.init({
       button:      HTMLElement,            // the Listen / Stop button (needs an <i> and a <span>)
       toggle:      HTMLElement,            // wrapper of buttons with data-lang="en" | "ur"
       urduBox:     HTMLElement,            // shows the Urdu question text while listening in Urdu
       getQuestion: () => question,         // { id, question_text, tts_audio_url?, options: [{ option_text }] }
       isJunior:    () => boolean,          // slower speech for younger students
       onError:     (message) => void
   });
   listen.stop();  listen.active();

   Voices: a recorded audio file if the question has one, otherwise the browser's voice (English),
   or the server's Urdu voice. Translations and audio links are cached, so a repeat click costs nothing.
   Needs public/js/student.js (Student.api, Student.safeUrl).
   ===================================================================== */
(function () {
    'use strict';

    const S = window.Student;
    const synth = window.speechSynthesis || null;

    const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
    const URDU_LABELS = ['اے', 'بی', 'سی', 'ڈی', 'ای', 'ایف', 'جی', 'ایچ'];

    const isUrdu = function (text) { return /[\u0600-\u06FF]/.test(text); };

    // Chrome cuts off long speech, so it is read one sentence at a time.
    // (A plain match, not a lookbehind, so it also works on older Safari / iOS.)
    function sentences(text) {
        const parts = String(text).replace(/\s+/g, ' ').trim().match(/[^۔.?؟!]+[۔.?؟!]*/g) || [];
        return parts.map(function (p) { return p.trim(); }).filter(Boolean);
    }

    function init(opts) {
        const button = opts.button;
        const toggle = opts.toggle;
        const urduBox = opts.urduBox;
        const isJunior = opts.isJunior || function () { return false; };
        const onError = opts.onError || function () {};

        const audioCache = new Map();        // text -> mp3 url
        const translateCache = new Map();    // question id -> translated parts

        let voices = [];
        let run = 0;                         // changes whenever playback stops, so an old playback ends quietly
        let audio = null;
        let state = 'idle';                  // 'idle' | 'loading' | 'playing'
        let mode = localStorage.getItem('listen_lang') === 'ur' ? 'ur' : 'en';

        function loadVoices() { voices = synth ? synth.getVoices() : []; }
        if (synth) { loadVoices(); synth.onvoiceschanged = loadVoices; }

        function setState(next) {
            state = next;
            button.classList.toggle('playing', next !== 'idle');
            button.querySelector('i').className = next === 'idle' ? 'bi bi-volume-up-fill' : next === 'loading' ? 'bi bi-hourglass-split' : 'bi bi-stop-fill';
            button.querySelector('span').textContent = next === 'idle' ? 'Listen' : next === 'loading' ? 'Loading...' : 'Stop';
        }

        function syncToggle() {
            toggle.querySelectorAll('button').forEach(function (b) { b.classList.toggle('active', b.dataset.lang === mode); });
        }

        function stop() {
            run++;
            if (synth) synth.cancel();

            if (audio) {
                const old = audio;
                audio = null;
                old.pause();
                if (old.onended) old.onended();   // lets any waiting playback finish
            }

            setState('idle');
        }

        function setMode(next) {
            mode = next === 'ur' ? 'ur' : 'en';
            localStorage.setItem('listen_lang', mode);
            stop();
            syncToggle();
        }

        function voiceFor(lang) {
            if (!voices.length) loadVoices();

            const wanted = lang.toLowerCase();

            return voices.find(function (v) { return v.lang.toLowerCase().replace('_', '-') === wanted; })
                || voices.find(function (v) { return v.lang.toLowerCase().startsWith(wanted.split('-')[0]); });
        }

        function playUrl(url, myRun) {
            return new Promise(function (resolve, reject) {
                if (myRun !== run) return resolve();

                audio = new Audio(url);
                audio.onended = resolve;
                audio.onerror = function () { reject(new Error('The audio could not be played.')); };
                audio.play().catch(reject);
            });
        }

        // The server makes an Urdu MP3 (and caches it). We also remember the link here.
        async function serverVoice(text, myRun) {
            setState('loading');

            let url = audioCache.get(text);

            if (!url) {
                const res = await S.api('POST', '/api/student/speech', { text: text, translate: false });
                url = S.safeUrl(res.url);
                if (!url) throw new Error('The Urdu voice is not available right now.');
                audioCache.set(text, url);
            }

            if (myRun !== run) return;

            setState('playing');
            await playUrl(url, myRun);
        }

        function browserVoice(text, lang, voice, myRun) {
            return new Promise(function (resolve) {
                if (!synth || myRun !== run) return resolve();

                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = lang;
                if (voice) utterance.voice = voice;
                utterance.rate = (lang === 'ur-PK' || isJunior()) ? 0.85 : 1;   // slower is clearer
                utterance.onend = utterance.onerror = resolve;

                synth.speak(utterance);
            });
        }

        // One piece of text, in whichever voice fits its language
        async function say(text, myRun) {
            const lang = isUrdu(text) ? 'ur-PK' : 'en-US';
            const voice = voiceFor(lang);

            if (lang === 'ur-PK' && !voice) return serverVoice(text, myRun);       // no Urdu voice on this device

            if (!synth) throw new Error('This browser cannot read aloud.');

            setState('playing');

            const parts = sentences(text);
            for (let i = 0; i < parts.length; i++) {
                if (myRun !== run) return;
                await browserVoice(parts[i], lang, voice, myRun);
            }
        }

        // Question + options translated to Urdu by the server, once per question
        async function translate(question) {
            const key = String(question.id != null ? question.id : question.question_text);

            if (translateCache.has(key)) return translateCache.get(key);

            const parts = [question.question_text].concat((question.options || []).map(function (o) { return o.option_text; }));
            const res = await S.api('POST', '/api/student/speech/translate-batch', { parts: parts });
            const out = Array.isArray(res.parts) ? res.parts : [];

            if (!out.length) throw new Error('Urdu translation is unavailable.');

            translateCache.set(key, out);
            return out;
        }

        async function play(question) {
            stop();
            if (!question) return;

            const myRun = run;

            setState('playing');
            await new Promise(function (resolve) { setTimeout(resolve, 60); });   // lets the previous cancel() settle

            try {
                // A recorded audio file for this question always wins
                const recorded = S.safeUrl(question.tts_audio_url);

                if (recorded) {
                    try {
                        await playUrl(recorded, myRun);
                        if (myRun === run) setState('idle');
                        return;
                    } catch (e) { /* fall through to the voices below */ }
                }

                const options = question.options || [];

                if (mode === 'ur') {
                    const parts = await translate(question);
                    if (myRun !== run) return;

                    if (parts[0]) {
                        urduBox.textContent = parts[0];     // lets the student read along
                        urduBox.hidden = false;
                        await serverVoice(parts[0], myRun);
                    }

                    // "اے، <answer>": the letter and the answer in one request
                    for (let i = 1; i < parts.length; i++) {
                        if (myRun !== run) return;
                        await serverVoice((URDU_LABELS[i - 1] || String(i)) + '، ' + parts[i], myRun);
                    }
                } else {
                    const parts = [question.question_text].concat(options.map(function (o, i) {
                        return isUrdu(o.option_text) ? o.option_text : (LETTERS[i] || (i + 1)) + '. ' + o.option_text;
                    }));

                    for (let i = 0; i < parts.length; i++) {
                        if (myRun !== run) return;
                        if (parts[i]) await say(String(parts[i]), myRun);
                    }
                }

                if (myRun === run) setState('idle');
            } catch (error) {
                if (myRun === run) {
                    setState('idle');
                    onError((error && error.message) || 'Could not read this aloud.');
                }
            }
        }

        toggle.addEventListener('click', function (event) {
            const b = event.target.closest('button');
            if (b) setMode(b.dataset.lang);
        });

        button.addEventListener('click', function () {
            if (state !== 'idle') stop();
            else play(opts.getQuestion());
        });

        window.addEventListener('pagehide', stop);
        syncToggle();

        return { play: play, stop: stop, setMode: setMode, active: function () { return state !== 'idle'; } };
    }

    window.Listen = { init: init };
})();