<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Sign in' }} · Aviadrones Admin</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    @fonts
    @vite(['resources/css/admin.css', 'resources/ts/admin.ts'])
    @livewireStyles
</head>
<body class="flex min-h-full items-center justify-center bg-navy-950 bg-[radial-gradient(ellipse_at_top,var(--color-navy-700),transparent_60%)] px-4 py-12">
    <main class="w-full max-w-sm">
        <a href="{{ route('home', ['locale' => config('site.default_locale')]) }}" class="mx-auto mb-8 block w-48">
            <img src="{{ asset('images/brand/logo-white.png') }}" alt="Aviadrones & Energy" width="418" height="144" class="h-auto w-full">
        </a>
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>
