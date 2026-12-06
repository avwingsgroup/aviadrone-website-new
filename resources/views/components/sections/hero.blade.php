{{-- Cinematic home hero: aerial video sequence + mapping overlay + flight telemetry. --}}
@php
    $videos = [
        'desktop' => [asset('videos/hero-1-720.mp4'), asset('videos/hero-2-720.mp4'), asset('videos/hero-3-720.mp4')],
        'mobile' => [asset('videos/hero-1-360.mp4'), asset('videos/hero-2-360.mp4'), asset('videos/hero-3-360.mp4')],
    ];
    $waypoints = content()->offices()->filter(fn ($o) => $o->latitude)->map(fn ($o) => ['lat' => (float) $o->latitude, 'lng' => (float) $o->longitude])->values();
@endphp

<section x-data="heroVideo(@js($videos))" class="relative isolate flex min-h-[640px] items-end overflow-hidden bg-navy-950 text-white h-[100svh]" aria-labelledby="hero-title">
    {{-- Poster (LCP) --}}
    <picture class="absolute inset-0 -z-30">
        <source media="(max-width: 767px)" type="image/webp" srcset="{{ asset('images/site/hero-poster-768.webp') }}">
        <source type="image/webp" srcset="{{ asset('images/site/hero-poster-1920.webp') }}">
        <img src="{{ asset('images/site/hero-poster-1920.jpg') }}" alt="" width="1920" height="1080" fetchpriority="high" decoding="async" class="h-full w-full object-cover">
    </picture>

    {{-- Video layers (crossfaded by heroVideo) --}}
    <div class="absolute inset-0 -z-20" aria-hidden="true">
        <video x-ref="videoA" muted playsinline preload="none" disablepictureinpicture class="absolute inset-0 h-full w-full object-cover opacity-0 transition-opacity duration-[1400ms] ease-linear"></video>
        <video x-ref="videoB" muted playsinline preload="none" disablepictureinpicture class="absolute inset-0 h-full w-full object-cover opacity-0 transition-opacity duration-[1400ms] ease-linear"></video>
    </div>

    {{-- Readability overlays --}}
    <div class="absolute inset-0 -z-10 bg-gradient-to-b from-navy-950/70 via-navy-950/35 to-navy-950/90" aria-hidden="true"></div>
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-navy-950/75 via-navy-950/20 to-transparent" aria-hidden="true"></div>
    <div class="absolute inset-0 -z-10 bg-grid-hud opacity-60 [mask-image:radial-gradient(ellipse_at_center,black_30%,transparent_75%)]" aria-hidden="true"></div>

    {{-- Geographic overlay: graticule, flight path, waypoints --}}
    <svg class="pointer-events-none absolute inset-0 -z-10 h-full w-full opacity-40 md:opacity-100" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <g fill="none" stroke="white" stroke-opacity="0.09" stroke-width="1">
            <path d="M-50 180 Q 800 120 1650 180" /><path d="M-50 360 Q 800 310 1650 360" /><path d="M-50 540 Q 800 500 1650 540" /><path d="M-50 720 Q 800 690 1650 720" />
            <path d="M260 -20 Q 220 450 260 920" /><path d="M620 -20 Q 600 450 620 920" /><path d="M980 -20 Q 1000 450 980 920" /><path d="M1340 -20 Q 1380 450 1340 920" />
        </g>
        <path d="M120 760 C 420 640, 560 700, 820 520 S 1060 360, 1230 330" fill="none" stroke="white" stroke-opacity="0.12" stroke-width="10" stroke-linecap="round" />
        <path class="hero-draw" d="M120 760 C 420 640, 560 700, 820 520 S 1060 360, 1230 330" fill="none" stroke="#9dbdf5" stroke-opacity="0.85" stroke-width="1.6" />
        <path d="M120 760 C 420 640, 560 700, 820 520 S 1060 360, 1230 330" fill="none" stroke="white" stroke-opacity="0.5" stroke-width="1.6" stroke-dasharray="2 14" class="animate-dash" />

        <g class="hidden md:inline">
            <g transform="translate(820 520)">
                <circle r="34" fill="none" stroke="white" stroke-opacity="0.25" stroke-dasharray="3 6" />
                <path d="M-48 0 H-14 M14 0 H48 M0 -48 V-14 M0 14 V48" stroke="white" stroke-opacity="0.55" />
                <circle r="3" fill="#f2b23a" />
            </g>
        </g>
        {{-- PHC labels sit below the point so they stay clear of the CTAs in every language. --}}
        @foreach ([['x' => 1230, 'y' => 330, 'code' => 'DLA', 'coord' => '04°03′N 009°42′E', 'dy' => 0], ['x' => 120, 'y' => 760, 'code' => 'PHC', 'coord' => '04°49′N 007°02′E', 'dy' => 34]] as $wp)
            <g transform="translate({{ $wp['x'] }} {{ $wp['y'] }})">
                <circle r="6" fill="#9dbdf5" />
                <circle r="6" fill="none" stroke="#9dbdf5" stroke-width="1.5" class="origin-center animate-pulse-ring [transform-box:fill-box]" />
                <text x="16" y="{{ -10 + $wp['dy'] }}" fill="white" fill-opacity="0.85" font-family="'DM Sans', ui-sans-serif, system-ui, sans-serif" font-size="14" letter-spacing="3">{{ $wp['code'] }}</text>
                <text x="16" y="{{ 10 + $wp['dy'] }}" fill="white" fill-opacity="0.5" font-family="'DM Sans', ui-sans-serif, system-ui, sans-serif" font-size="12" letter-spacing="1.5">{{ $wp['coord'] }}</text>
            </g>
        @endforeach
    </svg>

    {{-- Telemetry readout --}}
    <div x-data="hudReadout(@js($waypoints))" class="absolute bottom-28 right-5 hidden border border-white/15 bg-navy-950/40 p-4 font-mono text-[0.68rem] uppercase tracking-[0.16em] text-white/75 backdrop-blur-md sm:right-8 md:block lg:right-12" aria-hidden="true">
        <div class="mb-3 flex items-center gap-2 text-white">
            <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-emerald-400"></span></span>
            {{ __('site.hero.telemetry') }}
        </div>
        <dl class="grid grid-cols-[auto_1fr] gap-x-5 gap-y-1.5 tabular-nums">
            <dt class="text-white/45">{{ __('site.hero.lat') }}</dt><dd x-text="lat">04°49.740′N</dd>
            <dt class="text-white/45">{{ __('site.hero.lon') }}</dt><dd x-text="lng">007°01.860′E</dd>
            <dt class="text-white/45">{{ __('site.hero.hdg') }}</dt><dd><span x-text="heading">105</span>°</dd>
            <dt class="text-white/45">{{ __('site.hero.alt') }}</dt><dd><span x-text="altitude">0120</span> m</dd>
            <dt class="text-white/45">{{ __('site.hero.gs') }}</dt><dd><span x-text="speed">064</span> km/h</dd>
        </dl>
        <div class="mt-3 border-t border-white/10 pt-3 text-white/45">{{ __('site.hero.track') }}: PHC → DLA</div>
    </div>

    {{-- Content --}}
    <div class="container-site relative pb-28 pt-40 sm:pb-32 lg:pb-40">
        <div class="max-w-4xl">
            <p class="hero-rise eyebrow text-signal-300" style="--d: 100ms">{{ cms('hero.eyebrow') }}</p>
            <h1 id="hero-title" class="mt-8 font-display text-[1.25rem] font-light uppercase leading-[1.1] tracking-[0.04em] sm:text-[1.8rem] lg:text-[2.16rem] xl:text-[2.64rem]">
                <span class="hero-rise block" style="--d: 200ms">{{ cms('hero.title') }}</span>
                <span class="hero-rise block font-normal text-signal-300" style="--d: 350ms">{{ cms('hero.title_accent') }}</span>
            </h1>
            <p class="hero-rise mt-8 max-w-2xl text-lg leading-relaxed text-white/80 sm:text-xl" style="--d: 500ms">{{ cms('hero.subtitle') }}</p>
            <div class="hero-rise mt-12 flex flex-col gap-3 sm:flex-row" style="--d: 650ms">
                <a href="{{ lroute('services.index') }}" class="btn-light">
                    {{ cms('hero.cta_primary', __('site.actions.explore_capabilities')) }}
                    <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                </a>
                <a href="{{ lroute('contact') }}" class="btn-outline-light">{{ cms('hero.cta_secondary', __('site.actions.request_consultation')) }}</a>
            </div>
        </div>
    </div>

    {{-- Bottom strip: service quick links + scroll cue --}}
    <div class="absolute inset-x-0 bottom-0 border-t border-white/10 bg-navy-950/40 backdrop-blur-md">
        <div class="container-site flex items-center gap-6">
            <a href="#intro" class="hidden shrink-0 items-center gap-3 py-4 font-mono text-[0.65rem] uppercase tracking-[0.2em] text-white/60 hover:text-white sm:flex">
                <span class="relative block h-7 w-4 rounded-full border border-white/40" aria-hidden="true"><span class="absolute left-1/2 top-1.5 h-1.5 w-px -translate-x-1/2 bg-white animate-scroll-cue"></span></span>
                {{ __('site.actions.scroll') }}
            </a>
            <nav aria-label="{{ __('site.home.core_services') }}" class="min-w-0 flex-1 overflow-x-auto [scrollbar-width:none]">
                <ul class="flex items-center gap-8 whitespace-nowrap py-4 font-display text-[0.8rem] uppercase tracking-[0.16em] text-white/60">
                    @foreach (content()->services() as $service)
                        <li><a href="{{ lroute('services.show', ['service' => $service->slug]) }}" class="flex items-center gap-2 transition-colors hover:text-white">@svg('lucide-'.$service->icon, 'size-3.5 text-signal-300', ['aria-hidden' => 'true']){{ $service->t('title') }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </div>
    </div>
</section>
