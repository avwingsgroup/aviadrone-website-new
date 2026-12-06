<ul {{ $attributes->class('grid gap-4 sm:grid-cols-2 lg:grid-cols-6') }} role="list">
    @foreach (content()->features('advantage') as $item)
        <li @class(['group hud-frame flex flex-col bg-mist-300/60 p-7 text-navy-700 transition-colors duration-500 hover:bg-white', 'lg:col-span-2' => $loop->index < 3, 'lg:col-span-3' => $loop->index >= 3]) data-reveal data-reveal-delay="{{ ($loop->index % 3) * 90 }}">
            <span class="grid size-12 place-items-center rounded-full bg-white text-navy-700 transition-colors duration-500 group-hover:bg-navy-700 group-hover:text-white" aria-hidden="true">
                @svg('lucide-'.$item->icon, 'size-5')
            </span>
            <h3 class="mt-8 font-display text-2xl font-normal uppercase leading-tight tracking-[0.04em] text-navy-900">{{ $item->t('title') }}</h3>
            @if ($item->t('description'))
                <p class="mt-3 leading-relaxed text-ink-soft">{{ $item->t('description') }}</p>
            @endif
        </li>
    @endforeach
</ul>
