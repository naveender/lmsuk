@php
    $theme = session('theme', 'light');
    $user = auth()->user();

    $mathSubject = \App\Models\Subject::where('title', 'like', '%math%')->first();
    $englishSubject = \App\Models\Subject::where('title', 'like', '%english%')->first();
    $vrSubject = \App\Models\Subject::where('title', 'like', '%verbal%')->first();

    $mathUrl = $mathSubject ? route('student.videolessonscategories', ['subject_id' => $mathSubject->id]) : route('student.videolessonscategories');
    $englishUrl = $englishSubject ? route('student.videolessonscategories', ['subject_id' => $englishSubject->id]) : route('student.videolessonscategories');
    $vrUrl = $vrSubject ? route('student.videolessonscategories', ['subject_id' => $vrSubject->id]) : route('student.videolessonscategories');

    $isLessonsActive = request()->routeIs('student.videolessonscategories') || request()->routeIs('student.videolessonslist');
    $currentSubjectId = request('subject_id');
@endphp

<!-- Mobile Overlay Backdrop -->
<div class="sidebar-overlay-backdrop" id="studentSidebarOverlay"></div>

<!-- BEGIN: Student Main Menu -->
<div class="main-menu menu-fixed modern-sidebar student-sidebar" id="studentSidebar">

    <!-- Sidebar Header (Logo) -->
    <div class="sidebar-header student-sidebar-header text-center">
        <a href="{{ route('student.dashboard') }}" class="sidebar-logo-link justify-content-center w-100">
            <img src="{{ asset('theme/app-assets/images/logo/Aspire-Learner-Full-Logo.png') }}"
                 alt="Aspire Learners" class="student-logo-img">
        </a>
    </div>

    <!-- Scrollable Menu Content -->
    <div class="sidebar-menu-content student-menu-content">
        <ul class="menu-items" id="studentMenuList">

            <!-- 1. Dashboard -->
            <li class="menu-item-wrapper {{ request()->routeIs('student.dashboard') ? 'active' : '' }}" data-title="Dashboard">
                <a href="{{ route('student.dashboard') }}" class="menu-link">
                    <i class="feather icon-home"></i>
                    <span class="menu-text">Dashboard</span>
                </a>
            </li>

            <!-- 2. Lessons (with expandable submenu) -->
            <li class="menu-item-wrapper has-submenu {{ $isLessonsActive ? 'open active' : '' }}" data-title="Lessons">
                <a href="{{ route('student.videolessonscategories') }}" class="menu-link" id="studentLessonsLink">
                    <i class="feather icon-book-open"></i>
                    <span class="menu-text">Lessons</span>
                    <span class="submenu-arrow-wrapper ml-auto" id="studentLessonsArrowBtn" title="Toggle lessons list">
                        <i class="feather icon-chevron-down submenu-arrow"></i>
                    </span>
                </a>
                <ul class="submenu-items student-submenu">
                    <!-- English -->
                    <li class="{{ ($englishSubject && $currentSubjectId == $englishSubject->id) ? 'active' : '' }}">
                        <a href="{{ $englishUrl }}" class="menu-link">
                            <span class="subject-dot dot-red"></span>
                            <span class="menu-text">English</span>
                        </a>
                    </li>
                    <!-- Maths -->
                    <li class="{{ ($mathSubject && $currentSubjectId == $mathSubject->id) ? 'active' : '' }}">
                        <a href="{{ $mathUrl }}" class="menu-link">
                            <span class="subject-dot dot-blue"></span>
                            <span class="menu-text">Maths</span>
                        </a>
                    </li>
                    <!-- Verbal Reasoning -->
                    <li class="{{ ($vrSubject && $currentSubjectId == $vrSubject->id) ? 'active' : '' }}">
                        <a href="{{ $vrUrl }}" class="menu-link">
                            <span class="subject-dot dot-yellow"></span>
                            <span class="menu-text">Verbal Reasoning</span>
                        </a>
                    </li>
                </ul>
            </li>

            <!-- 3. Analytics -->
            <li class="menu-item-wrapper {{ request()->routeIs('student.analytics*') ? 'active' : '' }}" data-title="Analytics">
                <a href="{{ route('student.analytics') }}" class="menu-link">
                    <i class="feather icon-bar-chart-2"></i>
                    <span class="menu-text">Analytics</span>
                </a>
            </li>

            <!-- 4. Assessments -->
            <li class="menu-item-wrapper {{ (request()->routeIs('student.assessments*') || request()->routeIs('student.attempts*')) ? 'active' : '' }}" data-title="Assessments">
                <a href="{{ route('student.assessments') }}" class="menu-link">
                    <i class="feather icon-target"></i>
                    <span class="menu-text">Assessments</span>
                </a>
            </li>

            <!-- 5. Focus Areas -->
            <li class="menu-item-wrapper {{ request()->routeIs('student.focusareas*') ? 'active' : '' }}" data-title="Focus Areas">
                <a href="{{ route('student.focusareas') }}" class="menu-link">
                    <i class="feather icon-crosshair"></i>
                    <span class="menu-text">Focus Areas</span>
                </a>
            </li>

            <!-- 6. Centre Test Scores -->
            <li class="menu-item-wrapper {{ request()->routeIs('student.centretestscores*') ? 'active' : '' }}" data-title="Centre Test Scores">
                <a href="{{ route('student.centretestscores') }}" class="menu-link">
                    <i class="feather icon-award"></i>
                    <span class="menu-text">Centre Test Scores</span>
                </a>
            </li>

            <!-- 7. Weekly Test -->
            <li class="menu-item-wrapper {{ request()->routeIs('student.weeklytests*') ? 'active' : '' }}" data-title="Weekly Test">
                <a href="{{ route('student.weeklytests') }}" class="menu-link">
                    <i class="feather icon-calendar"></i>
                    <span class="menu-text">Weekly Test</span>
                </a>
            </li>

            <!-- 8. Announcements -->
            <li class="menu-item-wrapper {{ request()->routeIs('student.announcements*') ? 'active' : '' }}" data-title="Announcements">
                <a href="{{ route('student.announcements') }}" class="menu-link">
                    <i class="feather icon-volume-2"></i>
                    <span class="menu-text">Announcements</span>
                </a>
            </li>

        </ul>
    </div>

    <!-- Bottom User Profile Card -->
    <div class="student-sidebar-footer">
        <div class="student-profile-strip">
            <div class="d-flex align-items-center">
                <img src="{{ asset('/theme/app-assets/images/portrait/small/avatar-s-11.jpg') }}"
                     alt="{{ $user->name ?? 'Student' }}" class="student-strip-avatar">
                <div class="student-strip-meta">
                    <span class="student-strip-name">{{ $user->name ?? 'Student User' }}</span>
                    <span class="student-strip-role">Student</span>
                </div>
                <a href="{{ route('account.index') }}" class="student-strip-settings ml-auto" title="Account Settings">
                    <i class="feather icon-settings"></i>
                </a>
            </div>
        </div>

        <!-- Decorative Ribbon & Slogan -->
        <div class="student-sidebar-brand-wave">
            <svg class="brand-wave-svg" viewBox="0 0 260 66" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <!-- Golden Yellow Wave -->
                <path d="M0 44C44 37 92 48 144 41C194 34 228 42 260 39V66H0V44Z" fill="#FBDA33" fill-opacity="0.92"/>
                <!-- Vibrant Red Wave -->
                <path d="M0 49C52 43 106 53 162 46C208 40 236 47 260 45V66H0V49Z" fill="#FA2833" fill-opacity="0.94"/>
                <!-- Vibrant Blue Wave -->
                <path d="M0 54C60 50 116 58 176 52C218 48 242 53 260 51V66H0V54Z" fill="#2477F9" fill-opacity="0.98"/>
            </svg>
            <div class="brand-slogan-wrap">
                <span class="brand-slogan-text">Learn <span class="brand-slogan-dot" aria-hidden="true">&middot;</span> Practice <span class="brand-slogan-dot" aria-hidden="true">&middot;</span> Grow</span>
            </div>
        </div>
    </div>

</div>

<!-- Submenu Toggle Script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var arrowBtn = document.getElementById('studentLessonsArrowBtn');
        if (arrowBtn) {
            arrowBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var parent = arrowBtn.closest('.has-submenu');
                if (parent) {
                    parent.classList.toggle('open');
                }
            });
        }

        // Mobile drawer backdrop click
        var overlay = document.getElementById('studentSidebarOverlay');
        if (overlay) {
            overlay.addEventListener('click', function() {
                var sb = document.getElementById('studentSidebar');
                if (sb) sb.classList.remove('mobile-open');
                overlay.classList.remove('visible');
                document.body.classList.remove('sidebar-open-no-scroll');
            });
        }
    });
</script>
