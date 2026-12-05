<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title', 'GiftRoll') · GiftRoll</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (config('app.google_site_verification'))
        <meta name="google-site-verification" content="{{ config('app.google_site_verification') }}">
    @endif
</head>
<body class="theme-@yield('theme', 'evergreen')">
    <div class="site-shell">
        <header class="site-header">
            <a class="brand" href="{{ route('home') }}" aria-label="GiftRoll home">
                <span class="brand-mark" aria-hidden="true">g</span>
                <span>giftroll</span>
            </a>
            <span class="header-note">A little magic for your gift exchange</span>
        </header>

        <main>
            @yield('content')
        </main>

        <footer class="site-footer">
            <span>
                <a class="underline" href="https://github.com/JoannaCodes">@JoannaCodes</a>
                · <a class="underline" href="https://github.com/JoannaCodes/GiftRoll/releases">Releases</a>
                · <a class="underline" href="https://github.com/JoannaCodes/GiftRoll/tags">Version tags</a>
            </span>
            <span>Free to use · No accounts</span>
        </footer>
    </div>
</body>
</html>
