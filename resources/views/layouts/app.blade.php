<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>RootCircle | @yield('title', 'Home')</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --rc-green:      #2d6a4f;
            --rc-green-mid:  #40916c;
            --rc-green-light:#52b788;
            --rc-bg:         #f1f8f4;
        }

        body { background-color: var(--rc-bg); font-family: 'Segoe UI', sans-serif; }

        /* ── Navbar ── */
        .navbar-rc { background-color: var(--rc-green); }
        .navbar-rc .navbar-brand,
        .navbar-rc .nav-link { color: #fff !important; white-space: nowrap; }
        .navbar-rc .nav-link { font-size: .95rem; padding-left: .65rem; padding-right: .65rem; }
        .navbar-rc .nav-link:hover { color: #d8f3dc !important; }
        .navbar-rc .nav-link.active { font-weight: 600; color: #fff !important; border-bottom: 2px solid #d8f3dc; }
        .navbar-rc .navbar-toggler-icon { filter: invert(1); }
        .navbar-logo { width: 34px; height: 34px; object-fit: contain; border-radius: 6px; background: #fff; padding: 2px; }

        /* ── Buttons ── */
        .btn-rc          { background-color: var(--rc-green);      color: #fff; border: none; }
        .btn-rc:hover    { background-color: var(--rc-green-mid);  color: #fff; }
        .btn-rc-outline  { border: 2px solid var(--rc-green); color: var(--rc-green); background: transparent; }
        .btn-rc-outline:hover { background-color: var(--rc-green); color: #fff; }

        /* ── Cards ── */
        .card { border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,.07); }
        .card-header-rc { background-color: var(--rc-green); color: #fff; border-radius: 12px 12px 0 0 !important; }

        /* ── Misc ── */
        .avatar-lg { width: 110px; height: 110px; object-fit: cover; border-radius: 50%; border: 4px solid var(--rc-green-light); }
        .avatar-sm { width: 40px;  height: 40px;  object-fit: cover; border-radius: 50%; }
        .text-rc   { color: var(--rc-green) !important; }
        .bg-rc-light { background-color: #d8f3dc; }
        .post-image { width: 100%; max-height: 420px; object-fit: cover; border-radius: 8px; }
    </style>

    @stack('styles')
</head>
<body>

<!-- ══════════ Navbar ══════════ -->
<nav class="navbar navbar-expand-lg navbar-rc shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold fs-4 d-flex align-items-center text-nowrap" href="{{ route('dashboard') }}">
            <img src="{{ '/LOGO_RootCircle/RootCircle.png' }}" alt="RootCircle" class="navbar-logo me-2">
            RootCircle
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            @auth
            <ul class="navbar-nav me-auto align-items-lg-center gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                       href="{{ route('dashboard') }}">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('feed.*') ? 'active' : '' }}"
                       href="{{ route('feed.index') }}">My Feed</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('posts.*') ? 'active' : '' }}"
                       href="{{ route('posts.index') }}">Plant Posts</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('collections.*') || request()->routeIs('plants.*') || request()->routeIs('growth-logs.*') || request()->routeIs('care-schedules.*') || request()->routeIs('propagations.*') ? 'active' : '' }}"
                       href="{{ route('collections.index') }}">My Garden</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('health-cases.*') ? 'active' : '' }}"
                       href="{{ route('health-cases.index') }}">Health</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('nurseries.*') || request()->routeIs('nursery.*') ? 'active' : '' }}"
                       href="{{ route('nurseries.index') }}">Nurseries</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ request()->routeIs('listings.*') || request()->routeIs('exchanges.*') || request()->routeIs('adoptions.*') || request()->routeIs('plant-requests.*') ? 'active' : '' }}"
                       href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Marketplace</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="{{ route('listings.index') }}">Browse Marketplace</a></li>
                        <li><a class="dropdown-item" href="{{ route('listings.create') }}">Create Listing</a></li>
                        <li><a class="dropdown-item" href="{{ route('listings.mine') }}">My Listings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('exchanges.index') }}">Exchanges</a></li>
                        <li><a class="dropdown-item" href="{{ route('adoptions.index') }}">Adoptions</a></li>
                        <li><a class="dropdown-item" href="{{ route('plant-requests.index') }}">Plant Requests</a></li>
                    </ul>
                </li>
                @if(auth()->user()?->role === 'admin')
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}"
                       href="{{ route('admin.dashboard') }}">Admin</a>
                </li>
                @endif
            </ul>

            <ul class="navbar-nav ms-auto align-items-lg-center gap-3">
                @php
                    $unreadMessages = auth()->user()->unreadMessagesCount();
                    $unreadNotifications = auth()->user()->unreadNotificationsCount();
                @endphp
                <li class="nav-item">
                    <a class="nav-link px-2 {{ request()->routeIs('search.*') ? 'fw-bold' : '' }}"
                       href="{{ route('search.index') }}" title="Search" aria-label="Search">
                        <i class="bi bi-search fs-5"></i>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-2 position-relative {{ request()->routeIs('messages.*') ? 'fw-bold' : '' }}"
                       href="{{ route('messages.index') }}" title="Messages" aria-label="Messages">
                        <i class="bi bi-envelope fs-5"></i>
                        @if($unreadMessages > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.6rem;">
                                {{ $unreadMessages > 99 ? '99+' : $unreadMessages }}
                            </span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-2 position-relative {{ request()->routeIs('notifications.*') ? 'fw-bold' : '' }}"
                       href="{{ route('notifications.index') }}" title="Notifications" aria-label="Notifications">
                        <i class="bi bi-bell fs-5"></i>
                        @if($unreadNotifications > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark" style="font-size:.6rem;">
                                {{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}
                            </span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link p-0 d-flex align-items-center"
                       href="{{ route('profile.show') }}"
                       title="{{ auth()->user()->name }}"
                       aria-label="Profile ({{ auth()->user()->name }})">
                        @if(auth()->user()->profile_picture)
                            <img src="{{ chr(47) . auth()->user()->profile_picture }}"
                                 class="avatar-sm border border-2 border-light" alt="{{ auth()->user()->name }}">
                        @else
                            <i class="bi bi-person-circle fs-3"></i>
                        @endif
                    </a>
                </li>
            </ul>
            @endauth
        </div>
    </div>
</nav>
<!-- ══════════════════════════════ -->

<main class="container py-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @yield('content')
</main>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
