<x-layouts.app>
    <x-page-header :title="cms('header.services.title')" :intro="cms('header.services.intro')" :eyebrow="__('site.home.core_services')" image="surveillance-gimbal" />

    <section class="bg-mist-100 py-24 lg:py-32" aria-labelledby="core-title">
        <div class="container-site">
            <x-section-heading index="01" :title="cms('services.title')" :intro="cms('services.intro')" id="core-title" />
            <x-sections.services-grid class="mt-14" heading-level="h3" />
        </div>
    </section>

    <section class="border-t border-navy-900/10 bg-mist-200 py-24 lg:py-32" aria-labelledby="additional-title">
        <div class="container-site">
            <x-section-heading index="02" :title="cms('services.additional.title')" :intro="cms('services.additional.intro')" id="additional-title" />
            <x-sections.capabilities-grid class="mt-14" />
        </div>
    </section>

    <section class="bg-mist-100 py-24 lg:py-32" aria-labelledby="process-title">
        <div class="container-site">
            <x-section-heading index="03" :title="cms('process.title')" :intro="cms('process.intro')" id="process-title" />
            <x-sections.process-flow class="mt-16" />
        </div>
    </section>

    <x-cta-band />
</x-layouts.app>
