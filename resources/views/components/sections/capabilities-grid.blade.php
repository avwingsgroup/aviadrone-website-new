<ul {{ $attributes->class('grid gap-px bg-navy-900/10 sm:grid-cols-2 lg:grid-cols-4') }} role="list">
    @foreach (content()->features('capability') as $item)
        <li class="group bg-mist-100 p-6 transition-colors duration-500 hover:bg-white" data-reveal data-reveal-delay="{{ ($loop->index % 4) * 70 }}">
            <div class="flex items-center justify-between">
                @svg('lucide-'.$item->icon, 'size-6 text-navy-600', ['aria-hidden' => 'true'])
                <span class="font-mono text-[0.65rem] tabular-nums text-ink-soft" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
            </div>
            <h3 class="mt-6 font-display text-lg font-medium uppercase leading-tight tracking-[0.06em] text-navy-900">{{ $item->t('title') }}</h3>
            @if ($item->t('description'))
                <p class="mt-2 text-sm leading-relaxed text-ink-soft">{{ $item->t('description') }}</p>
            @endif
        </li>
    @endforeach
</ul>
