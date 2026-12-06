<?php

namespace App\Http\Controllers;

use App\Services\Seo;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function __construct(private readonly Seo $seo) {}

    public function home(): View
    {
        $this->seo->page('home', __('site.meta.home_title'), __('site.meta.default_description'))
            ->image('images/og-default.jpg');

        if ($office = content()->offices()->firstWhere('is_primary', true)) {
            $this->seo->schema($this->seo->localBusiness($office));
        }

        return view('pages.home');
    }

    public function about(): View
    {
        $this->seo->page('about', __('site.nav.about'))
            ->breadcrumbs([__('site.nav.about') => lroute('about')])
            ->image('images/site/about-drone.jpg');

        return view('pages.about');
    }

    public function industries(): View
    {
        $this->seo->page('industries', __('site.nav.industries'))
            ->breadcrumbs([__('site.nav.industries') => lroute('industries')])
            ->image('images/site/industry-oil-gas.jpg');

        return view('pages.industries');
    }

    public function technology(): View
    {
        $this->seo->page('technology', __('site.nav.technology'))
            ->breadcrumbs([__('site.nav.technology') => lroute('technology')])
            ->image('images/site/platform-vtol.jpg');

        return view('pages.technology');
    }

    public function operations(): View
    {
        $this->seo->page('operations', __('site.nav.operations'))
            ->breadcrumbs([__('site.nav.operations') => lroute('operations')])
            ->image('images/site/helicopter.jpg');

        return view('pages.operations');
    }

    public function compliance(): View
    {
        $this->seo->page('compliance', __('site.nav.compliance'))
            ->breadcrumbs([__('site.nav.compliance') => lroute('compliance')]);

        return view('pages.compliance');
    }

    public function experience(): View
    {
        $this->seo->page('experience', __('site.nav.experience'))
            ->breadcrumbs([__('site.nav.experience') => lroute('experience')])
            ->image('images/site/pipeline.jpg');

        return view('pages.experience');
    }

    public function contact(): View
    {
        $this->seo->page('contact', __('site.nav.contact'))
            ->breadcrumbs([__('site.nav.contact') => lroute('contact')]);

        foreach (content()->offices() as $office) {
            $this->seo->schema($this->seo->localBusiness($office));
        }

        return view('pages.contact');
    }

    public function privacy(): View
    {
        $this->seo->page('privacy', __('site.privacy.title'))
            ->breadcrumbs([__('site.privacy.title') => lroute('privacy')]);

        return view('pages.privacy');
    }
}
