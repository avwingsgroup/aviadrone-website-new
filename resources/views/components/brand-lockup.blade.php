{{--
    Logo lockup built from the official artwork: the round mark plus the
    "AVIADRONES & ENERGY" wordmark cropped from the same file, so the name can
    be sized independently (see .brand-lockup in app.css). Decorative: the
    surrounding link carries the accessible name.
--}}
@props(['variant' => 'navy', 'lazy' => false])
@php($suffix = $variant === 'white' ? '-white' : '')
<span {{ $attributes->class('brand-lockup') }} aria-hidden="true">
    <img src="{{ asset("images/brand/logo-mark{$suffix}.png") }}" alt="" width="144" height="144" @if ($lazy) loading="lazy" @endif class="brand-lockup-mark">
    <img src="{{ asset("images/brand/logo-wordmark{$suffix}.png") }}" alt="" width="269" height="24" @if ($lazy) loading="lazy" @endif class="brand-lockup-word">
</span>
