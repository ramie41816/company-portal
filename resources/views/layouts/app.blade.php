<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('company.app_name') }}</title>
    @php $favicon = config('company.favicon') ?: config('company.logo'); @endphp
    @if ($favicon)
        <link rel="icon" href="{{ asset($favicon) }}">
    @endif
    <script>
        (function() {
            var saved = null;
            try {
                saved = localStorage.getItem('theme');
            } catch (e) {}
            var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @include('partials.theme-vars')

    @if (config('company.login_bg'))
        <style>
            .hero {
                background-image: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('{{ asset(config('company.login_bg')) }}');
            }
        </style>
    @endif

    @stack('styles')
</head>

@php
    $navModules = \App\Support\Navigation::for(
        auth()->user(),
        $groupedTemplates ?? ($sidebarGroups ?? (is_array($templates ?? null) ? $templates : [])),
    );
    $navCurrent = \App\Support\Navigation::current($navModules);
    $authUser = auth()->user();
@endphp

<body>
    <div class="app-shell">
        @include('partials.sidebar')

        <div class="app-main">
            <header class="app-topbar">
                <button type="button" class="icon-btn d-lg-none" data-bs-toggle="offcanvas"
                    data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Open menu">
                    <i class="bi bi-list fs-5"></i>
                </button>

                <div class="topbar-crumb">
                    @if ($navCurrent['page'])
                        @if ($navCurrent['module'])
                            <span class="d-none d-sm-inline">{{ $navCurrent['module'] }}</span>
                            <i class="bi bi-chevron-right d-none d-sm-inline"></i>
                        @endif
                        @if ($navCurrent['action'] ?? null)
                            <span class="d-none d-sm-inline">{{ $navCurrent['page'] }}</span>
                            <i class="bi bi-chevron-right d-none d-sm-inline"></i>
                            <span class="current">{{ $navCurrent['action'] }}</span>
                        @else
                            <span class="current">{{ $navCurrent['page'] }}</span>
                        @endif
                    @elseif (request()->routeIs('profile.*'))
                        <span class="current">My Profile</span>
                    @elseif (request()->routeIs('home'))
                        <span class="current">Home</span>
                    @else
                        <span class="current">{{ config('company.app_name') }}</span>
                    @endif
                </div>

                <div class="ms-auto d-flex align-items-center gap-2">
                    <button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle dark mode">
                        <i data-theme-icon class="bi bi-moon-stars"></i>
                    </button>

                    <div class="dropdown">
                        <a href="#" class="user-menu-toggle dropdown-toggle" data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <span class="avatar">{{ strtoupper($authUser->userInfo?->initials ?: '?') }}</span>
                            <span class="d-none d-md-flex flex-column lh-sm text-start">
                                <span class="fw-semibold small">{{ $authUser->userInfo?->full_name ?: $authUser->email }}</span>
                                <span class="text-muted" style="font-size: .72rem;">{{ $authUser->roleLabel() }}</span>
                            </span>
                            <i class="bi bi-chevron-down small text-muted d-none d-md-inline"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <h6 class="dropdown-header">{{ $authUser->email }}</h6>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('profile.show') }}">
                                    <i class="bi bi-person-gear me-2"></i>My Profile
                                </a>
                            </li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right me-2"></i>Sign out
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <main class="app-content">
                @yield('content')
            </main>
        </div>
    </div>

    <button id="backToTopBtn" type="button" class="btn rounded-circle d-none d-md-flex" aria-label="Back to top">
        <i class="bi bi-arrow-up fs-5"></i>
    </button>

    @stack('scripts')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const backToTopBtn = document.getElementById('backToTopBtn');

            window.addEventListener('scroll', function() {
                backToTopBtn.classList.toggle('show', window.scrollY > 300);
            }, { passive: true });

            backToTopBtn.addEventListener('click', function() {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
    </script>

    @php
        $flashes = [
            'success' => ['icon' => 'success', 'title' => 'Success'],
            'info' => ['icon' => 'info', 'title' => 'Notice'],
            'error' => ['icon' => 'error', 'title' => 'Error'],
        ];
    @endphp
    @foreach ($flashes as $key => $flash)
        @if (session($key))
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: @json($flash['icon']),
                        title: @json($flash['title']),
                        text: @json(session($key)),
                        confirmButtonText: 'OK',
                    });
                });
            </script>
        @endif
    @endforeach
</body>

</html>
