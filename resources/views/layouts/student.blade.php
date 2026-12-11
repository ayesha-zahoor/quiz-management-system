{{-- resources/views/layouts/student.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Student Portal')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <link href="{{ asset('css/student.css') }}" rel="stylesheet">

    {{-- Scripts stay in <head> (not deferred) so the institute theme is applied before the page paints --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="{{ asset('js/permissions.js') }}"></script>
    <script>window.STORAGE_BASE = @json(asset('storage'));</script>
    <script src="{{ asset('js/student.js') }}"></script>

    @stack('styles')
</head>
<body>

@php
    // One list drives the whole sidebar. Add a page here and it appears with the right active state.
    $nav = [
        ['url' => '/student/dashboard', 'icon' => 'bi-grid-1x2', 'label' => 'Dashboard',
         'active' => ['student/dashboard']],
        ['url' => '/student/quizzes', 'icon' => 'bi-journal-check', 'label' => 'My Quizzes', 'perm' => 'view_quizzes',
         'active' => ['student/quizzes*', 'student/takeQuiz*']],
        ['url' => '/student/ai-practice', 'icon' => 'bi-stars', 'label' => 'AI Practice',
         'active' => ['student/ai-practice', 'student/ai-practice/take*']],
        ['url' => route('student.ai-practice.history'), 'icon' => 'bi-clock-history', 'label' => 'My Practice Questions',
         'active' => ['student/ai-practice/history*', 'student/ai-practice/practice-result*']],
        ['url' => '/student/results', 'icon' => 'bi-graph-up-arrow', 'label' => 'My All Results', 'perm' => 'view_own_results',
         'active' => ['student/results*', 'student/result*', 'student/review-answers*']],
        ['url' => '/student/profile', 'icon' => 'bi-person-circle', 'label' => 'My Profile',
         'active' => ['student/profile*']],
    ];
@endphp

<div class="student-shell">
    <aside class="student-sidebar" id="studentSidebar">
        <a href="/student/dashboard" class="brand">
            <span id="brandSymbol" class="brand-symbol"><i class="bi bi-mortarboard-fill"></i></span>
            <img id="brandLogo" class="brand-symbol d-none" src="" alt="Institute logo">
            <span class="brand-text">
                <span class="brand-name d-block" id="brandName">&nbsp;</span>
                <span class="brand-caption d-block">Student portal</span>
            </span>
        </a>

        <div class="nav-label">Workspace</div>

        <nav class="student-nav" aria-label="Student navigation">
            @foreach ($nav as $item)
                <a href="{{ $item['url'] }}"
                   @isset($item['perm']) data-permission="{{ $item['perm'] }}" @endisset
                   class="{{ request()->is(...$item['active']) ? 'active' : '' }}"
                   @if (request()->is(...$item['active'])) aria-current="page" @endif>
                    <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
                </a>
            @endforeach

            <a href="#" id="studentLogout" role="button">
                <i class="bi bi-box-arrow-right"></i><span>Logout</span>
            </a>
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-help">
                <div class="sidebar-help-icon"><i class="bi bi-lightbulb"></i></div>
                <div class="fw-bold">A little progress daily</div>
                <p>Every quiz is a chance to discover what you know and what you can learn next.</p>
            </div>
        </div>
    </aside>

    <main class="student-main">
        <header class="student-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="mobile-menu" id="studentMenuToggle" type="button" aria-label="Open navigation">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <div class="fw-bold" style="font-family:'Plus Jakarta Sans',sans-serif;">Student Portal</div>
                    <div class="topbar-context">Learn at your pace. Grow with every quiz.</div>
                </div>
            </div>

            <div class="topbar-right">
                <a href="/student/quizzes" data-permission="view_quizzes" class="topbar-icon" title="Available quizzes" aria-label="Available quizzes">
                    <i class="bi bi-journal-check"></i>
                </a>
                <a href="/student/profile" class="topbar-profile">
                    <img id="studentAvatarImage" class="student-avatar d-none" src="" alt="Student profile">
                    <span id="studentAvatarInitials" class="student-avatar">ST</span>
                    <span class="topbar-profile-copy">
                        <span class="topbar-profile-name d-block" id="studentDisplayName">Student Name</span>
                        <span class="topbar-profile-role d-block">Student account</span>
                    </span>
                    <i class="bi bi-chevron-down small text-secondary"></i>
                </a>
            </div>
        </header>

        @yield('content')

        <footer class="student-footer d-flex flex-wrap justify-content-between gap-2">
            <span>© {{ date('Y') }} <span id="footerInstitute">Student Portal</span></span>
            <span>Stay curious. Keep improving.</span>
        </footer>
    </main>
</div>

@include('student/ai-practice/quiz-dialog')
@stack('scripts')
</body>
</html>