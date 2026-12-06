<ol {{ $attributes->class('grid gap-3 sm:grid-cols-2 lg:grid-cols-4') }}>
    @foreach (content()->features('procurement') as $item)
        <li class="group" data-reveal data-reveal-delay="{{ $loop->index * 90 }}">
            <div class="flex h-24 items-center justify-center bg-mist-300 text-navy-800 transition-colors duration-500 [clip-path:polygon(0_0,calc(100%-22px)_0,100%_50%,calc(100%-22px)_100%,0_100%,22px_50%)] group-hover:bg-navy-700 group-hover:text-white">
                @svg('lucide-'.$item->icon, 'size-7', ['aria-hidden' => 'true'])
            </div>
            <h3 class="mt-5 font-display text-xl font-medium uppercase leading-tight tracking-[0.06em] text-navy-900">{{ $item->t('title') }}</h3>
            @if ($item->t('description'))
                <p class="mt-2 text-[0.95rem] leading-relaxed text-ink-soft">{{ $item->t('description') }}</p>
            @endif
        </li>
    @endforeach
</ol>
