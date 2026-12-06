<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as [$label, $value, $icon, $url])
            <a href="{{ $url }}" wire:navigate class="a-card flex items-center gap-4 p-5 transition hover:border-navy-500/40 hover:shadow">
                <span class="grid size-11 place-items-center rounded-lg bg-navy-50 text-navy-700">@svg('lucide-'.$icon, 'size-5')</span>
                <span>
                    <span class="block text-2xl font-semibold text-slate-900">{{ $value }}</span>
                    <span class="block text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</span>
                </span>
            </a>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-5">
        <section class="a-card xl:col-span-3" aria-labelledby="recent-title">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 id="recent-title" class="font-semibold text-slate-900">Recent inquiries</h2>
                <a href="{{ route('admin.inquiries') }}" wire:navigate class="text-sm font-medium text-navy-600 hover:underline">View all</a>
            </div>
            @if ($recent->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-slate-500">No inquiries yet. Submissions from the contact form will appear here.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($recent as $inquiry)
                        <li>
                            <a href="{{ route('admin.inquiries', ['view' => $inquiry->id]) }}" wire:navigate class="flex items-start gap-4 px-5 py-3.5 hover:bg-slate-50">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-slate-900">{{ $inquiry->subject }}</span>
                                    <span class="block truncate text-xs text-slate-500">{{ $inquiry->name }}@if ($inquiry->organization) · {{ $inquiry->organization }}@endif · {{ $inquiry->email }}</span>
                                </span>
                                <span class="shrink-0 text-right">
                                    <span class="inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $inquiry->status->color() }}">{{ $inquiry->status->label() }}</span>
                                    <span class="mt-1 block text-[11px] text-slate-400">{{ $inquiry->created_at->diffForHumans() }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="a-card xl:col-span-2" aria-labelledby="checklist-title">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 id="checklist-title" class="font-semibold text-slate-900">Go-live checklist</h2>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($checklist as [$label, $ok, $hint])
                    <li class="flex items-start gap-3 px-5 py-3 text-sm">
                        @if ($ok)
                            @svg('lucide-circle-check', 'mt-0.5 size-4 shrink-0 text-emerald-600')
                        @else
                            @svg('lucide-circle-alert', 'mt-0.5 size-4 shrink-0 text-amber-500')
                        @endif
                        <span>
                            <span class="block font-medium text-slate-800">{{ $label }}</span>
                            @unless ($ok) <span class="block text-xs text-slate-500">{{ $hint }}</span> @endunless
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <section class="a-card" aria-labelledby="review-title">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 id="review-title" class="font-semibold text-slate-900">Needs confirmation before publication</h2>
            <p class="mt-0.5 text-sm text-slate-500">Items flagged during the build because the company profile did not confirm them. Edit each item and clear its review flag once approved.</p>
        </div>
        @if ($review->isEmpty())
            <p class="px-5 py-8 text-center text-sm text-emerald-700">Everything has been reviewed.</p>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($review as $item)
                    <li>
                        <a href="{{ $item['url'] }}" wire:navigate class="flex items-start gap-4 px-5 py-3.5 hover:bg-amber-50/50">
                            @svg('lucide-flag', 'mt-0.5 size-4 shrink-0 text-amber-500')
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-slate-900">{{ $item['title'] }} <span class="ml-1 text-xs font-normal text-slate-500">{{ $item['type'] }}</span></span>
                                @if ($item['note']) <span class="block text-xs text-slate-600">{{ $item['note'] }}</span> @endif
                            </span>
                            @svg('lucide-chevron-right', 'mt-0.5 size-4 shrink-0 text-slate-400')
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
