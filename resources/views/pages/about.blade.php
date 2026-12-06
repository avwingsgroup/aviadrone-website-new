<x-layouts.app>
    <x-page-header :title="cms('header.about.title')" :intro="cms('header.about.intro')" :eyebrow="setting('legal_name', 'Aviadrones and Energy Ltd')" image="industry-oil-gas" />

    {{-- Overview --}}
    <section class="bg-mist-100 py-24 lg:py-32" aria-labelledby="overview-title">
        <div class="container-site grid items-start gap-14 lg:grid-cols-12 lg:gap-20">
            <div class="lg:col-span-7">
                <x-section-heading index="01" :title="cms('about.overview.title')" id="overview-title" />
                <div class="prose-site mt-8" data-reveal>
                    @foreach (preg_split('/\n\s*\n/', cms('about.overview.body')) as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>
            </div>
            <div class="lg:col-span-5" data-reveal data-reveal-delay="120">
                <div class="hud-frame text-navy-700">
                    <x-img name="about-drone" :alt="cms('about.overview.title')" sizes="(min-width: 1024px) 38vw, 100vw" class="block aspect-[4/5] overflow-hidden" img-class="h-full w-full object-cover" />
                </div>
            </div>
        </div>
    </section>

    {{-- Aviation-led philosophy --}}
    <section class="relative isolate overflow-hidden bg-navy-950 py-24 text-white lg:py-32" aria-labelledby="philosophy-title">
        <div class="absolute inset-0 -z-10 bg-topo" aria-hidden="true"></div>
        <div class="container-site grid gap-14 lg:grid-cols-12">
            <div class="lg:col-span-6">
                <x-section-heading index="02" :title="cms('about.philosophy.title')" :dark="true" id="philosophy-title" />
                <div class="mt-8 space-y-5 text-lg leading-relaxed text-white/75" data-reveal>
                    @foreach (preg_split('/\n\s*\n/', cms('about.philosophy.body')) as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>
                <a href="{{ lroute('operations') }}" class="btn-outline-light mt-10" data-reveal>{{ __('site.actions.view_operations') }} <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
            </div>
            <ol class="space-y-px self-center lg:col-span-5 lg:col-start-8" data-reveal data-reveal-delay="120">
                @foreach (content()->features('process') as $stage)
                    <li class="flex items-center gap-5 bg-white/5 px-6 py-5">
                        <span class="font-mono text-xs tabular-nums text-signal-300">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        @svg('lucide-'.$stage->icon, 'size-5 text-white/60', ['aria-hidden' => 'true'])
                        <span class="font-display text-xl uppercase tracking-[0.08em]">{{ $stage->t('title') }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Mission & vision (proposed copy) --}}
    <section class="bg-mist-200 py-24 lg:py-32" aria-label="{{ cms('about.mission.title') }} / {{ cms('about.vision.title') }}">
        <div class="container-site grid gap-6 md:grid-cols-2">
            @foreach (['mission' => 'target', 'vision' => 'telescope'] as $key => $icon)
                <article class="hud-frame bg-white p-8 text-navy-700 sm:p-12" data-reveal data-reveal-delay="{{ $loop->index * 120 }}">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        @svg('lucide-'.$icon, 'size-8', ['aria-hidden' => 'true'])
                        @if (content()->block("about.$key.body")?->needs_review && show_review_flags())
                            <x-review-badge />
                        @endif
                    </div>
                    <h2 class="heading-display mt-8 text-[1.35rem] text-navy-900">{{ cms("about.$key.title") }}</h2>
                    <p class="mt-5 text-lg leading-relaxed text-ink-soft">{{ cms("about.$key.body") }}</p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Core values (proposed) --}}
    <section class="bg-mist-100 py-24 lg:py-32" aria-labelledby="values-title">
        <div class="container-site">
            <x-section-heading index="03" :title="cms('about.values.title')" :intro="cms('about.values.intro')" id="values-title">
                @if (content()->features('value')->contains('needs_review', true) && show_review_flags())
                    <x-review-badge class="mt-4" />
                @endif
            </x-section-heading>
            <ul class="mt-14 grid gap-px bg-navy-900/10 sm:grid-cols-2 lg:grid-cols-5" role="list">
                @foreach (content()->features('value') as $value)
                    <li class="bg-mist-100 p-7" data-reveal data-reveal-delay="{{ $loop->index * 70 }}">
                        @svg('lucide-'.$value->icon, 'size-7 text-navy-600', ['aria-hidden' => 'true'])
                        <h3 class="mt-6 font-display text-xl font-medium uppercase tracking-[0.06em] text-navy-900">{{ $value->t('title') }}</h3>
                        <p class="mt-2 text-[0.95rem] leading-relaxed text-ink-soft">{{ $value->t('description') }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Advantage --}}
    <section class="border-t border-navy-900/10 bg-mist-100 py-24 lg:py-32" aria-labelledby="advantage-title">
        <div class="container-site">
            <x-section-heading index="04" :title="cms('advantage.title')" :intro="cms('advantage.intro')" id="advantage-title" />
            <x-sections.advantage-grid class="mt-14" />
        </div>
    </section>

    <x-cta-band />
</x-layouts.app>
