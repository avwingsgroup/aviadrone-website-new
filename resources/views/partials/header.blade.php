@php
    $services = content()->services();
    $current = request()->route()?->getName();
    $locale = app()->getLocale();
    $is = fn (string ...$names) => in_array($current, $names, true);
    $operations = [
        ['route' => 'operations', 'anchor' => '#model', 'label' => __('site.nav.operational_model'), 'icon' => 'route'],
        ['route' => 'operations', 'anchor' => '#field', 'label' => __('site.nav.field_capability'), 'icon' => 'map-pinned'],
        ['route' => 'compliance', 'anchor' => '', 'label' => __('site.nav.compliance'), 'icon' => 'badge-check'],
        ['route' => 'experience', 'anchor' => '', 'label' => __('site.nav.experience'), 'icon' => 'history'],
    ];
@endphp

<header
    x-data="siteHeader(@js($overHero))"
    @keydown.escape.window="open = false"
    @class(['fixed inset-x-0 top-0 z-50 transition-colors duration-500 ease-flight', 'text-white' => $overHero, 'text-navy-900 shadow-[0_1px_0_rgb(11_57_90/0.08)]' => ! $overHero])
    :class="{ 'text-navy-900 shadow-[0_1px_0_rgb(11_57_90/0.08)]': solid, 'text-white': ! solid }"
