<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-3">
        <div class="relative min-w-60 flex-1">
            @svg('lucide-search', 'pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400')
            <label for="search" class="sr-only">Search inquiries</label>
            <input id="search" type="search" wire:model.live.debounce.300ms="search" placeholder="Search name, email, organization or subject…" class="a-input pl-9">
        </div>
        <label for="status" class="sr-only">Status</label>
        <select id="status" wire:model.live="status" class="a-input w-auto">
            <option value="">All (excluding spam)</option>
            @foreach ($statuses as $s)
                <option value="{{ $s->value }}">{{ $s->label() }} ({{ $counts[$s->value] ?? 0 }})</option>
            @endforeach
        </select>
        <button type="button" wire:click="export" class="a-btn-secondary">@svg('lucide-download', 'size-4') Export CSV</button>
    </div>

    <div class="grid gap-4 xl:grid-cols-5">
        <div @class(['a-card overflow-hidden', 'xl:col-span-2' => $current, 'xl:col-span-5' => ! $current])>
            @if ($inquiries->isEmpty())
                <p class="px-5 py-16 text-center text-sm text-slate-500">No inquiries match these filters.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($inquiries as $inquiry)
                        <li wire:key="inq-{{ $inquiry->id }}">
                            <button type="button" wire:click="open({{ $inquiry->id }})"
                                    @class(['flex w-full items-start gap-3 px-4 py-3 text-left transition', 'bg-navy-50' => $current?->id === $inquiry->id, 'hover:bg-slate-50' => $current?->id !== $inquiry->id])>
                                <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-sky-500' => ! $inquiry->read_at, 'bg-transparent' => $inquiry->read_at])></span>
                                <span class="min-w-0 flex-1">
                                    <span @class(['block truncate text-sm text-slate-900', 'font-semibold' => ! $inquiry->read_at])>{{ $inquiry->subject }}</span>
                                    <span class="block truncate text-xs text-slate-500">{{ $inquiry->name }}@if ($inquiry->organization) · {{ $inquiry->organization }}@endif</span>
                                    @if ($inquiry->service) <span class="block truncate text-xs text-slate-400">{{ $inquiry->service }}</span> @endif
                                </span>
                                <span class="shrink-0 text-right">
                                    <span class="inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $inquiry->status->color() }}">{{ $inquiry->status->label() }}</span>
                                    <span class="mt-1 block text-[11px] text-slate-400" title="{{ $inquiry->created_at->toDayDateTimeString() }}">{{ $inquiry->created_at->format('d M Y') }}</span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
                @if ($inquiries->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3">{{ $inquiries->links() }}</div>
                @endif
            @endif
        </div>

        @if ($current)
            <article class="a-card xl:col-span-3" wire:key="detail-{{ $current->id }}" aria-labelledby="inquiry-subject">
                <header class="flex items-start gap-3 border-b border-slate-200 px-5 py-4">
                    <div class="min-w-0 flex-1">
                        <h2 id="inquiry-subject" class="text-lg font-semibold text-slate-900">{{ $current->subject }}</h2>
                        <p class="text-xs text-slate-500">Received {{ $current->created_at->toDayDateTimeString() }} · via /{{ $current->locale }}/contact</p>
                    </div>
                    <button type="button" wire:click="close" class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Close">@svg('lucide-x', 'size-5')</button>
                </header>

                <dl class="grid gap-x-6 gap-y-3 px-5 py-4 text-sm sm:grid-cols-2">
                    @foreach ([
                        'Name' => $current->name,
                        'Organization' => $current->organization,
                        'Email' => $current->email,
                        'Phone' => $current->phone,
                        'Country' => $current->countryName(),
                        'Service' => $current->service,
                    ] as $label => $value)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                            <dd class="mt-0.5 break-words text-slate-800">
                                @if (! $value) <span class="text-slate-400">–</span>
                                @elseif ($label === 'Email') <a href="mailto:{{ $value }}" class="text-navy-600 hover:underline">{{ $value }}</a>
                                @elseif ($label === 'Phone') <a href="{{ tel_href($value) }}" class="text-navy-600 hover:underline">{{ $value }}</a>
                                @else {{ $value }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>

                <div class="border-y border-slate-100 bg-slate-50/60 px-5 py-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Message</p>
                    <div class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed text-slate-800">{{ $current->message }}</div>
                </div>

                <div class="flex flex-wrap gap-2 px-5 pt-4">
                    <a href="mailto:{{ $current->email }}?subject={{ rawurlencode('Re: '.$current->subject) }}" class="a-btn-primary">@svg('lucide-reply', 'size-4') Reply by email</a>
                    @if ($current->status !== \App\Enums\InquiryStatus::Replied)
                        <button type="button" wire:click="setStatus({{ $current->id }}, 'replied')" class="a-btn-secondary">@svg('lucide-check', 'size-4') Mark replied</button>
                    @endif
                    @if ($current->status !== \App\Enums\InquiryStatus::Spam)
                        <button type="button" wire:click="setStatus({{ $current->id }}, 'spam')" class="a-btn-secondary">@svg('lucide-ban', 'size-4') Spam</button>
                    @endif
                </div>

                <form wire:submit="save" class="space-y-4 px-5 py-4">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="editStatus" class="a-label">Status</label>
                            <select id="editStatus" wire:model="editStatus" class="a-input">
                                @foreach ($statuses as $s) <option value="{{ $s->value }}">{{ $s->label() }}</option> @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="notes" class="a-label">Internal notes</label>
                        <textarea id="notes" wire:model="notes" rows="4" class="a-input" placeholder="Visible to admin users only"></textarea>
                        @error('notes') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <button type="submit" class="a-btn-primary" wire:loading.attr="disabled" wire:target="save">Save</button>
                        @can('delete-inquiries')
                            <button type="button" wire:click="delete({{ $current->id }})" wire:confirm="Delete this inquiry permanently?" class="a-btn-danger">@svg('lucide-trash-2', 'size-4') Delete</button>
                        @endcan
                    </div>
                </form>

                <footer class="border-t border-slate-100 px-5 py-3 text-[11px] text-slate-400">
                    IP {{ $current->ip_address ?: 'n/a' }} · {{ \Illuminate\Support\Str::limit($current->user_agent, 120) }}
                </footer>
            </article>
        @endif
    </div>
</div>
