@props(['overHero' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <script>document.documentElement.classList.replace('no-js', 'js')</script>

    @include('partials.seo')

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('images/brand/favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#0b395a">

    {{ $head ?? '' }}

    @fonts
    @vite(['resources/css/app.css', 'resources/ts/app.ts'])
    @livewireStyles

    @include('partials.analytics')
</head>
<body class="min-h-dvh overflow-x-clip">
    <a href="#main" class="sr-only z-[100] bg-navy-900 px-4 py-3 text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
        {{ __('site.skip_to_content') }}
    </a>

    @include('partials.header', ['overHero' => $overHero])

    <main id="main" tabindex="-1" class="outline-none">
        {{ $slot }}
    </main>

    @include('partials.footer')

    @livewireScripts
</body>
</html>