>
    {{-- Solid background lives on its own layer: a backdrop-filter on the header itself would
         become the containing block for the fixed mobile drawer and collapse it to zero height. --}}
    <div @class(['pointer-events-none absolute inset-0 -z-10 bg-mist-100/95 backdrop-blur-md transition-opacity duration-500 ease-flight', 'opacity-0' => $overHero])
         :class="{ 'opacity-0': ! solid }" aria-hidden="true"></div>
    <div class="container-site flex h-20 items-center justify-between gap-6">
        {{-- Logo (white over the hero, navy elsewhere) --}}
        <a href="{{ lroute('home') }}" class="relative block shrink-0" aria-label="{{ setting('company_name', 'Aviadrones & Energy') }} — {{ __('site.nav.home') }}">
            <x-brand-lockup @class(['transition-opacity duration-300', 'opacity-0' => $overHero]) x-bind:class="solid ? 'opacity-100' : 'opacity-0'" />
            <x-brand-lockup variant="white" @class(['absolute inset-0 transition-opacity duration-300', 'opacity-0' => ! $overHero]) x-bind:class="solid ? 'opacity-0' : 'opacity-100'" />
        </a>

        {{-- Desktop navigation --}}
        <nav aria-label="{{ __('site.nav.main') }}" class="hidden lg:block">
            <ul class="flex items-center gap-0.5 whitespace-nowrap font-display text-[0.72rem] font-medium uppercase tracking-[0.06em] xl:text-[0.765rem]">
                <li>
                    <a href="{{ lroute('about') }}" @class(['relative px-3 py-2 transition-opacity hover:opacity-100', 'opacity-100' => $is('about'), 'opacity-80' => ! $is('about')]) @if ($is('about')) aria-current="page" @endif>{{ __('site.nav.about') }}</a>
                </li>

                {{-- Services mega menu --}}
                <li x-data="{ menu: false }" @mouseenter="menu = true" @mouseleave="menu = false" @focusout="if (! $el.contains($event.relatedTarget)) menu = false" class="relative">
                    <button type="button" @click="menu = ! menu" :aria-expanded="menu" aria-controls="menu-services" @class(['flex items-center gap-1.5 px-3 py-2 uppercase tracking-[0.06em] transition-opacity hover:opacity-100', 'opacity-100' => $is('services.index', 'services.show'), 'opacity-80' => ! $is('services.index', 'services.show')])>
                        {{ __('site.nav.services') }}
                        <x-lucide-chevron-down class="size-3.5 transition-transform" ::class="menu && 'rotate-180'" aria-hidden="true" />
                    </button>
                    <div id="menu-services" x-cloak x-show="menu" x-transition.opacity.duration.200ms class="absolute left-1/2 top-full w-[40rem] -translate-x-1/2 pt-4">
                        <div class="grid grid-cols-2 gap-px overflow-hidden bg-navy-900/10 text-navy-900 shadow-2xl shadow-navy-950/20">
                            @foreach ($services as $service)
                                <a href="{{ lroute('services.show', ['service' => $service->slug]) }}" class="group flex items-start gap-4 bg-white p-5 normal-case tracking-normal transition-colors hover:bg-mist-100">
                                    <span class="grid size-10 shrink-0 place-items-center bg-navy-50 text-navy-700 transition-colors group-hover:bg-navy-700 group-hover:text-white">
                                        @svg('lucide-'.$service->icon, 'size-5', ['aria-hidden' => 'true'])
                                    </span>
                                    <span>
                                        <span class="block font-display text-base font-medium uppercase tracking-[0.08em] text-navy-900">{{ $service->t('title') }}</span>
                                        <span class="mt-1 line-clamp-2 block font-sans text-[0.82rem] font-normal leading-snug text-ink-soft">{{ $service->t('summary') }}</span>
                                    </span>
                                </a>
                            @endforeach
                            <a href="{{ lroute('services.index') }}" class="col-span-2 flex items-center justify-between bg-navy-900 px-5 py-4 text-sm text-white transition-colors hover:bg-navy-700">
                                {{ __('site.nav.all_services') }}
                                <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                            </a>
                        </div>
                    </div>
                </li>

                <li>
                    <a href="{{ lroute('industries') }}" @class(['relative px-3 py-2 transition-opacity hover:opacity-100', 'opacity-100' => $is('industries'), 'opacity-80' => ! $is('industries')]) @if ($is('industries')) aria-current="page" @endif>{{ __('site.nav.industries') }}</a>
                </li>
                <li>
                    <a href="{{ lroute('technology') }}" @class(['relative px-3 py-2 transition-opacity hover:opacity-100', 'opacity-100' => $is('technology'), 'opacity-80' => ! $is('technology')]) @if ($is('technology')) aria-current="page" @endif>{{ __('site.nav.technology') }}</a>
                </li>

                {{-- Operations dropdown --}}
                <li x-data="{ menu: false }" @mouseenter="menu = true" @mouseleave="menu = false" @focusout="if (! $el.contains($event.relatedTarget)) menu = false" class="relative">
                    <button type="button" @click="menu = ! menu" :aria-expanded="menu" aria-controls="menu-operations" @class(['flex items-center gap-1.5 px-3 py-2 uppercase tracking-[0.06em] transition-opacity hover:opacity-100', 'opacity-100' => $is('operations', 'compliance', 'experience'), 'opacity-80' => ! $is('operations', 'compliance', 'experience')])>
                        {{ __('site.nav.operations') }}
                        <x-lucide-chevron-down class="size-3.5 transition-transform" ::class="menu && 'rotate-180'" aria-hidden="true" />
                    </button>
                    <div id="menu-operations" x-cloak x-show="menu" x-transition.opacity.duration.200ms class="absolute left-0 top-full w-72 pt-4">
                        <ul class="divide-y divide-navy-900/10 bg-white text-navy-900 shadow-2xl shadow-navy-950/20">
                            @foreach ($operations as $item)
                                <li>
                                    <a href="{{ lroute($item['route']).$item['anchor'] }}" class="group flex items-center gap-3 px-5 py-4 text-sm transition-colors hover:bg-mist-100">
                                        @svg('lucide-'.$item['icon'], 'size-4 text-navy-500 group-hover:text-navy-800', ['aria-hidden' => 'true'])
                                        {{ $item['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </li>

                <li>
                    <a href="{{ lroute('contact') }}" @class(['relative px-3 py-2 transition-opacity hover:opacity-100', 'opacity-100' => $is('contact'), 'opacity-80' => ! $is('contact')]) @if ($is('contact')) aria-current="page" @endif>{{ __('site.nav.contact') }}</a>
                </li>
            </ul>
        </nav>

        <div class="flex items-center gap-2">
            @include('partials.language-switcher')

            <a href="{{ lroute('contact') }}" @class(['hidden min-h-11 items-center gap-2 whitespace-nowrap border px-5 font-display text-[0.72rem] font-medium uppercase tracking-[0.06em] transition-colors xl:inline-flex', 'border-white/50 text-white hover:bg-white hover:text-navy-900' => $overHero, 'border-navy-700 bg-navy-700 text-white hover:bg-navy-900' => ! $overHero])
               :class="{ 'border-navy-700 bg-navy-700 text-white hover:bg-navy-900': solid, 'border-white/50 text-white hover:bg-white hover:text-navy-900': ! solid }">
                {{ __('site.actions.request_consultation') }}
            </a>

            <button type="button" class="grid size-11 place-items-center lg:hidden" @click="open = ! open" :aria-expanded="open" aria-controls="mobile-menu">
                <span class="sr-only" x-text="open ? @js(__('site.nav.close_menu')) : @js(__('site.nav.open_menu'))">{{ __('site.nav.open_menu') }}</span>
                <x-lucide-menu class="size-6" x-show="! open" aria-hidden="true" />
                <x-lucide-x class="size-6" x-cloak x-show="open" aria-hidden="true" />
            </button>
        </div>
    </div>

    {{-- Mobile drawer --}}
    <div id="mobile-menu" x-cloak x-show="open" x-transition.opacity.duration.300ms class="fixed inset-x-0 bottom-0 top-20 overflow-y-auto bg-navy-950 bg-topo text-white lg:hidden">
        <nav aria-label="{{ __('site.nav.main') }}" class="container-site py-8">
            <ul class="space-y-1 font-display text-[0.6rem] font-light uppercase tracking-[0.08em]">
                <li><a href="{{ lroute('home') }}" class="block border-b border-white/10 py-3">{{ __('site.nav.home') }}</a></li>
                <li><a href="{{ lroute('about') }}" class="block border-b border-white/10 py-3">{{ __('site.nav.about') }}</a></li>
                <li x-data="{ sub: false }" class="border-b border-white/10">
                    <button type="button" @click="sub = ! sub" :aria-expanded="sub" class="flex w-full items-center justify-between py-3 uppercase">
                        {{ __('site.nav.services') }}
                        <x-lucide-plus class="size-3 transition-transform" ::class="sub && 'rotate-45'" aria-hidden="true" />
                    </button>
                    <ul x-show="sub" x-collapse class="space-y-1 pb-4 font-sans text-[0.5rem] normal-case tracking-normal text-white/80">
                        @foreach ($services as $service)
                            <li><a href="{{ lroute('services.show', ['service' => $service->slug]) }}" class="flex items-center gap-2 py-2">@svg('lucide-'.$service->icon, 'size-3 text-signal-300', ['aria-hidden' => 'true']) {{ $service->t('title') }}</a></li>
                        @endforeach
                        <li><a href="{{ lroute('services.index') }}" class="flex items-center gap-2 py-2 text-white">{{ __('site.nav.all_services') }} <x-lucide-arrow-right class="size-3" aria-hidden="true" /></a></li>
                    </ul>
                </li>
                <li><a href="{{ lroute('industries') }}" class="block border-b border-white/10 py-3">{{ __('site.nav.industries') }}</a></li>
                <li><a href="{{ lroute('technology') }}" class="block border-b border-white/10 py-3">{{ __('site.nav.technology') }}</a></li>
                <li><a href="{{ lroute('operations') }}" class="block border-b border-white/10 py-3">{{ __('site.nav.operations') }}</a></li>
                <li><a href="{{ lroute('compliance') }}" class="block border-b border-white/10 py-3">{{ __('site.nav.compliance') }}</a></li>
                <li><a href="{{ lroute('experience') }}" class="block border-b border-white/10 py-3">{{ __('site.nav.experience') }}</a></li>
                <li><a href="{{ lroute('contact') }}" class="block border-b border-white/10 py-3">{{ __('site.nav.contact') }}</a></li>
            </ul>

            <div class="mt-8">
                <p class="eyebrow text-white/60">{{ __('site.nav.language') }}</p>
                <ul class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-5">
                    @foreach (locales() as $code => $meta)
                        <li>
                            <a href="{{ switch_locale_url($code) }}" hreflang="{{ $meta['hreflang'] }}" lang="{{ $code }}" @if ($code === $locale) aria-current="true" @endif
                               @class(['flex items-center justify-between border px-4 py-3 text-sm', 'border-white bg-white text-navy-900' => $code === $locale, 'border-white/20' => $code !== $locale])>
                                {{ $meta['native'] }} <span class="font-mono text-xs uppercase opacity-60">{{ $code }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <a href="{{ lroute('contact') }}" class="btn-light mt-8 w-full">{{ __('site.actions.request_consultation') }}</a>
        </nav>
    </div>
</header>
