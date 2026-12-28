<!DOCTYPE html>
<html lang="en" wire:ignore.self>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Form Generator')</title>
    <meta name="description" content="@yield('meta_description', 'Build professional forms without the bloat. Drag, drop, done. Track every submission with live analytics.')">
    <meta name="keywords" content="@yield('meta_keywords', 'form builder, form generator, drag and drop form, online forms, live analytics, surveys')">
    <meta name="robots" content="@yield('meta_robots', 'index, follow')">
    <link rel="canonical" href="@yield('canonical_url', request()->url())">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="@yield('canonical_url', request()->url())">
    <meta property="og:title" content="@yield('title', 'Form Generator - Simple Forms, Powerful Insights')">
    <meta property="og:description" content="@yield('meta_description', 'Build professional forms without the bloat. Drag, drop, done. Track every submission with live analytics.')">
    <meta property="og:image" content="@yield('og_image', asset('og-image.png'))">
    <meta property="og:site_name" content="Form Generator">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="@yield('canonical_url', request()->url())">
    <meta name="twitter:title" content="@yield('title', 'Form Generator - Simple Forms, Powerful Insights')">
    <meta name="twitter:description" content="@yield('meta_description', 'Build professional forms without the bloat. Drag, drop, done. Track every submission with live analytics.')">
    <meta name="twitter:image" content="@yield('og_image', asset('og-image.png'))">

    <!-- JSON-LD Structured Data -->
    @yield('json_ld')

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="shortcut icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    {{-- Apply dark mode immediately (before CSS paint) to prevent FOUC / flashbang --}}
    <script>
        (function() {
            var html = document.documentElement;
            var t = localStorage.getItem('theme');
            var dark = t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches);
            if (dark) {
                html.classList.add('dark');
                html.style.colorScheme = 'dark';
            } else {
                html.style.colorScheme = 'light';
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    @stack('head')
</head>

<body
    class="font-sans antialiased bg-neutral-50 dark:bg-neutral-900 text-neutral-900 dark:text-neutral-100 transition-colors duration-300">

    <!-- Header -->
    <header
        class="border-b border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-950 transition-colors duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 sm:py-6">
            <nav class="flex justify-between items-center">
                <a href="/" class="text-base sm:text-lg font-semibold tracking-tight whitespace-nowrap">FORM / GENERATOR</a>
                <div class="flex items-center gap-2 sm:gap-4">
                    <!-- Dark Mode Toggle -->
                    <button id="themeToggle"
                        class="p-2 rounded border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition-all duration-200"
                        aria-label="Toggle dark mode">
                        <svg class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z">
                            </path>
                        </svg>
                        <svg class="w-5 h-5 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z">
                            </path>
                        </svg>
                    </button>
                    @yield('nav-actions')
                </div>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    @yield('content')

    @stack('scripts')
</body>

</html>
