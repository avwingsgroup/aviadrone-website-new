<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Users & roles')]
class Users extends Component
{
    /** null = closed, 0 = new user, otherwise the user id being edited */
    public ?int $editing = null;

    public string $name = '';

    public string $email = '';

    public string $role = 'editor';

    public bool $isActive = true;

    public string $password = '';

    public function mount(): void
    {
        Gate::authorize('admin');
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->reset('name', 'email', 'password');
        $this->role = Role::Editor->value;
        $this->isActive = true;
        $this->editing = 0;
    }

    public function edit(int $id): void
    {
        $user = User::findOrFail($id);
        $this->resetValidation();
        $this->editing = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role->value;
        $this->isActive = $user->is_active;
        $this->password = '';
    }

    public function cancel(): void
    {
        $this->editing = null;
    }

    public function save(): void
    {
        Gate::authorize('admin');

        $user = $this->editing ? User::findOrFail($this->editing) : null;

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::enum(Role::class)],
            'isActive' => ['boolean'],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(12)->letters()->mixedCase()->numbers()],
        ], [], ['isActive' => 'active']);

        if ($user && $user->is(auth()->user()) && ($this->role !== Role::Admin->value || ! $this->isActive)) {
            $this->addError('role', 'You cannot remove your own administrator access or deactivate yourself.');

            return;
        }

        if ($user?->isAdmin() && ($this->role !== Role::Admin->value || ! $this->isActive) && $this->activeAdmins() <= 1) {
            $this->addError('role', 'At least one active administrator is required.');

            return;
        }

        $data = ['name' => $this->name, 'email' => mb_strtolower($this->email), 'role' => $this->role, 'is_active' => $this->isActive];
        if ($this->password !== '') {
            $data['password'] = Hash::make($this->password);
        }

        $user ? $user->update($data) : User::create($data);

        $this->editing = null;
        $this->password = '';
        $this->dispatch('notify', message: 'User saved.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('admin');

        $user = User::findOrFail($id);
        if ($user->is(auth()->user())) {
            $this->dispatch('notify', type: 'error', message: 'You cannot delete your own account.');

            return;
        }
        if ($user->isAdmin() && $user->is_active && $this->activeAdmins() <= 1) {
            $this->dispatch('notify', type: 'error', message: 'At least one active administrator is required.');

            return;
        }

        $user->delete();
        $this->dispatch('notify', message: 'User deleted.');
    }

    private function activeAdmins(): int
    {
        return User::where('role', Role::Admin)->where('is_active', true)->count();
    }

    public function render()
    {
        return view('livewire.admin.users', [
            'users' => User::orderBy('name')->get(),
            'roles' => Role::cases(),
        ]);
    }
}
