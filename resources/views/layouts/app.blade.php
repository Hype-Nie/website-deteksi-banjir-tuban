<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <script>
        try {
            const saved = localStorage.getItem('color-scheme');
            if (saved === 'light' || saved === 'dark') {
                document.querySelector('meta[name="color-scheme"]').content = saved;
            }
        } catch (_) {}
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('js-motion');
        }
    </script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Sistem monitoring dan atlas kerawanan banjir Kabupaten Tuban berbasis perbandingan K-Means dan Fuzzy C-Means (n_init=20).">
    <title>@yield('title', 'Peta kerawanan') | Atlas Banjir Tuban</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <style>
        @media (prefers-reduced-motion: no-preference) {
            @view-transition { navigation: auto; }
        }
    </style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&family=IBM+Plex+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="{{ ($page ?? '') === 'map' ? 'is-map-page' : '' }}">
    <a class="skip-link" href="#main">Lewati ke konten utama</a>

    <header class="site-header" id="site-header">
        <div class="header-inner">
            <a class="site-brand" href="{{ route('map') }}">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                        <path d="M3 14.2c2.1 0 2.5-3 4.6-3s2.5 3 4.6 3 2.5-3 4.6-3c1.6 0 2.2 1.6 4.2 2.2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <path d="M3 18.6c2.1 0 2.5-1.8 4.6-1.8s2.5 1.8 4.6 1.8 2.5-1.8 4.6-1.8c1.6 0 2.2 1 4.2 1.3" stroke="currentColor" stroke-opacity="0.52" stroke-width="1.6" stroke-linecap="round"/>
                        <circle cx="12" cy="6.6" r="2.2" fill="var(--low)"/>
                    </svg>
                </span>
                <span class="brand-title">Atlas Banjir Tuban</span>
                <span class="brand-tag">n_init=20</span>
            </a>

            <div class="header-controls">
                <nav class="site-nav" aria-label="Navigasi utama">
                    <button
                        class="menu-button"
                        id="menu-button"
                        type="button"
                        popovertarget="site-menu"
                        popovertargetaction="toggle"
                        aria-controls="site-menu"
                    >
                        <x-icon name="menu" />
                        <span>Menu</span>
                    </button>

                    <ul id="site-menu" class="site-menu" popover="auto">
                        @foreach ([
                            ['map', 'Peta kerawanan'],
                            ['comparison', 'Perbandingan model'],
                            ['dataset', 'Data sampel'],
                            ['prediction', 'Analisis titik'],
                            ['methodology', 'Metodologi'],
                        ] as [$route, $label])
                            <li>
                                <a
                                    href="{{ route($route) }}"
                                    class="nav-link"
                                    @if ($page === $route) aria-current="page" @endif
                                >{{ $label }}</a>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <button class="theme-toggle" id="theme-toggle" type="button">
                    <span class="theme-option-dark">
                        <x-icon name="moon" />
                        <span class="theme-label">Gelap</span>
                        <span class="visually-hidden">Alihkan ke mode gelap</span>
                    </span>
                    <span class="theme-option-light">
                        <x-icon name="sun" />
                        <span class="theme-label">Terang</span>
                        <span class="visually-hidden">Alihkan ke mode terang</span>
                    </span>
                </button>
            </div>
        </div>
    </header>

    <main id="main" class="page-container">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <span>Atlas Banjir Tuban. Wilayah pemantauan: Kabupaten Tuban, Jawa Timur (EPSG:32750 ke WGS 84).</span>
            <nav class="footer-links" aria-label="Tautan ringkas">
                <a href="{{ route('map') }}">Peta</a>
                <a href="{{ route('comparison') }}">Perbandingan</a>
                <a href="{{ route('dataset') }}">Data sampel</a>
                <a href="{{ route('prediction') }}">Analisis titik</a>
                <a href="{{ route('methodology') }}">Metodologi</a>
            </nav>
        </div>
    </footer>

    <div class="toast-feedback" id="toast-feedback" role="status" aria-live="polite"></div>

    @stack('scripts')
</body>
</html>
