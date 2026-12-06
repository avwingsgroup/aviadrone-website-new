<x-layouts.app>
    <x-page-header :title="cms('header.compliance.title')" :intro="cms('header.compliance.intro')" :eyebrow="__('site.nav.compliance')" />

    <section class="bg-mist-100 py-24 lg:py-32" aria-labelledby="framework-title">
        <div class="container-site">
            <x-section-heading index="01" :title="cms('compliance.title')" :intro="cms('compliance.intro')" id="framework-title" />
            <x-sections.compliance-grid class="mt-16" />
            <p class="mt-16 border-t border-navy-900/10 pt-8 text-lg text-ink-soft" data-reveal>{{ cms('compliance.outro') }}</p>
        </div>
    </section>

    <section class="relative isolate overflow-hidden bg-navy-950 py-24 text-white lg:py-32" aria-labelledby="process-title">
        <div class="absolute inset-0 -z-10 bg-topo" aria-hidden="true"></div>
        <div class="container-site">
            <x-section-heading index="02" :title="cms('process.title')" :intro="cms('process.intro')" :dark="true" id="process-title" />
            <x-sections.process-flow class="mt-16" :dark="true" />
        </div>
    </section>

    <x-cta-band />
</x-layouts.app>
