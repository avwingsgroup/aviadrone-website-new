@php($locale = app()->getLocale())
<div x-data="{ lang: false }" @click.outside="lang = false" @keydown.escape="lang = false" class="relative hidden lg:block">
    <button type="button" @click="lang = ! lang" :aria-expanded="lang" aria-controls="language-menu" aria-haspopup="true"
            class="flex min-h-11 items-center gap-2 px-3 font-mono text-[0.675rem] font-medium uppercase tracking-[0.18em] opacity-90 transition-opacity hover:opacity-100">
        <x-lucide-globe class="size-4" aria-hidden="true" />
        <span class="sr-only">{{ __('site.nav.choose_language') }}:</span>
        <span>{{ $locale }}</span>
        <x-lucide-chevron-down class="size-3" aria-hidden="true" />
    </button>
    <ul id="language-menu" x-cloak x-show="lang" x-transition.opacity.duration.150ms
        class="absolute right-0 top-full mt-2 w-52 bg-white py-2 text-navy-900 shadow-2xl shadow-navy-950/20" role="list" aria-label="{{ __('site.nav.language') }}">
        @foreach (locales() as $code => $meta)
            <li>
                <a href="{{ switch_locale_url($code) }}" hreflang="{{ $meta['hreflang'] }}" lang="{{ $code }}" @if ($code === $locale) aria-current="true" @endif
                   @class(['flex items-center justify-between gap-3 px-4 py-2.5 text-sm transition-colors hover:bg-mist-100', 'font-semibold text-navy-700' => $code === $locale])>
                    <span>{{ $meta['native'] }}</span>
                    <span class="flex items-center gap-2 font-mono text-[0.7rem] uppercase text-ink-soft">
                        {{ $code }}
                        @if ($code === $locale)<x-lucide-check class="size-3.5 text-navy-700" aria-hidden="true" />@endif
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</div>
