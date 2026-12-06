<div class="a-card p-6 sm:p-8">
    <h1 class="font-display text-2xl font-semibold uppercase tracking-wide text-slate-900">Sign in</h1>
    <p class="mt-1 text-sm text-slate-500">Website administration</p>

    <form wire:submit="login" class="mt-6 space-y-4" novalidate>
        <div>
            <label for="email" class="a-label">Email</label>
            <input id="email" type="email" wire:model="email" autocomplete="username" autofocus required class="a-input"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <p id="email-error" class="a-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="a-label">Password</label>
            <input id="password" type="password" wire:model="password" autocomplete="current-password" required class="a-input"
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password') <p id="password-error" class="a-error">{{ $message }}</p> @enderror
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" wire:model="remember" class="rounded border-slate-300 text-navy-700"> Keep me signed in
        </label>
        <button type="submit" class="a-btn-primary w-full" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="login">Sign in</span>
            <span wire:loading wire:target="login">Signing in…</span>
        </button>
    </form>
</div>
