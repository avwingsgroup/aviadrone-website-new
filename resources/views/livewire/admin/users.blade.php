<div class="max-w-5xl space-y-4">
    <div class="flex flex-wrap items-start gap-4">
        <dl class="flex-1 space-y-1 text-sm text-slate-600">
            @foreach ($roles as $r)
                <div><dt class="inline font-semibold text-slate-800">{{ $r->label() }}:</dt> <dd class="inline">{{ $r->description() }}</dd></div>
            @endforeach
        </dl>
        @if ($editing === null)
            <button type="button" wire:click="create" class="a-btn-primary">@svg('lucide-user-plus', 'size-4') Add user</button>
        @endif
    </div>

    @if ($editing !== null)
        <form wire:submit="save" class="a-card p-5" novalidate>
            <h2 class="font-semibold text-slate-900">{{ $editing ? 'Edit user' : 'New user' }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="u-name" class="a-label">Name</label>
                    <input id="u-name" type="text" wire:model="name" class="a-input" autocomplete="off">
                    @error('name') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="u-email" class="a-label">Email</label>
                    <input id="u-email" type="email" wire:model="email" class="a-input" autocomplete="off">
                    @error('email') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="u-role" class="a-label">Role</label>
                    <select id="u-role" wire:model="role" class="a-input">
                        @foreach ($roles as $r) <option value="{{ $r->value }}">{{ $r->label() }}</option> @endforeach
                    </select>
                    @error('role') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="u-password" class="a-label">{{ $editing ? 'New password (leave empty to keep)' : 'Password' }}</label>
                    <input id="u-password" type="password" wire:model="password" class="a-input" autocomplete="new-password">
                    @error('password') <p class="a-error">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-slate-500">At least 12 characters with upper- and lower-case letters and a number.</p>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2">
                    <input type="checkbox" wire:model="isActive" class="rounded border-slate-300 text-navy-700"> Account active (inactive users cannot sign in)
                </label>
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" wire:click="cancel" class="a-btn-secondary">Cancel</button>
                <button type="submit" class="a-btn-primary" wire:loading.attr="disabled" wire:target="save">Save user</button>
            </div>
        </form>
    @endif

    <div class="a-card overflow-x-auto">
        <table class="a-table">
            <thead>
                <tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Last sign-in</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $u)
                    <tr wire:key="user-{{ $u->id }}">
                        <td>
                            <p class="font-semibold text-slate-900">{{ $u->name }} @if ($u->is(auth()->user())) <span class="text-xs font-normal text-slate-400">(you)</span> @endif</p>
                            <p class="text-xs text-slate-500">{{ $u->email }}</p>
                        </td>
                        <td>{{ $u->role->label() }}</td>
                        <td>
                            <span @class(['rounded-full px-2 py-0.5 text-[11px] font-semibold', 'bg-emerald-100 text-emerald-800' => $u->is_active, 'bg-slate-100 text-slate-500' => ! $u->is_active])>{{ $u->is_active ? 'Active' : 'Inactive' }}</span>
                        </td>
                        <td class="text-xs text-slate-500">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="whitespace-nowrap text-right">
                            <button type="button" wire:click="edit({{ $u->id }})" class="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" title="Edit">@svg('lucide-pencil', 'size-4')</button>
                            @unless ($u->is(auth()->user()))
                                <button type="button" wire:click="delete({{ $u->id }})" wire:confirm="Delete {{ $u->name }}?" class="rounded p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Delete">@svg('lucide-trash-2', 'size-4')</button>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
