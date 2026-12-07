{{-- Shared sidebar. $navModules comes from App\Support\Navigation (see layouts/app.blade.php). --}}
<aside class="app-sidebar offcanvas-lg offcanvas-start" id="appSidebar" tabindex="-1" aria-label="Main navigation">
    <div class="app-sidebar-inner">
        <div class="d-flex align-items-center">
            <a href="{{ route('home') }}" class="sidebar-brand flex-grow-1">
                @if (config('company.logo'))
                    <img src="{{ asset(config('company.logo')) }}" alt="{{ config('company.name') }}" height="32"
                        class="brand-logo">
                @else
                    <span class="sidebar-brand-mark"><i class="bi bi-buildings"></i></span>
                @endif

                @if (config('company.show_name') || !config('company.logo'))
                    <span class="text-truncate">{{ config('company.name') }}</span>
                @endif
            </a>
            <button type="button" class="btn-close me-3 d-lg-none" data-bs-dismiss="offcanvas"
                data-bs-target="#appSidebar" aria-label="Close menu"></button>
        </div>

        <nav class="sidebar-nav">
            <a href="{{ route('home') }}" class="sidebar-link {{ request()->routeIs('home') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i>
                <span>Home</span>
            </a>

            @if (count($navModules))
                <div class="sidebar-heading mt-2">Modules</div>
            @endif

            @foreach ($navModules as $module)
                <div class="sidebar-group {{ $module['active'] ? 'is-active' : '' }}">
                    <button type="button" class="sidebar-link" data-bs-toggle="collapse"
                        data-bs-target="#{{ $module['id'] }}"
                        aria-expanded="{{ $module['active'] ? 'true' : 'false' }}"
                        aria-controls="{{ $module['id'] }}">
                        <i class="bi {{ $module['icon'] }}"></i>
                        <span>{{ $module['label'] }}</span>
                        <i class="bi bi-chevron-right sidebar-chevron"></i>
                    </button>

                    <ul class="sidebar-sub collapse {{ $module['active'] ? 'show' : '' }}" id="{{ $module['id'] }}">
                        @foreach ($module['children'] as $child)
                            <li>
                                <a href="{{ $child['url'] }}" class="{{ $child['active'] ? 'active' : '' }}"
                                    @if ($child['active']) aria-current="page" @endif>
                                    <span class="text-truncate">{{ $child['label'] }}</span>
                                    @if ($child['badge'])
                                        <span class="badge bg-warning text-dark"
                                            title="{{ $child['badge'] }} pending">{{ $child['badge'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="sidebar-footer">
            <a href="{{ route('profile.show') }}"
                class="sidebar-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <i class="bi bi-person-circle"></i>
                <span>My Profile</span>
            </a>
        </div>
    </div>
</aside>
