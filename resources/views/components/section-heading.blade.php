@props([
    'index' => null,
    'eyebrow' => null,
    'title',
    'intro' => null,
    'dark' => false,
    'align' => 'left',
    'as' => 'h2',
    'id' => null,
])
<div {{ $attributes->class(['max-w-3xl', 'mx-auto text-center' => $align === 'center']) }} data-reveal>
    @if ($index || $eyebrow)
        <p @class(['eyebrow', 'text-signal-300' => $dark, 'text-signal-600' => ! $dark, 'justify-center' => $align === 'center'])>
            @if ($index)<span class="tabular-nums">{{ $index }}</span>@endif
            @if ($index && $eyebrow)<span aria-hidden="true">/</span>@endif
            {{ $eyebrow }}
        </p>
    @endif
    <{{ $as }} @if ($id) id="{{ $id }}" @endif @class(['heading-display mt-4 text-balance text-[1.35rem] sm:text-[1.8rem] lg:text-[2.25rem]', 'text-white' => $dark, 'text-navy-900' => ! $dark])>{{ $title }}</{{ $as }}>
    @if ($intro)
        <p @class(['mt-6 text-lg leading-relaxed', 'text-white/70' => $dark, 'text-ink-soft' => ! $dark])>{{ $intro }}</p>
    @endif
    {{ $slot }}
</div>
