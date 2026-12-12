<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta id="theme-color" name="theme-color" content="#f7f5fc">
    <title>{{ $title ?? 'FutureGenius | STEM and AI learning for kids' }}</title>
    <script>
        (() => {
            const savedTheme = localStorage.getItem('futuregenius-theme');
            const theme = savedTheme ?? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

            document.documentElement.dataset.theme = theme;
            document.querySelector('#theme-color')?.setAttribute('content', theme === 'dark' ? '#0d1020' : '#f7f5fc');
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Outfit:wght@500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/futuregenius.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
</head>

<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header">
        <div class="nav-shell">
            <a class="brand" href="{{ route('home') }}"><span
                    class="brand-mark">FG</span><span>Future<span>Genius</span></span></a>
            <button class="nav-toggle" aria-label="Open navigation" aria-expanded="false">☰</button>
            <nav class="main-nav" aria-label="Main navigation">
                <a class="{{ request()->routeIs('courses*') ? 'active' : '' }}"
                    href="{{ route('courses') }}">Courses</a>
                <a class="{{ request()->routeIs('plans') ? 'active' : '' }}" href="{{ route('plans') }}">Membership</a>
                <a class="{{ request()->routeIs('leaderboard') ? 'active' : '' }}"
                    href="{{ route('leaderboard') }}">Leaderboard</a>
                <a class="{{ request()->routeIs('blog*') ? 'active' : '' }}" href="{{ route('blog') }}">Blog</a>
                <a href="{{ route('portfolio') }}">Showcase</a>
                <a class="{{ request()->routeIs('contact*') ? 'active' : '' }}"
                    href="{{ route('contact') }}">Contact</a>
            </nav>
            <div class="nav-actions">
                <button class="theme-toggle" type="button" aria-label="Switch to dark theme" aria-pressed="false">
                    <span class="theme-toggle-icon" aria-hidden="true">☾</span><span
                        class="theme-toggle-label">Dark</span>
                </button>
                @auth
                    <a class="message-shortcut" href="{{ route('workspace.messages') }}" data-message-link
                        aria-label="Messages, {{ $unreadMessageCount }} unread">
                        <span aria-hidden="true">✉</span><span class="unread-count" data-unread-count
                            @if (!$unreadMessageCount) hidden @endif>{{ $unreadMessageCount > 99 ? '99+' : $unreadMessageCount }}</span>
                    </a>
                    <a class="user-chip"
                        href="{{ route('dashboard') }}"><span>{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><b>{{ Str::of(auth()->user()->name)->explode(' ')->first() }}</b></a>
                    <form method="post" action="{{ route('logout') }}">@csrf <button class="text-button">Log out</button>
                    </form>
                @else
                    <a class="text-button" href="{{ route('login') }}">Log in</a><a class="button button-small"
                        href="{{ route('register') }}">Join free</a>
                @endauth
            </div>
        </div>
    </header>
    <main id="main-content">
        @auth
            <nav class="workspace-nav" aria-label="Your workspace">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                @if (in_array(auth()->user()->role, ['admin', 'instructor']))
                    <a href="{{ route('studio.courses') }}">Course studio</a>
                @endif
                @if (auth()->user()->role === 'student')
                    <a href="{{ route('learning.index') }}">My learning</a>
                @endif
                <a href="{{ route('workspace.index') }}">Assignments & classes</a>
                <a href="{{ route('workspace.reports') }}">Performance</a>
                <a href="{{ route('workspace.achievements') }}">Achievements</a>
                <a href="{{ route('workspace.messages') }}" data-message-link
                    aria-label="Messages, {{ $unreadMessageCount }} unread">Messages <span class="unread-count"
                        data-unread-count
                        @if (!$unreadMessageCount) hidden @endif>{{ $unreadMessageCount > 99 ? '99+' : $unreadMessageCount }}</span></a>
                <a href="{{ route('account') }}">Account</a>
                @if (in_array(auth()->user()->role, ['admin', 'student']))
                    <a href="{{ route('payments') }}">Payments</a>
                @endif
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.users') }}">Users & parents</a>
                    <a href="{{ route('admin.settings') }}">Plans & badges</a>
                @endif
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.posts') }}">Publish stories</a><a
                        href="{{ route('admin.messages') }}">Contact inbox</a>
                @endif
            </nav>
        @endauth
        @if (session('success'))
            <div class="toast toast-success" role="status"><span>✓</span>{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="toast toast-error" role="alert"><span>!</span>{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="footer-grid">
            <div><a class="brand brand-light" href="{{ route('home') }}"><span
                        class="brand-mark">FG</span><span>Future<span>Genius</span></span></a>
                <p>Creative STEM and AI learning experiences designed for young minds in Pakistan.</p>
            </div>
            <div>
                <h3>Explore</h3><a href="{{ route('courses') }}">All courses</a><a
                    href="{{ route('plans') }}">Membership plans</a><a href="{{ route('leaderboard') }}">Student
                    stars</a>
            </div>
            <div>
                <h3>Support</h3><a href="{{ route('contact') }}">Contact us</a><a href="{{ route('blog') }}">Learning
                    blog</a><a href="{{ route('register') }}">Create an account</a>
            </div>
            <div>
                <h3>Learning that matters</h3>
                <p class="footer-note">Safe. Creative. Future-ready.</p>
                <p>© {{ now()->year }} FutureGenius</p>
            </div>
        </div>
    </footer>
    <script>
        const navigationToggle = document.querySelector('.nav-toggle');
        const mainNavigation = document.querySelector('.main-nav');
        const themeToggle = document.querySelector('.theme-toggle');
        const themeColor = document.querySelector('#theme-color');

        const refreshThemeToggle = () => {
            const darkMode = document.documentElement.dataset.theme === 'dark';

            themeToggle?.setAttribute('aria-pressed', String(darkMode));
            themeToggle?.setAttribute('aria-label', darkMode ? 'Switch to light theme' : 'Switch to dark theme');
            themeToggle?.querySelector('.theme-toggle-icon').replaceChildren(document.createTextNode(darkMode ? '☀' :
                '☾'));
            themeToggle?.querySelector('.theme-toggle-label').replaceChildren(document.createTextNode(darkMode ?
                'Light' : 'Dark'));
            themeColor?.setAttribute('content', darkMode ? '#0d1020' : '#f7f5fc');
        };

        navigationToggle?.addEventListener('click', () => {
            mainNavigation?.classList.toggle('open');
            navigationToggle.setAttribute('aria-expanded', String(mainNavigation?.classList.contains('open')));
        });

        themeToggle?.addEventListener('click', () => {
            const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';

            document.documentElement.dataset.theme = nextTheme;
            localStorage.setItem('futuregenius-theme', nextTheme);
            refreshThemeToggle();
        });

        refreshThemeToggle();
        @auth
        let unreadRequestRunning = false;
        async function refreshUnreadMessages() {
            if (document.hidden || unreadRequestRunning) return;
            unreadRequestRunning = true;
            try {
                const response = await fetch(@json(route('workspace.messages.unread')), {
                    headers: {
                        'Accept': 'application/json'
                    },
                    cache: 'no-store'
                });
                if (!response.ok) return;
                const payload = await response.json();
                const count = Number(payload.count);
                if (!Number.isSafeInteger(count) || count < 0) return;
                document.querySelectorAll('[data-unread-count]').forEach(badge => {
                    badge.textContent = count > 99 ? '99+' : String(count);
                    badge.hidden = count === 0;
                });
                document.querySelectorAll('[data-message-link]').forEach(link => link.setAttribute('aria-label',
                    `Messages, ${count} unread`));
            } catch {
                /* Preserve the last known count while offline. */ } finally {
                unreadRequestRunning = false;
            }
        }
        window.setInterval(refreshUnreadMessages, 30000);
        document.addEventListener('visibilitychange', refreshUnreadMessages);
        window.addEventListener('pageshow', refreshUnreadMessages);
        @endauth
    </script>
</body>

</html>
