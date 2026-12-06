@props(['dark' => false])
<ol {{ $attributes->class('grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3') }}>
    @foreach (content()->features('compliance') as $item)
        <li data-reveal data-reveal-delay="{{ ($loop->index % 3) * 90 }}">
            <div @class(['flex items-center justify-between border-b-2 pb-3', 'border-white/15' => $dark, 'border-navy-900/15' => ! $dark])>
                <span @class(['font-mono text-sm tabular-nums', 'text-white/50' => $dark, 'text-ink-soft' => ! $dark])>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                @svg('lucide-'.$item->icon, $dark ? 'size-5 text-signal-300' : 'size-5 text-navy-600', ['aria-hidden' => 'true'])
            </div>
            <h3 @class(['mt-5 font-display text-2xl font-normal uppercase leading-tight tracking-[0.04em]', 'text-white' => $dark, 'text-navy-900' => ! $dark])>{{ $item->t('title') }}</h3>
            @if ($item->t('description'))
                <p @class(['mt-3 leading-relaxed', 'text-white/65' => $dark, 'text-ink-soft' => ! $dark])>{{ $item->t('description') }}</p>
            @endif
        </li>
    @endforeach
</ol>
