@props(['label' => null])
<span {{ $attributes->class('inline-flex items-center gap-1 rounded-sm bg-beacon/90 px-1.5 py-0.5 font-mono text-[0.6rem] font-semibold uppercase tracking-[0.08em] text-navy-950') }} title="{{ __('site.labels.proposed') }}">
    <x-lucide-triangle-alert class="size-3" aria-hidden="true" />
    {{ $label ?? __('site.labels.proposed') }}
</span>
