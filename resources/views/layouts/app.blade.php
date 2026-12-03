<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Unix_system')</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/OIP (4).jpg') }}">
    <link rel="stylesheet" href="{{ asset('styles/style.css') }}">
    @stack('styles')
</head>
<body>

<header class="site-header">
    <div class="header-inner">
        <a href="{{ route('home') }}" class="brand-mark">
            <svg class="brand-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="4 17 10 11 4 5"></polyline>
                <line x1="12" y1="19" x2="20" y2="19"></line>
            </svg>
            <span class="brand-name">Unix_system</span>
        </a>

        <nav class="navbar" aria-label="Головна навігація">
            <button
                type="button"
                class="burger-menu"
                aria-label="Відкрити меню"
                aria-expanded="false"
                aria-controls="primary-nav"
            >
                <span></span>
                <span></span>
                <span></span>
            </button>
            <div class="nav-links" id="primary-nav">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'is-active' : '' }}">Головна</a>
                <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'is-active' : '' }}">Про нас</a>
                <a href="{{ route('contact.index') }}" class="{{ request()->routeIs('contact.*') ? 'is-active' : '' }}">Контакти</a>
                <a href="{{ route('login') }}" class="{{ request()->routeIs('login*') ? 'is-active' : '' }}">Вхід</a>
            </div>
        </nav>
    </div>
</header>

<div class="site-body">
    @yield('content')
</div>

<footer class="footer">
    <div class="footer-inner">
        <p>© {{ date('Y') }} Unix_system</p>
        <p class="footer-meta">Навчальний довідник · UNIX та Linux</p>
    </div>
</footer>

<script src="{{ asset('scripts/script.js') }}"></script>
@stack('scripts')
</body>
</html>
