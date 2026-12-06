<?php

use App\Http\Controllers\Admin\LogoutController;
use App\Http\Controllers\LocaleRedirectController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SetLocale;
use App\Livewire\Admin;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Root, sitemap and robots
|--------------------------------------------------------------------------
*/

Route::get('/', [LocaleRedirectController::class, 'root'])->name('root');
Route::get('sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');

/*
|--------------------------------------------------------------------------
| Admin area (not localized)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', Admin\Login::class)->middleware('guest')->name('login');

    Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
        Route::post('logout', LogoutController::class)->name('logout');
        Route::get('/', Admin\Dashboard::class)->name('dashboard');
        Route::get('inquiries', Admin\Inquiries::class)->name('inquiries');
        Route::get('content', Admin\ContentBlocks::class)->name('content');
        Route::get('services', Admin\Resources\Services::class)->name('services');
        Route::get('industries', Admin\Resources\Industries::class)->name('industries');
        Route::get('technologies', Admin\Resources\Technologies::class)->name('technologies');
        Route::get('experiences', Admin\Resources\Experiences::class)->name('experiences');
        Route::get('features', Admin\Resources\Features::class)->name('features');
        Route::get('offices', Admin\Resources\Offices::class)->name('offices');
        Route::get('media', Admin\MediaLibrary::class)->name('media');
        Route::get('seo', Admin\SeoManager::class)->name('seo');

        Route::middleware('can:admin')->group(function () {
            Route::get('settings', Admin\Settings::class)->name('settings');
            Route::get('users', Admin\Users::class)->name('users');
        });
    });
});

/*
|--------------------------------------------------------------------------
| Public website: /{locale}/...
|--------------------------------------------------------------------------
*/

Route::prefix('{locale}')
    ->where(['locale' => implode('|', array_keys(config('site.locales')))])
    ->middleware(SetLocale::class)
    ->group(function () {
        Route::get('/', [PageController::class, 'home'])->name('home');
        Route::get('about', [PageController::class, 'about'])->name('about');
        Route::get('services', [ServiceController::class, 'index'])->name('services.index');
        Route::get('services/{service}', [ServiceController::class, 'show'])->name('services.show');
        Route::get('industries', [PageController::class, 'industries'])->name('industries');
        Route::get('technology', [PageController::class, 'technology'])->name('technology');
        Route::get('operations', [PageController::class, 'operations'])->name('operations');
        Route::get('compliance', [PageController::class, 'compliance'])->name('compliance');
        Route::get('experience', [PageController::class, 'experience'])->name('experience');
        Route::get('contact', [PageController::class, 'contact'])->name('contact');
        Route::get('privacy', [PageController::class, 'privacy'])->name('privacy');
    });

// Un-prefixed URLs (old links, typed URLs) → permanent redirect to English.
Route::get('{path}', [LocaleRedirectController::class, 'legacy'])
    ->where('path', '(about|services|services/[a-z0-9-]+|industries|technology|operations|compliance|experience|contact|privacy)');
