<div class="grid gap-6 lg:grid-cols-[15rem_1fr]">
    <nav aria-label="Content sections" class="lg:sticky lg:top-24 lg:self-start">
        <label for="section-select" class="sr-only">Section</label>
        <select id="section-select" wire:model.live="page" class="a-input lg:hidden">
            @foreach ($sections as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
        </select>
        <ul class="hidden space-y-0.5 lg:block">
            @foreach ($sections as $key => $label)
                <li>
                    <button type="button" wire:click="$set('page', '{{ $key }}')"
                            @class(['flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-sm transition',
                                'bg-navy-700 font-semibold text-white' => $page === $key, 'text-slate-700 hover:bg-slate-100' => $page !== $key])>
                        <span class="flex-1">{{ $label }}</span>
                        @if ($counts[$key]->review ?? 0) @svg('lucide-flag', 'size-3.5 text-amber-500') @endif
                        <span @class(['text-xs', 'text-white/70' => $page === $key, 'text-slate-400' => $page !== $key])>{{ $counts[$key]->total ?? 0 }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="space-y-3">
        <p class="text-sm text-slate-600">Headings and text for <strong>{{ $sections[$page] ?? $page }}</strong>. English is required; other languages fall back to English when empty.</p>

        @foreach ($blocks as $block)
            <div wire:key="block-{{ $block->id }}" @class(['a-card', 'ring-2 ring-navy-500/30' => $edit === $block->id])>
                @if ($edit === $block->id)
                    <form wire:submit="save" class="space-y-4 p-5" x-data="{ lang: 'en' }" novalidate>
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $block->label }}</p>
                                <p class="font-mono text-[11px] text-slate-400">{{ $block->key }}</p>
                            </div>
                        </div>
                        @include('livewire.admin.partials.locale-tabs')
                        @include('livewire.admin.partials.field', ['name' => 'value', 'f' => [
                            'label' => 'Text', 'translatable' => true, 'required' => true,
                            'type' => $block->type === 'textarea' ? 'textarea' : 'text',
                            'rows' => $block->type === 'textarea' ? 6 : 3,
                            'hint' => $block->type === 'textarea' ? 'Separate paragraphs with a blank line.' : null,
                        ]])
                        @include('livewire.admin.partials.field', ['name' => 'needs_review', 'f' => [
                            'label' => 'Needs review', 'type' => 'checkbox',
                            'hint' => 'Marks the text as proposed (badge shown to signed-in admins only). Untick once approved.',
                        ]])
                        <div class="flex justify-end gap-2">
                            <button type="button" wire:click="cancel" class="a-btn-secondary">Cancel</button>
                            <button type="submit" class="a-btn-primary" wire:loading.attr="disabled" wire:target="save">Save</button>
                        </div>
                    </form>
                @else
                    <button type="button" wire:click="startEdit({{ $block->id }})" class="group flex w-full items-start gap-4 p-4 text-left hover:bg-slate-50">
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                                {{ $block->label }}
                                @if ($block->needs_review)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">@svg('lucide-flag', 'size-3') Proposed</span>
                                @endif
                            </span>
                            <span class="mt-1 line-clamp-2 block text-sm text-slate-600">{{ $block->t('value', 'en') }}</span>
                            <span class="mt-1.5 flex gap-1">
                                @foreach (array_keys(locales()) as $code)
                                    <span @class(['rounded px-1.5 py-px text-[10px] font-bold uppercase',
                                        'bg-emerald-50 text-emerald-700' => filled($block->translations('value')[$code] ?? null),
                                        'bg-slate-100 text-slate-400 line-through' => blank($block->translations('value')[$code] ?? null)])>{{ $code }}</span>
                                @endforeach
                            </span>
                        </span>
                        @svg('lucide-pencil', 'mt-1 size-4 shrink-0 text-slate-300 group-hover:text-navy-600')
                    </button>
                @endif
            </div>
        @endforeach
    </div>
</div>
