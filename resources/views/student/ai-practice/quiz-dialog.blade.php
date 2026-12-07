{{-- resources/views/partials/quiz-dialog.blade.php --}}
<div class="modal fade" id="quizDialog" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content quiz-dialog">
            <div class="modal-body text-center p-4 p-md-5">
                <div class="quiz-dialog-icon" id="quizDialogIcon"><i class="bi bi-info-lg"></i></div>
                <h5 class="fw-bold mb-2" id="quizDialogTitle">Notice</h5>
                <p class="text-secondary mb-4 quiz-dialog-message" id="quizDialogMessage"></p>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-secondary px-4 d-none" id="quizDialogCancel">Cancel</button>
                    <button type="button" class="btn btn-institute px-4" id="quizDialogOk">OK</button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .quiz-dialog { border: 0; border-radius: 22px; box-shadow: 0 30px 70px rgba(15, 23, 42, .28); }
    .quiz-dialog-message { white-space: pre-line; line-height: 1.6; }
    .quiz-dialog-icon {
        width: 64px; height: 64px; margin: 0 auto 18px; border-radius: 50%;
        display: grid; place-items: center; font-size: 28px;
    }
    .quiz-dialog-icon.info    { background: #e0f2fe; color: #0369a1; }
    .quiz-dialog-icon.success { background: #dcfce7; color: #15803d; }
    .quiz-dialog-icon.warning { background: #fef3c7; color: #b45309; }
    .quiz-dialog-icon.error   { background: #fee2e2; color: #b91c1c; }
    #quizDialog + .modal-backdrop, .modal-backdrop.show { backdrop-filter: blur(3px); }
</style>

<script>
(function () {
    const el = document.getElementById('quizDialog');
    if (!el) return;

    const modal = new bootstrap.Modal(el);
    const icons = {
        info: 'bi-info-lg', success: 'bi-check-lg',
        warning: 'bi-exclamation-lg', error: 'bi-x-lg'
    };
    const $ = id => document.getElementById(id);
    let queue = Promise.resolve();

    function show(opts) {
        return new Promise(function (resolve) {
            const type = opts.type || 'info';
            let result = false;

            $('quizDialogIcon').className = 'quiz-dialog-icon ' + type;
            $('quizDialogIcon').innerHTML = '<i class="bi ' + icons[type] + '"></i>';
            $('quizDialogTitle').textContent = opts.title || 'Notice';
            $('quizDialogMessage').textContent = opts.message || '';
            $('quizDialogOk').textContent = opts.confirmText || 'OK';
            $('quizDialogOk').className = 'btn px-4 ' + (opts.danger ? 'btn-danger' : 'btn-institute');
            $('quizDialogCancel').textContent = opts.cancelText || 'Cancel';
            $('quizDialogCancel').classList.toggle('d-none', !opts.showCancel);

            $('quizDialogOk').onclick = function () { result = true; modal.hide(); };
            $('quizDialogCancel').onclick = function () { result = false; modal.hide(); };
            el.addEventListener('hidden.bs.modal', function () { resolve(result); }, { once: true });

            modal.show();
            setTimeout(function () { $('quizDialogOk').focus(); }, 300);
        });
    }

    function enqueue(opts) {
        const p = queue.then(function () { return show(opts); });
        queue = p.catch(function () {});
        return p;
    }

    function normalize(arg, defaults) {
        return Object.assign({}, defaults, typeof arg === 'string' ? { message: arg } : arg);
    }

    window.QuizDialog = {
        alert: function (arg) { return enqueue(normalize(arg, { type: 'info', title: 'Notice' })); },
        confirm: function (arg) {
            return enqueue(normalize(arg, { type: 'warning', title: 'Please confirm', showCancel: true }));
        }
    };

    // Any leftover alert() in the student portal now uses the professional dialog too.
    window.alert = function (message) { window.QuizDialog.alert(String(message ?? '')); };
})();
</script>