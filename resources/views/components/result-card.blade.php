{{--
    resources/views/components/result-card.blade.php

    Reusable quiz result: celebration / motivation banner + downloadable result card.
    Fill it from JavaScript:  ResultCard.render(root, apiData, { student, institute })

        <x-result-card id="resultCard">
            <a class="btn btn-institute" href="...">Any page buttons go here (slot)</a>
        </x-result-card>
--}}
@props(['id' => 'resultCard'])

@once
    @push('styles')
        <link href="{{ asset('css/result-card.css') }}" rel="stylesheet">
    @endpush
    @push('scripts')
        <script src="{{ asset('js/result-card.js') }}"></script>
    @endpush
@endonce

<section class="rc is-loading" id="{{ $id }}" data-result-card>

    {{-- Congratulations (passed) or encouragement (not passed) --}}
    <div class="rc-hero" data-rc="hero" hidden>
        <div class="rc-hero-icon"><i class="bi" data-f="heroIcon"></i></div>
        <div class="rc-hero-copy">
            <h2 data-f="heroTitle"></h2>
            <p data-f="heroText"></p>
            <p class="rc-quote" data-f="heroQuote"></p>
            <ol class="rc-tips" data-f="tips" hidden></ol>
        </div>
        <button type="button" class="rc-again" data-rc-action="celebrate" hidden>
            <i class="bi bi-stars"></i> Celebrate again
        </button>
    </div>

    {{-- The card that is downloaded (keep it free of page buttons) --}}
    <div class="rc-stage">
        <article class="rc-card" data-rc="card" aria-label="Quiz result card">
            <header class="rc-top">
                <span class="rc-deco rc-deco-1"></span>
                <span class="rc-deco rc-deco-2"></span>

                <div class="rc-brand">
                    <span class="rc-logo"><img data-f="logo" alt="" hidden><b data-f="logoText">IN</b></span>
                    <div>
                        <div class="rc-inst" data-f="institute">Your institute</div>
                        <div class="rc-kicker">Quiz result card</div>
                    </div>
                </div>

                <div class="rc-seal"><i class="bi" data-f="seal"></i></div>
            </header>

            <div class="rc-body">
                <div class="rc-label">Result of</div>
                <h2 class="rc-name st-skel" data-f="student">Student name</h2>
                <div class="rc-quiz" data-f="quiz"></div>
                <div class="rc-sub" data-f="subtitle"></div>

                <div class="rc-score">
                    <div class="rc-ring">
                        <svg viewBox="0 0 120 120" aria-hidden="true">
                            <circle data-f="track" cx="60" cy="60" r="52" fill="none" stroke-width="11"/>
                            <circle data-f="arc" cx="60" cy="60" r="52" fill="none" stroke-width="11"
                                    stroke-linecap="round" stroke-dasharray="0 327" transform="rotate(-90 60 60)"/>
                        </svg>
                        <div class="rc-ring-center"><b><span data-f="pct">0</span><small>%</small></b><span>score</span></div>
                    </div>

                    <div class="rc-verdict">
                        <span class="rc-badge" data-f="badge"></span>
                        <div class="rc-grade" data-f="grade"></div>
                        <div class="rc-marks"><b data-f="score">0</b> <span>out of <span data-f="total">0</span> marks</span></div>
                        <div class="rc-pass" data-f="passline"></div>
                    </div>
                </div>

                <div class="rc-stats" data-f="stats"></div>
                <div class="rc-facts" data-f="facts"></div>
            </div>

            <footer class="rc-foot">
                <span data-f="footInstitute"></span>
                <span data-f="reference"></span>
            </footer>
        </article>
    </div>

    {{-- Downloads --}}
    <div class="rc-tools">
        <button type="button" class="st-btn primary" data-rc-action="png"><i class="bi bi-image"></i>Download image</button>
        <button type="button" class="st-btn" data-rc-action="pdf"><i class="bi bi-file-earmark-pdf"></i>Download PDF</button>
    </div>

    {{-- Page-specific buttons --}}
    @if (trim((string) $slot) !== '')
        <div class="rc-actions">{{ $slot }}</div>
    @endif
</section>