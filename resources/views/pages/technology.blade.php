<x-layouts.app>
    <x-page-header :title="cms('header.technology.title')" :intro="cms('header.technology.intro')" :eyebrow="__('site.nav.technology')" />

    <section class="bg-mist-200 py-24 lg:py-32" aria-labelledby="systems-title">
        <div class="container-site">
            <x-section-heading index="01" :title="cms('technology.title')" :intro="cms('technology.intro')" id="systems-title" />
            <x-sections.technology-showcase class="mt-14" />
            <p class="mt-8 text-ink-soft" data-reveal>{{ cms('technology.outro') }}</p>
        </div>
    </section>

    <section id="procurement" class="scroll-mt-20 bg-mist-100 py-24 lg:py-32" aria-labelledby="procurement-title">
        <div class="container-site">
            <x-section-heading index="02" :title="cms('procurement.title')" :intro="cms('procurement.intro')" id="procurement-title" />
            <x-sections.procurement-grid class="mt-14" />
            <div class="mt-14 flex flex-col gap-6 border-t border-navy-900/10 pt-10 md:flex-row md:items-center md:justify-between" data-reveal>
                <p class="max-w-2xl text-ink-soft">{{ cms('procurement.outro') }}</p>
                @if ($procurement = content()->service('procurement-equipment-supply'))
                    <a href="{{ lroute('services.show', ['service' => $procurement->slug]) }}" class="btn-primary shrink-0">{{ $procurement->t('title') }} <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
                @endif
            </div>
        </div>
    </section>

    <x-cta-band />
</x-layouts.app>
