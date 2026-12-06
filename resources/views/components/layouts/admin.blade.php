<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Dashboard' }} · Aviadrones Admin</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('images/brand/favicon-32.png') }}" type="image/png" sizes="32x32">
    @fonts
    @vite(['resources/css/admin.css', 'resources/ts/admin.ts'])
    @livewireStyles
</head>
<body class="h-full" x-data="{ nav: false }" x-on:keydown.escape.window="nav = false">
@php
    $user = auth()->user();
    $newInquiries = \App\Models\Inquiry::where('status', \App\Enums\InquiryStatus::New)->count();
    $groups = [
        'Overview' => [
            ['admin.dashboard', 'layout-dashboard', 'Dashboard', null],
            ['admin.inquiries', 'inbox', 'Inquiries', $newInquiries ?: null],
        ],
        'Content' => [
            ['admin.content', 'file-text', 'Page content', null],
            ['admin.services', 'briefcase', 'Services', null],
            ['admin.industries', 'factory', 'Industries', null],
            ['admin.technologies', 'cpu', 'Technology', null],
            ['admin.experiences', 'history', 'Experience', null],
            ['admin.features', 'list-checks', 'Feature lists', null],
            ['admin.offices', 'building-2', 'Offices & contact', null],
            ['admin.media', 'image', 'Media library', null],
            ['admin.seo', 'search', 'SEO', null],
        ],
    ];
    if ($user?->isAdmin()) {
        $groups['Administration'] = [
            ['admin.settings', 'settings', 'Site settings', null],
            ['admin.users', 'users', 'Users & roles', null],
        ];
    }
@endphp

    {{-- Mobile backdrop --}}
    <div x-cloak x-show="nav" x-transition.opacity class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" x-on:click="nav = false"></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-navy-900 text-navy-100 transition-transform lg:translate-x-0"
           x-bind:class="nav && 'translate-x-0'" aria-label="Admin navigation">
        <div class="flex h-16 items-center gap-3 border-b border-white/10 px-5">
            <img src="{{ asset('images/brand/logo-mark-white.png') }}" alt="" width="32" height="32" class="size-8">
            <div class="leading-tight">
                <p class="font-display text-lg font-semibold uppercase tracking-wider text-white">Aviadrones</p>
                <p class="text-[11px] uppercase tracking-widest text-navy-100/60">Website admin</p>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4">
            @foreach ($groups as $heading => $items)
                <p class="mt-4 px-3 pb-2 text-[11px] font-semibold uppercase tracking-widest text-navy-100/50 first:mt-0">{{ $heading }}</p>
                <ul class="space-y-0.5">
                    @foreach ($items as [$route, $icon, $label, $badge])
                        @php($active = request()->routeIs($route))
                        <li>
                            <a href="{{ route($route) }}" wire:navigate @if ($active) aria-current="page" @endif
                               @class(['group flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition',
                                   'bg-white/10 text-white' => $active, 'text-navy-100/80 hover:bg-white/5 hover:text-white' => ! $active])>
                                @svg('lucide-'.$icon, 'size-4 shrink-0 opacity-80')
                                <span class="flex-1">{{ $label }}</span>
                                @if ($badge)
                                    <span class="rounded-full bg-beacon px-2 py-0.5 text-[11px] font-bold text-navy-950">{{ $badge }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-4 text-xs">
            <a href="{{ route('home', ['locale' => config('site.default_locale')]) }}" target="_blank" rel="noopener"
               class="flex items-center gap-2 text-navy-100/80 hover:text-white">
                @svg('lucide-external-link', 'size-3.5') View website
            </a>
        </div>
    </aside>

    <div class="flex min-h-full flex-col lg:pl-64">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6">
            <button type="button" class="-ml-1 rounded-md p-2 text-slate-600 hover:bg-slate-100 lg:hidden" x-on:click="nav = true" aria-label="Open navigation">
                @svg('lucide-menu', 'size-5')
            </button>
            <h1 class="flex-1 truncate font-display text-xl font-semibold uppercase tracking-wide text-slate-900">{{ $title ?? 'Dashboard' }}</h1>

            <div class="flex items-center gap-3">
                <div class="hidden text-right text-xs leading-tight sm:block">
                    <p class="font-semibold text-slate-800">{{ $user?->name }}</p>
                    <p class="text-slate-500">{{ $user?->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="a-btn-secondary !px-3" title="Sign out">
                        @svg('lucide-log-out', 'size-4')<span class="sr-only sm:not-sr-only">Sign out</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>
    </div>

    {{-- Toasts: $this->dispatch('notify', message: '...', type: 'success|error') --}}
    <div class="pointer-events-none fixed bottom-4 right-4 z-50 flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2" aria-live="polite"
         x-data="{ toasts: [] }"
         x-on:notify.window="const t = { id: Date.now() + Math.random(), message: $event.detail.message, type: $event.detail.type ?? 'success' }; toasts.push(t); setTimeout(() => toasts = toasts.filter(x => x.id !== t.id), 4000)">
        <template x-for="toast in toasts" :key="toast.id">
            <div x-transition class="pointer-events-auto flex items-start gap-3 rounded-lg border bg-white p-3 text-sm shadow-lg"
                 :class="toast.type === 'error' ? 'border-rose-200 text-rose-800' : 'border-emerald-200 text-emerald-800'">
                <span x-text="toast.message" class="flex-1"></span>
                <button type="button" class="text-slate-400 hover:text-slate-600" x-on:click="toasts = toasts.filter(x => x.id !== toast.id)" aria-label="Dismiss">&times;</button>
            </div>
        </template>
    </div>

    @livewireScripts
</body>
</html>
