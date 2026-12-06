<?php

namespace App\Http\Controllers;

use App\Services\Seo;
use App\Support\Images;
use Illuminate\Contracts\View\View;

class ServiceController extends Controller
{
    public function __construct(private readonly Seo $seo) {}

    public function index(): View
    {
        $this->seo->page('services', __('site.nav.services'))
            ->breadcrumbs([__('site.nav.services') => lroute('services.index')])
            ->image('images/site/surveillance-gimbal.jpg');

        return view('pages.services.index');
    }

    public function show(string $service): View
    {
        $service = content()->service($service) ?? abort(404);

        $this->seo
            ->set($service->t('meta_title') ?: $service->t('title'), $service->t('meta_description') ?: $service->t('summary'))
            ->image(Images::get($service->image) ? Images::fallback($service->image) : null)
            ->breadcrumbs([
                __('site.nav.services') => lroute('services.index'),
                $service->t('title') => lroute('services.show', ['service' => $service->slug]),
            ])
            ->schema([
                '@type' => 'Service',
                'name' => $service->t('title'),
                'description' => $service->t('summary'),
                'serviceType' => $service->t('title', 'en'),
                'url' => lroute('services.show', ['service' => $service->slug]),
                'provider' => ['@id' => $this->seo->organizationId()],
                'areaServed' => ['@type' => 'Place', 'name' => 'Africa and international'],
            ]);

        $others = content()->services()->where('slug', '!=', $service->slug)->values();

        return view('pages.services.show', compact('service', 'others'));
    }
}
