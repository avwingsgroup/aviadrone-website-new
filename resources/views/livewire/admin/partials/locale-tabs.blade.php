{{-- Language switcher for translatable forms. Needs an ancestor x-data with `lang`. --}}
@php($errorKeys = $errors->keys())
<div class="flex flex-wrap items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 p-1" role="tablist" aria-label="Content language">
    @foreach (locales() as $code => $locale)
        @php($hasError = collect($errorKeys)->contains(fn ($k) => str_ends_with($k, '.'.$code)))
        <button type="button" role="tab" x-on:click="lang = '{{ $code }}'" x-bind:aria-selected="lang === '{{ $code }}'"
                x-bind:class="lang === '{{ $code }}' ? 'bg-white text-navy-800 shadow-sm' : 'text-slate-500 hover:text-slate-800'"
                class="relative rounded-md px-3 py-1.5 text-xs font-semibold uppercase tracking-wide transition">
            {{ $code }} <span class="hidden font-normal normal-case sm:inline">· {{ $locale['native'] }}</span>
            @if ($hasError) <span class="absolute -right-0.5 -top-0.5 size-2 rounded-full bg-rose-500" title="Has errors"></span> @endif
        </button>
    @endforeach
    <span class="ml-auto hidden px-2 text-xs text-slate-400 md:inline">Empty translations fall back to English.</span>
</div>
