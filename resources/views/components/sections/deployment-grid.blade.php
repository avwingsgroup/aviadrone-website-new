<div {{ $attributes->class('relative isolate overflow-hidden bg-navy-950') }}>
    <div class="absolute inset-0 -z-10" aria-hidden="true">
        <x-img name="helicopter" sizes="100vw" class="block h-full w-full" img-class="h-full w-full object-cover object-[60%_center] opacity-50" />
        <div class="absolute inset-0 bg-gradient-to-r from-navy-950 via-navy-950/85 to-navy-950/30"></div>
    </div>
    <div class="container-site py-20 lg:py-28">
        {{ $slot }}
        <ul class="mt-12 grid gap-4 sm:grid-cols-2 lg:max-w-4xl" role="list">
            @foreach (content()->features('deployment') as $item)
                <li class="hud-frame border border-white/10 bg-navy-950/60 p-6 text-signal-300 backdrop-blur-sm sm:p-7" data-reveal data-reveal-delay="{{ $loop->index * 80 }}">
                    @svg('lucide-'.$item->icon, 'size-6', ['aria-hidden' => 'true'])
                    <h3 class="mt-4 font-display text-xl font-medium uppercase leading-tight tracking-[0.06em] text-white">{{ $item->t('title') }}</h3>
                    <p class="mt-2 text-[0.95rem] leading-relaxed text-white/65">{{ $item->t('description') }}</p>
                </li>
            @endforeach
        </ul>
        <p class="mt-10 max-w-2xl text-white/60" data-reveal>{{ cms('deployment.outro') }}</p>
    </div>
</div>
