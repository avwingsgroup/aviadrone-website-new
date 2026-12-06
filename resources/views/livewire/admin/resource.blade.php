<div class="space-y-4">
    @if ($creating || $current)
        {{-- Editor --}}
        <form wire:submit="save" class="a-card" x-data="{ lang: 'en' }" novalidate>
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 py-4">
                <button type="button" wire:click="cancel" class="rounded p-1 text-slate-500 hover:bg-slate-100" aria-label="Back to list">@svg('lucide-arrow-left', 'size-5')</button>
                <h2 class="flex-1 text-lg font-semibold text-slate-900">
                    {{ $current ? 'Edit '.mb_strtolower($singular) : 'New '.mb_strtolower($singular) }}
                    @if ($current) <span class="font-normal text-slate-500">· {{ $present($current)['title'] }}</span> @endif
                </h2>
                @if ($current && ($url = $present($current)['url']))
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="a-btn-secondary">@svg('lucide-external-link', 'size-4') View on site</a>
                @endif
            </div>

            @if (collect($fields)->contains(fn ($f) => ! empty($f['translatable'])))
                <div class="sticky top-16 z-10 border-b border-slate-100 bg-white/95 px-5 py-3 backdrop-blur">
                    @include('livewire.admin.partials.locale-tabs')
                </div>
            @endif

            @if ($errors->any())
                <div class="mx-5 mt-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                    Please correct the highlighted fields{{ collect($errors->keys())->contains(fn ($k) => ! str_ends_with($k, '.en') && preg_match('/\.[a-z]{2}$/', $k)) ? ' (check every language tab marked with a red dot)' : '' }}.
                </div>
            @endif

            <div class="grid gap-5 px-5 py-5 sm:grid-cols-2">
                @foreach ($fields as $name => $f)
                    @include('livewire.admin.partials.field', ['name' => $name, 'f' => $f])
                @endforeach
            </div>

            <div class="flex items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/60 px-5 py-4">
                <button type="button" wire:click="cancel" class="a-btn-secondary">Back to list</button>
                <button type="submit" class="a-btn-primary" wire:loading.attr="disabled" wire:target="save">
                    @svg('lucide-save', 'size-4') <span wire:loading.remove wire:target="save">Save</span><span wire:loading wire:target="save">Saving…</span>
                </button>
            </div>
        </form>
    @else
        {{-- List --}}
        <div class="flex flex-wrap items-start gap-3">
            <div class="min-w-0 flex-1">
                @if ($description) <p class="max-w-3xl text-sm text-slate-600">{{ $description }}</p> @endif
            </div>
            <button type="button" wire:click="create" class="a-btn-primary">@svg('lucide-plus', 'size-4') Add {{ mb_strtolower($singular) }}</button>
        </div>

        @if ($filters)
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="{{ $filters['label'] }}">
                @foreach ($filters['options'] as $value => $optionLabel)
                    <button type="button" wire:click="$set('{{ $filters['property'] }}', '{{ $value }}')"
                            @class(['rounded-full border px-3 py-1 text-xs font-semibold transition',
                                'border-navy-700 bg-navy-700 text-white' => (string) data_get($this, $filters['property']) === (string) $value,
                                'border-slate-300 bg-white text-slate-600 hover:border-slate-400' => (string) data_get($this, $filters['property']) !== (string) $value])>
                        {{ $optionLabel }}
                    </button>
                @endforeach
            </div>
        @endif

        <div class="a-card overflow-hidden">
            @if ($records->isEmpty())
                <p class="px-5 py-16 text-center text-sm text-slate-500">Nothing here yet.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($records as $record)
                        @php($p = $present($record))
                        <li wire:key="row-{{ $record->getKey() }}" @class(['flex items-center gap-3 px-4 py-3', 'opacity-60' => ! $p['active']])>
                            @if ($sortable)
                                <div class="flex flex-col">
                                    <button type="button" wire:click="move({{ $record->getKey() }}, -1)" @disabled($loop->first) class="rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 disabled:invisible" aria-label="Move up">@svg('lucide-chevron-up', 'size-4')</button>
                                    <button type="button" wire:click="move({{ $record->getKey() }}, 1)" @disabled($loop->last) class="rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 disabled:invisible" aria-label="Move down">@svg('lucide-chevron-down', 'size-4')</button>
                                </div>
                            @endif
                            <span class="grid size-9 shrink-0 place-items-center rounded-md bg-navy-50 text-navy-700">
                                @if ($p['icon'] && ($svg = rescue(fn () => svg('lucide-'.$p['icon'], 'size-4')->toHtml(), null, false))) {!! $svg !!} @else @svg('lucide-square', 'size-4 opacity-30') @endif
                            </span>
                            <button type="button" wire:click="startEdit({{ $record->getKey() }})" class="min-w-0 flex-1 text-left">
                                <span class="block truncate text-sm font-semibold text-slate-900 hover:text-navy-700">{{ $p['title'] ?: '(untitled)' }}</span>
                                @if ($p['meta']) <span class="block truncate text-xs text-slate-500">{{ $p['meta'] }}</span> @endif
                            </button>
                            @if ($p['review'])
                                <span class="hidden shrink-0 items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800 sm:inline-flex">@svg('lucide-flag', 'size-3') Needs review</span>
                            @endif
                            @if ($hasActive)
                                <button type="button" wire:click="toggle({{ $record->getKey() }})" role="switch" aria-checked="{{ $p['active'] ? 'true' : 'false' }}"
                                        title="{{ $p['active'] ? 'Visible: click to hide' : 'Hidden: click to show' }}"
                                        @class(['relative h-5 w-9 shrink-0 rounded-full transition', 'bg-emerald-500' => $p['active'], 'bg-slate-300' => ! $p['active']])>
                                    <span class="sr-only">Visible on website</span>
                                    <span @class(['absolute top-0.5 size-4 rounded-full bg-white shadow transition-all', 'left-[1.125rem]' => $p['active'], 'left-0.5' => ! $p['active']])></span>
                                </button>
                            @endif
                            <div class="flex shrink-0 items-center gap-1">
                                @if ($p['url'])
                                    <a href="{{ $p['url'] }}" target="_blank" rel="noopener" class="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" title="View on site">@svg('lucide-external-link', 'size-4')</a>
                                @endif
                                <button type="button" wire:click="startEdit({{ $record->getKey() }})" class="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" title="Edit">@svg('lucide-pencil', 'size-4')</button>
                                @can('admin')
                                    <button type="button" wire:click="delete({{ $record->getKey() }})" wire:confirm="Delete “{{ $p['title'] }}”? This cannot be undone." class="rounded p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Delete">@svg('lucide-trash-2', 'size-4')</button>
                                @endcan
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</div>
