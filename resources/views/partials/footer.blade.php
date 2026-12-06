@php
    $offices = content()->offices();
    $socials = array_filter([
        'linkedin' => setting('linkedin_url'),
        'twitter' => setting('x_url'),
        'facebook' => setting('facebook_url'),
        'instagram' => setting('instagram_url'),
        'youtube' => setting('youtube_url'),
    ]);
@endphp

<footer class="relative overflow-hidden bg-navy-950 text-white/80">
    <div class="pointer-events-none absolute inset-0 bg-topo opacity-60" aria-hidden="true"></div>

    <div class="container-site relative grid gap-12 py-16 md:grid-cols-2 lg:grid-cols-12 lg:py-20">
        <div class="lg:col-span-4">
            <a href="{{ lroute('home') }}" class="inline-block" aria-label="{{ setting('company_name', 'Aviadrones & Energy') }}">
                <img src="{{ asset('images/brand/logo-white.png') }}" alt="" width="418" height="144" loading="lazy" class="h-14 w-auto">
            </a>
            <p class="mt-6 max-w-sm text-[0.95rem] leading-relaxed text-white/70">{{ cms('footer.tagline') }}</p>

            @if ($socials)
                <ul class="mt-6 flex gap-2">
                    @foreach ($socials as $icon => $url)
                        <li>
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="grid size-10 place-items-center border border-white/15 transition-colors hover:border-white hover:bg-white hover:text-navy-900">
                                <span class="sr-only">{{ ucfirst($icon) }}</span>
                                @svg('lucide-'.$icon, 'size-4', ['aria-hidden' => 'true'])
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <nav class="lg:col-span-2" aria-label="{{ __('site.footer.explore') }}">
            <h2 class="eyebrow text-white/50">{{ __('site.footer.explore') }}</h2>
            <ul class="mt-5 space-y-3 text-[0.95rem]">
                @foreach (['about', 'industries', 'technology', 'operations', 'compliance', 'experience', 'contact'] as $route)
                    <li><a href="{{ lroute($route) }}" class="transition-colors hover:text-white">{{ __('site.nav.'.$route) }}</a></li>
                @endforeach
            </ul>
        </nav>

        <nav class="lg:col-span-3" aria-label="{{ __('site.footer.services') }}">
            <h2 class="eyebrow text-white/50">{{ __('site.footer.services') }}</h2>
            <ul class="mt-5 space-y-3 text-[0.95rem]">
                @foreach (content()->services() as $service)
                    <li><a href="{{ lroute('services.show', ['service' => $service->slug]) }}" class="transition-colors hover:text-white">{{ $service->t('title') }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="md:col-span-2 lg:col-span-3">
            <h2 class="eyebrow text-white/50">{{ __('site.footer.contact') }}</h2>
            <div class="mt-5 space-y-7 text-[0.95rem]">
                @foreach ($offices as $office)
                    <address class="not-italic">
                        <p class="flex flex-wrap items-center gap-2 font-display text-base font-medium uppercase tracking-[0.12em] text-white">
                            {{ $office->city }}, {{ $office->countryName() }}
                            @if ($office->needs_review && show_review_flags())
                                <x-review-badge :label="__('site.labels.needs_confirmation')" />
                            @endif
                        </p>
                        @if ($office->t('address'))
                            <p class="mt-1 text-white/60">{{ $office->t('address') }}</p>
                        @endif
                        <ul class="mt-2 space-y-1">
                            @foreach ($office->phones ?? [] as $phone)
                                <li><a href="{{ tel_href($phone) }}" class="inline-flex items-center gap-2 transition-colors hover:text-white"><x-lucide-phone class="size-3.5 text-signal-300" aria-hidden="true" />{{ $phone }}</a></li>
                            @endforeach
                            @foreach ($office->emails ?? [] as $email)
                                <li><a href="mailto:{{ $email }}" class="inline-flex items-center gap-2 break-all transition-colors hover:text-white"><x-lucide-mail class="size-3.5 text-signal-300" aria-hidden="true" />{{ $email }}</a></li>
                            @endforeach
                        </ul>
                    </address>
                @endforeach
            </div>
        </div>
    </div>

    <div class="relative border-t border-white/10">
        <div class="container-site flex flex-col gap-4 py-6 text-sm text-white/50 md:flex-row md:items-center md:justify-between">
            <p>&copy; {{ date('Y') }} {{ setting('legal_name', 'Aviadrones and Energy Ltd') }}. {{ __('site.footer.rights') }}</p>
            <ul class="flex flex-wrap items-center gap-x-6 gap-y-2">
                <li><a href="{{ lroute('privacy') }}" class="hover:text-white">{{ __('site.footer.privacy') }}</a></li>
                <li><a href="{{ route('sitemap') }}" class="hover:text-white">{{ __('site.footer.sitemap') }}</a></li>
                <li>
                    <ul class="flex gap-3 font-mono text-xs uppercase" aria-label="{{ __('site.nav.language') }}">
                        @foreach (locales() as $code => $meta)
                            <li><a href="{{ switch_locale_url($code) }}" hreflang="{{ $meta['hreflang'] }}" lang="{{ $code }}" title="{{ $meta['native'] }}" @class(['hover:text-white', 'text-white' => $code === app()->getLocale()])>{{ $code }}</a></li>
                        @endforeach
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</footer>
