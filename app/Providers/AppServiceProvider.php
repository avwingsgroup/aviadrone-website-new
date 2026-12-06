<?php

namespace App\Providers;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Services\Seo;
use App\Support\Content;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Content::class);
        $this->app->scoped(Seo::class);
    }

    public function boot(): void
    {
        // Role-based access: "admin" can do everything; editors manage content.
        Gate::define('admin', fn (User $user) => $user->isAdmin());
        Gate::define('delete-inquiries', fn (User $user) => $user->isAdmin());

        // Livewire requests from public pages keep the page's locale.
        Livewire::addPersistentMiddleware([SetLocale::class]);
    }
}
