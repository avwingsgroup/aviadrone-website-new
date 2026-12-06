<x-layouts.app :over-hero="true">
    <x-slot:head>
        <link rel="preload" as="image" type="image/webp" href="{{ asset('images/site/hero-poster-1920.webp') }}" media="(min-width: 768px)" fetchpriority="high">
        <link rel="preload" as="image" type="image/webp" href="{{ asset('images/site/hero-poster-768.webp') }}" media="(max-width: 767px)" fetchpriority="high">
    </x-slot:head>

    <x-sections.hero />

    {{-- Introduction --}}
    <section id="intro" class="relative scroll-mt-20 bg-mist-100 bg-topo-dark py-24 lg:py-32" aria-labelledby="intro-title">
        <div class="container-site grid items-center gap-14 lg:grid-cols-12 lg:gap-20">
            <div class="lg:col-span-7">
                <p class="eyebrow text-signal-600" data-reveal>{{ cms('intro.eyebrow') }}</p>
                <h2 id="intro-title" class="heading-display mt-5 text-balance text-[1.35rem] text-navy-900 sm:text-[1.8rem] lg:text-[2.25rem]" data-reveal>{{ cms('intro.title') }}</h2>
                <div class="prose-site mt-8 max-w-2xl" data-reveal>
                    @foreach (preg_split('/\n\s*\n/', cms('intro.body')) as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>
                <div class="mt-10 flex flex-wrap gap-4" data-reveal>
                    <a href="{{ lroute('about') }}" class="btn-primary">{{ __('site.actions.about_company') }} <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
                    <a href="{{ lroute('compliance') }}" class="btn-outline">{{ __('site.actions.view_compliance') }}</a>
                </div>
            </div>
            <div class="relative lg:col-span-5" data-reveal data-reveal-delay="150">
                <div class="hud-frame relative text-navy-700">
                    <x-img name="about-drone" :alt="cms('intro.title')" sizes="(min-width: 1024px) 38vw, 100vw" class="block aspect-[4/5] overflow-hidden" img-class="h-full w-full object-cover" />
                </div>
                <div class="absolute -bottom-6 -left-6 hidden bg-navy-900 p-6 text-white shadow-2xl sm:block">
                    <p class="font-mono text-[0.65rem] uppercase tracking-[0.2em] text-signal-300">{{ __('site.home.stages') }}</p>
                    <ol class="mt-3 flex gap-1.5" aria-hidden="true">
                        @foreach (content()->features('process') as $stage)
                            <li class="h-1 w-8 bg-signal-400/40 first:bg-signal-400"></li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </section>

    {{-- Services --}}
    <section class="border-t border-navy-900/10 bg-mist-100 py-24 lg:py-32" aria-labelledby="services-title">
        <div class="container-site">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <x-section-heading index="01" :eyebrow="__('site.nav.services')" :title="cms('services.title')" :intro="cms('services.intro')" id="services-title" />
                <a href="{{ lroute('services.index') }}" class="link-arrow shrink-0" data-reveal>{{ __('site.actions.view_all_services') }} <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
            </div>
            <x-sections.services-grid class="mt-14" />
        </div>
    </section>

    {{-- Industries --}}
    <section class="relative isolate overflow-hidden bg-navy-950 py-24 text-white lg:py-32" aria-labelledby="industries-title">
        <div class="absolute inset-0 -z-10 bg-topo" aria-hidden="true"></div>
        <div class="container-site">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <x-section-heading index="02" :eyebrow="__('site.nav.industries')" :title="cms('industries.title')" id="industries-title" :intro="cms('industries.intro')" :dark="true" />
                <a href="{{ lroute('industries') }}" class="inline-flex shrink-0 items-center gap-2 font-display text-sm font-medium uppercase tracking-[0.16em] text-signal-300 hover:text-white" data-reveal>{{ __('site.actions.view_all_industries') }} <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
            </div>
            <div class="mt-14">
                <x-sections.industries-explorer />
            </div>
        </div>
    </section>

    {{-- Operational model --}}
    <section class="bg-mist-100 py-24 lg:py-32" aria-labelledby="process-title">
        <div class="container-site">
            <x-section-heading index="03" :eyebrow="__('site.nav.operations')" :title="cms('process.title')" id="process-title" :intro="cms('process.intro')" />
            <x-sections.process-flow class="mt-16" />
            <p class="mt-8 text-ink-soft" data-reveal>{{ cms('process.outro') }}</p>
        </div>
    </section>

    {{-- Technology --}}
    <section class="border-t border-navy-900/10 bg-mist-200 py-24 lg:py-32" aria-labelledby="technology-title">
        <div class="container-site">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <x-section-heading index="04" :eyebrow="__('site.nav.technology')" :title="cms('technology.title')" id="technology-title" :intro="cms('technology.intro')" />
                <a href="{{ lroute('technology') }}" class="link-arrow shrink-0" data-reveal>{{ __('site.actions.view_technology') }} <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
            </div>
            <x-sections.technology-showcase class="mt-14" />
            <p class="mt-8 text-ink-soft" data-reveal>{{ cms('technology.outro') }}</p>
        </div>
    </section>

    {{-- Deployment & field capability --}}
    <x-sections.deployment-grid>
        <x-section-heading index="05" :eyebrow="__('site.nav.field_capability')" :title="cms('deployment.title')" id="deployment-title" :intro="cms('deployment.intro')" :dark="true" />
    </x-sections.deployment-grid>

    {{-- Compliance --}}
    <section class="bg-mist-100 py-24 lg:py-32" aria-labelledby="compliance-title">
        <div class="container-site">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <x-section-heading index="06" :eyebrow="__('site.nav.compliance')" :title="cms('compliance.title')" id="compliance-title" :intro="cms('compliance.intro')" />
                <a href="{{ lroute('compliance') }}" class="link-arrow shrink-0" data-reveal>{{ __('site.actions.view_compliance') }} <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
            </div>
            <x-sections.compliance-grid class="mt-16" />
        </div>
    </section>

    {{-- Operational experience --}}
    <section class="border-t border-navy-900/10 bg-mist-200 py-24 lg:py-32" aria-labelledby="experience-title">
        <div class="container-site">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <x-section-heading index="07" :eyebrow="__('site.nav.experience')" :title="cms('experience.title')" id="experience-title" :intro="cms('experience.intro')" />
                <a href="{{ lroute('experience') }}" class="link-arrow shrink-0" data-reveal>{{ __('site.actions.view_experience') }} <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
            </div>
            <x-sections.experience-grid class="mt-14" />
            <p class="mt-8 text-ink-soft" data-reveal>{{ cms('experience.outro') }}</p>
        </div>
    </section>

    {{-- Procurement & advisory --}}
    <section class="bg-mist-100 py-24 lg:py-32" aria-labelledby="procurement-title">
        <div class="container-site">
            <x-section-heading index="08" :eyebrow="__('site.nav.technology')" :title="cms('procurement.title')" id="procurement-title" :intro="cms('procurement.intro')" />
            <x-sections.procurement-grid class="mt-14" />
            <p class="mt-10 text-ink-soft" data-reveal>{{ cms('procurement.outro') }}</p>
        </div>
    </section>

    {{-- Advantage --}}
    <section class="border-t border-navy-900/10 bg-mist-100 pb-24 pt-20 lg:pb-32" aria-labelledby="advantage-title">
        <div class="container-site">
            <x-section-heading index="09" eyebrow="Aviadrones" :title="cms('advantage.title')" id="advantage-title" :intro="cms('advantage.intro')" />
            <x-sections.advantage-grid class="mt-14" />
        </div>
    </section>

    <x-cta-band />
</x-layouts.app>
