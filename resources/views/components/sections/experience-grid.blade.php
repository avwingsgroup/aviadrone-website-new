@props(['limit' => null])
@php($items = content()->experiences())
@php($items = $limit ? $items->take($limit) : $items)
<ul {{ $attributes->class('grid gap-4 md:grid-cols-2') }} role="list">
    @foreach ($items as $item)
        <li class="group hud-frame flex min-w-0 gap-5 border border-navy-900/10 bg-white p-6 text-navy-700 transition-colors duration-500 hover:border-navy-700/30 sm:p-7" data-reveal data-reveal-delay="{{ ($loop->index % 2) * 90 }}">
            <span class="grid size-12 shrink-0 place-items-center bg-navy-50 text-navy-700 transition-colors duration-500 group-hover:bg-navy-700 group-hover:text-white" aria-hidden="true">
                @svg('lucide-'.$item->icon, 'size-6')
            </span>
            <div class="min-w-0">
                <p class="font-mono text-[0.65rem] uppercase tracking-[0.2em] text-ink-soft">OPS-{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</p>
                <h3 class="mt-1 font-display text-xl font-medium uppercase leading-tight hyphens-auto [overflow-wrap:anywhere] tracking-[0.06em] text-navy-900">{{ $item->t('title') }}</h3>
                @if ($item->t('description'))
                    <p class="mt-2 text-[0.95rem] leading-relaxed text-ink-soft">{{ $item->t('description') }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ul>
