<x-layouts.app>
    <x-page-header :title="cms('header.experience.title')" :intro="cms('header.experience.intro')" :eyebrow="__('site.nav.experience')" image="pipeline" />

    <section class="bg-mist-200 py-24 lg:py-32" aria-labelledby="experience-title">
        <div class="container-site">
            <x-section-heading index="01" :title="cms('experience.title')" :intro="cms('experience.intro')" id="experience-title" />
            <x-sections.experience-grid class="mt-14" />
            <p class="mt-10 text-ink-soft" data-reveal>{{ cms('experience.outro') }}</p>
        </div>
    </section>

    @php($gallery = content()->gallery())
    @if ($gallery->isNotEmpty())
        <section class="bg-mist-100 py-24 lg:py-32" aria-labelledby="gallery-title"
                 x-data="{ open: false, index: 0, items: @js($gallery->map(fn ($m) => ['src' => asset($m->path), 'alt' => $m->t('alt'), 'caption' => $m->t('caption')])->values()) }"
                 @keydown.escape.window="open = false" @keydown.arrow-right.window="open && (index = (index + 1) % items.length)" @keydown.arrow-left.window="open && (index = (index + items.length - 1) % items.length)">
            <div class="container-site">
                <x-section-heading index="02" :title="cms('experience.gallery_title')" id="gallery-title" />
                <ul class="mt-14 grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4" role="list">
                    @foreach ($gallery as $media)
                        <li @class(['group relative overflow-hidden bg-navy-900', 'md:col-span-2 md:row-span-2' => $loop->first]) data-reveal data-reveal-delay="{{ ($loop->index % 4) * 60 }}">
                            <button type="button" @click="index = {{ $loop->index }}; open = true" class="block h-full w-full text-left">
                                @php($name = pathinfo($media->path, PATHINFO_FILENAME))
                                <x-img :name="$name" :alt="$media->t('alt')" sizes="(min-width: 1024px) 25vw, 50vw" class="block aspect-[4/3] h-full w-full" img-class="h-full w-full object-cover transition duration-700 ease-flight group-hover:scale-105" />
                                <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-navy-950/90 to-transparent p-4 pt-10 font-display text-sm uppercase tracking-[0.1em] text-white">{{ $media->t('caption') }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center bg-navy-950/95 p-4" role="dialog" aria-modal="true" :aria-label="items[index].caption" @click.self="open = false">
                <button type="button" @click="open = false" class="absolute right-4 top-4 grid size-12 place-items-center text-white" aria-label="{{ __('site.actions.close') }}"><x-lucide-x class="size-7" aria-hidden="true" /></button>
                <button type="button" @click="index = (index + items.length - 1) % items.length" class="absolute left-2 grid size-12 place-items-center text-white sm:left-6" aria-label="{{ __('site.actions.previous') }}"><x-lucide-chevron-left class="size-8" aria-hidden="true" /></button>
                <figure class="max-w-5xl">
                    <img :src="items[index].src" :alt="items[index].alt" class="max-h-[80vh] w-auto">
                    <figcaption class="mt-4 text-center font-display uppercase tracking-[0.12em] text-white/80" x-text="items[index].caption"></figcaption>
                </figure>
                <button type="button" @click="index = (index + 1) % items.length" class="absolute right-2 grid size-12 place-items-center text-white sm:right-6" aria-label="{{ __('site.actions.next') }}"><x-lucide-chevron-right class="size-8" aria-hidden="true" /></button>
            </div>
        </section>
    @endif

    <x-cta-band />
</x-layouts.app>
