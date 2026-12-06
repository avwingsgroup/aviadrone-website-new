@props(['services' => null, 'headingLevel' => 'h3'])
@php($services ??= content()->services())
<ul {{ $attributes->class('grid gap-px bg-navy-900/10 sm:grid-cols-2 lg:grid-cols-3') }} role="list">
    @foreach ($services as $service)
        <li class="group relative flex flex-col bg-mist-100" data-reveal data-reveal-delay="{{ ($loop->index % 3) * 90 }}">
            <div class="relative aspect-[16/10] overflow-hidden bg-navy-900">
                <x-img :name="$service->image" :alt="$service->t('title')" sizes="(min-width: 1024px) 30vw, (min-width: 640px) 50vw, 100vw"
                       class="block h-full w-full" img-class="h-full w-full object-cover transition duration-700 ease-flight group-hover:scale-105 group-hover:opacity-80" />
                <div class="absolute inset-0 bg-gradient-to-t from-navy-950/70 via-transparent to-transparent" aria-hidden="true"></div>
                <span class="absolute left-5 top-5 font-mono text-xs tracking-[0.2em] text-white/80" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <span class="absolute bottom-5 left-5 grid size-11 place-items-center bg-white text-navy-700 transition-colors duration-500 group-hover:bg-navy-700 group-hover:text-white" aria-hidden="true">
                    @svg('lucide-'.$service->icon, 'size-5')
                </span>
            </div>
            <div class="flex flex-1 flex-col p-6 sm:p-8">
                <{{ $headingLevel }} class="font-display text-2xl font-normal uppercase leading-tight tracking-[0.04em] text-navy-900">
                    <a href="{{ lroute('services.show', ['service' => $service->slug]) }}" class="after:absolute after:inset-0 focus-visible:outline-none">
                        {{ $service->t('title') }}
                    </a>
                </{{ $headingLevel }}>
                <p class="mt-3 flex-1 leading-relaxed text-ink-soft">{{ $service->t('summary') }}</p>
                <span class="link-arrow mt-6" aria-hidden="true">
                    {{ __('site.actions.view_service') }}
                    <x-lucide-arrow-right class="size-4 transition-transform duration-500 group-hover:translate-x-1" />
                </span>
            </div>
            <span class="pointer-events-none absolute inset-0 ring-2 ring-inset ring-transparent transition group-has-[:focus-visible]:ring-signal-500" aria-hidden="true"></span>
        </li>
    @endforeach
</ul>
