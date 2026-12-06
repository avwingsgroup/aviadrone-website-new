{{--
    One admin form field. Expects $name, $f (definition) and optional $prefix (default "form").
    Translatable fields render one input per locale and show the one matching the
    surrounding Alpine `lang` state (see partials.locale-tabs).
--}}
@php
    $prefix ??= 'form';
    $model = $prefix.'.'.$name;
    $type = $f['type'] ?? 'text';
    $tr = $f['translatable'] ?? false;
    $id = 'f-'.str_replace(['.', '_'], '-', $model);
    $full = $f['span'] ?? (($tr || in_array($type, ['textarea', 'list', 'lines'], true)) ? 'full' : 'half');
    $isText = in_array($type, ['textarea', 'list', 'lines'], true);
    $rows = $f['rows'] ?? match ($type) { 'list', 'lines' => 5, default => 3 };
    $hint = $f['hint'] ?? (in_array($type, ['list', 'lines'], true) ? 'One item per line.' : null);
    $live = in_array($type, ['image', 'icon'], true);
@endphp

<div @class(['sm:col-span-2' => $full === 'full'])>
    @if ($type === 'checkbox')
        <label class="flex items-start gap-3 rounded-md border border-slate-200 bg-slate-50/50 p-3">
            <input type="checkbox" id="{{ $id }}" wire:model="{{ $model }}" class="mt-0.5 rounded border-slate-300 text-navy-700">
            <span class="text-sm">
                <span class="block font-medium text-slate-800">{{ $f['label'] }}</span>
                @if ($hint) <span class="block text-xs text-slate-500">{{ $hint }}</span> @endif
            </span>
        </label>
    @else
        <label class="a-label flex items-center gap-2" @if ($tr) x-bind:for="'{{ $id }}-' + lang" @else for="{{ $id }}" @endif>
            {{ $f['label'] }}@if (! empty($f['required'])) <span class="text-rose-500">*</span>@endif
            @if ($tr) <span class="rounded bg-navy-50 px-1.5 py-px text-[10px] font-bold text-navy-700" x-text="lang.toUpperCase()"></span> @endif
        </label>

        @foreach ($tr ? array_keys(locales()) : [null] as $code)
            @php
                $m = $code ? "{$model}.{$code}" : $model;
                $fid = $code ? "{$id}-{$code}" : $id;
            @endphp
            <div @if ($code) x-show="lang === '{{ $code }}'" @if (! $loop->first) x-cloak @endif @endif>
                @if ($isText)
                    <textarea id="{{ $fid }}" wire:model="{{ $m }}" rows="{{ $rows }}" @if ($code) lang="{{ $code }}" @endif
                              @class(['a-input', 'font-mono text-xs' => $type === 'lines']) @error($m) aria-invalid="true" @enderror></textarea>
                @elseif ($type === 'select' || $type === 'image')
                    <select id="{{ $fid }}" wire:model{{ $live ? '.live' : '' }}="{{ $m }}" class="a-input" @error($m) aria-invalid="true" @enderror>
                        @if (empty($f['required'])) <option value="">{{ $type === 'image' ? 'No image' : '–' }}</option> @endif
                        @foreach (($type === 'image' ? array_combine(\App\Support\Images::names(), \App\Support\Images::names()) : $f['options']) as $value => $optionLabel)
                            <option value="{{ $value }}">{{ $optionLabel }}</option>
                        @endforeach
                    </select>
                @else
                    <input id="{{ $fid }}" wire:model{{ $live ? '.blur' : '' }}="{{ $m }}" @if ($code) lang="{{ $code }}" @endif
                           type="{{ match ($type) { 'number' => 'number', 'email' => 'email', 'url' => 'url', default => 'text' } }}"
                           @if ($type === 'number') step="any" @endif
                           @if (! empty($f['placeholder'])) placeholder="{{ $f['placeholder'] }}" @endif
                           @class(['a-input', 'font-mono' => in_array($type, ['slug', 'icon'], true)]) @error($m) aria-invalid="true" @enderror>
                @endif

                @if ($code && $code !== 'en')
                    <p class="mt-1 line-clamp-3 whitespace-pre-line text-xs text-slate-400" x-show="$wire.{{ $model }}?.en">
                        <span class="font-semibold">EN:</span> <span x-text="$wire.{{ $model }}?.en"></span>
                    </p>
                @endif
                @error($m) <p class="a-error">{{ $message }}</p> @enderror
            </div>
        @endforeach

        @if ($type === 'image' && ($img = data_get($this, $model)) && ($info = \App\Support\Images::get($img)))
            <img src="{{ ! empty($info['transparent']) ? \App\Support\Images::url($img, '.webp') : \App\Support\Images::url($img, '-'.$info['widths'][0].'.webp') }}"
                 alt="" class="mt-2 h-24 w-auto rounded border border-slate-200 bg-slate-100 object-contain">
        @endif
        @if ($type === 'icon' && ($icon = data_get($this, $model)))
            @php($svg = rescue(fn () => svg('lucide-'.$icon, 'size-6')->toHtml(), null, false))
            @if ($svg) <span class="mt-2 inline-grid size-10 place-items-center rounded border border-slate-200 bg-slate-50 text-navy-700">{!! $svg !!}</span> @endif
        @endif
        @if ($hint) <p class="mt-1 text-xs text-slate-500">{!! $hint !!}</p> @endif
    @endif
</div>
