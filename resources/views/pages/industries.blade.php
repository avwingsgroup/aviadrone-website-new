<x-layouts.app>
    <x-page-header :title="cms('header.industries.title')" :intro="cms('header.industries.intro')" :eyebrow="__('site.home.sectors_count', ['count' => content()->industries()->count()])" image="maritime-tanker">
        <nav class="mt-10" aria-label="{{ __('site.nav.industries') }}">
            <ul class="flex flex-wrap gap-2">
                @foreach (content()->industries() as $industry)
                    <li><a href="#{{ $industry->slug }}" class="inline-flex items-center gap-2 border border-white/20 px-3 py-2 font-display text-sm uppercase tracking-[0.12em] text-white/80 transition-colors hover:border-white hover:bg-white hover:text-navy-900">@svg('lucide-'.$industry->icon, 'size-4', ['aria-hidden' => 'true']){{ $industry->t('title') }}</a></li>
                @endforeach
            </ul>
        </nav>
    </x-page-header>

    @foreach (content()->industries() as $industry)
        <section id="{{ $industry->slug }}" @class(['scroll-mt-20 py-20 lg:py-28', 'bg-mist-100' => $loop->odd, 'bg-mist-200' => $loop->even]) aria-labelledby="{{ $industry->slug }}-title">
            <div class="container-site grid items-center gap-12 lg:grid-cols-12 lg:gap-16">
                <div @class(['lg:col-span-6', 'lg:order-2' => $loop->even]) data-reveal>
                    <div class="hud-frame relative aspect-[16/11] overflow-hidden bg-navy-900 text-navy-700">
                        @if ($industry->image)
                            <x-img :name="$industry->image" :alt="$industry->t('title')" sizes="(min-width: 1024px) 45vw, 100vw" class="block h-full w-full" img-class="h-full w-full object-cover" />
                        @else
                            <div class="grid h-full w-full place-items-center bg-navy-900 bg-topo text-white/80" aria-hidden="true">@svg('lucide-'.$industry->icon, 'size-20 stroke-1')</div>
                        @endif
                        <span class="absolute left-5 top-5 font-mono text-xs tracking-[0.2em] text-white/90" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }} / {{ str_pad($loop->count, 2, '0', STR_PAD_LEFT) }}</span>
                    </div>
                </div>
                <div class="lg:col-span-6" data-reveal data-reveal-delay="120">
                    <span class="grid size-12 place-items-center bg-navy-700 text-white" aria-hidden="true">@svg('lucide-'.$industry->icon, 'size-6')</span>
                    <h2 id="{{ $industry->slug }}-title" class="heading-display mt-6 text-[1.35rem] text-navy-900 sm:text-[1.8rem]">{{ $industry->t('title') }}</h2>
                    <p class="mt-5 text-lg leading-relaxed text-ink-soft">{{ $industry->t('summary') }}</p>
                    <h3 class="eyebrow mt-10 text-signal-600">{{ __('site.labels.applications') }}</h3>
                    <ul class="mt-5 grid gap-x-8 gap-y-3 sm:grid-cols-2" role="list">
                        @foreach ((array) $industry->t('applications') as $application)
                            <li class="flex gap-3 leading-snug text-ink"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-navy-600" aria-hidden="true" />{{ $application }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>
    @endforeach

    <x-cta-band />
</x-layouts.app>
