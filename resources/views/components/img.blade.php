@props([
    'name',
    'alt' => '',
    'sizes' => '100vw',
    'priority' => false,
    'imgClass' => '',
])
@php($info = \App\Support\Images::get($name))
@if ($info)
    <picture {{ $attributes }}>
        @if (! empty($info['transparent']))
            <source type="image/webp" srcset="{{ \App\Support\Images::url($name, '.webp') }}">
            <img src="{{ \App\Support\Images::url($name, '.png') }}" alt="{{ $alt }}" width="{{ $info['width'] }}" height="{{ $info['height'] }}"
                 loading="{{ $priority ? 'eager' : 'lazy' }}" decoding="async" class="{{ $imgClass }}">
        @else
            <source type="image/avif" srcset="{{ \App\Support\Images::srcset($name, 'avif') }}" sizes="{{ $sizes }}">
            <source type="image/webp" srcset="{{ \App\Support\Images::srcset($name, 'webp') }}" sizes="{{ $sizes }}">
            <img src="{{ \App\Support\Images::url($name, '.jpg') }}" alt="{{ $alt }}" width="{{ $info['width'] }}" height="{{ $info['height'] }}"
                 loading="{{ $priority ? 'eager' : 'lazy' }}" decoding="async" @if ($priority) fetchpriority="high" @endif class="{{ $imgClass }}">
        @endif
    </picture>
@endif
