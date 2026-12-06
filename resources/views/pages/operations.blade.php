<x-layouts.app>
    <x-page-header :title="cms('header.operations.title')" :intro="cms('header.operations.intro')" :eyebrow="__('site.nav.operational_model')" image="helicopter" />

    <section id="model" class="relative isolate scroll-mt-20 overflow-hidden bg-navy-950 py-24 text-white lg:py-32" aria-labelledby="model-title">
        <div class="absolute inset-0 -z-10 bg-grid-hud" aria-hidden="true"></div>
        <div class="container-site">
            <x-section-heading index="01" :title="cms('process.title')" :intro="cms('process.intro')" :dark="true" id="model-title" />
            <x-sections.process-flow class="mt-16" :dark="true" />
            <p class="mt-8 text-white/60" data-reveal>{{ cms('process.outro') }}</p>
        </div>
    </section>

    <div id="field" class="scroll-mt-20">
        <x-sections.deployment-grid>
            <x-section-heading index="02" :title="cms('deployment.title')" :intro="cms('deployment.intro')" :dark="true" />
        </x-sections.deployment-grid>
    </div>

    <section class="bg-mist-100 py-24 lg:py-32" aria-labelledby="compliance-title">
        <div class="container-site">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <x-section-heading index="03" :title="cms('compliance.title')" :intro="cms('compliance.intro')" id="compliance-title" />
                <a href="{{ lroute('compliance') }}" class="link-arrow shrink-0" data-reveal>{{ __('site.actions.view_compliance') }} <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
            </div>
            <x-sections.compliance-grid class="mt-16" />
        </div>
    </section>

    <x-cta-band />
</x-layouts.app>
