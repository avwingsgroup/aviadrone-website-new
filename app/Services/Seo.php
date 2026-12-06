<?php

namespace App\Services;

use App\Models\Office;
use Illuminate\Support\Facades\Route;

/**
 * Request-scoped SEO state. Controllers fill it, the layout renders it.
 */
class Seo
{
    public string $title = '';

    public string $description = '';

    public ?string $image = null;

    public string $type = 'website';

    public bool $noindex = false;

    /** An OG image chosen in the admin wins over the page's default image. */
    private bool $imageFromCms = false;

    /** @var list<array{name: string, url: string}> */
    public array $breadcrumbs = [];

    /** @var list<array<string, mixed>> */
    public array $schemas = [];

    /**
     * Load title/description for a page key from the CMS (with fallbacks).
     */
    public function page(string $page, string $fallbackTitle = '', string $fallbackDescription = ''): static
    {
        $meta = content()->seo($page);

        $this->title = $meta?->t('title') ?: $fallbackTitle;
        $this->description = $meta?->t('description') ?: $fallbackDescription;
        if ($meta?->og_image) {
            $this->image = asset($meta->og_image);
            $this->imageFromCms = true;
        }
        $this->noindex = (bool) $meta?->noindex;

        return $this;
    }

    public function set(string $title, string $description = ''): static
    {
        $this->title = $title;
        $this->description = $description ?: $this->description;

        return $this;
    }

    public function image(?string $path): static
    {
        if ($path && ! $this->imageFromCms) {
            $this->image = str_starts_with($path, 'http') ? $path : asset($path);
        }

        return $this;
    }

    /** @param  array<string, string>  $crumbs  name => url */
    public function breadcrumbs(array $crumbs): static
    {
        $this->breadcrumbs = [['name' => __('site.nav.home'), 'url' => lroute('home')]];

        foreach ($crumbs as $name => $url) {
            $this->breadcrumbs[] = ['name' => $name, 'url' => $url];
        }

        return $this;
    }

    /** @param  array<string, mixed>  $schema */
    public function schema(array $schema): static
    {
        $this->schemas[] = $schema;

        return $this;
    }

    public function brand(): string
    {
        return setting('company_name', config('site.company.name'));
    }

    public function fullTitle(): string
    {
        if ($this->title === '') {
            return $this->brand();
        }

        return str_contains($this->title, 'Aviadrones') ? $this->title : $this->title.' | '.config('site.title_suffix', $this->brand());
    }

    public function canonical(): string
    {
        return url()->current();
    }

    public function ogImage(): string
    {
        return $this->image ?? asset('images/og-default.jpg');
    }

    /** @return array<string, string> locale => absolute URL */
    public function alternates(): array
    {
        $route = Route::current();

        if (! $route || ! in_array('locale', $route->parameterNames(), true)) {
            return [];
        }

        $urls = [];
        foreach (array_keys(locales()) as $locale) {
            $urls[$locale] = switch_locale_url($locale);
        }

        return $urls;
    }

    /** @return list<array<string, mixed>> */
    public function jsonLd(): array
    {
        $graph = [$this->organization(), $this->website()];

        if (count($this->breadcrumbs) > 1) {
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect($this->breadcrumbs)->values()->map(fn ($crumb, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $crumb['name'],
                    'item' => $crumb['url'],
                ])->all(),
            ];
        }

        return [['@context' => 'https://schema.org', '@graph' => [...$graph, ...$this->schemas]]];
    }

    public function organizationId(): string
    {
        return url('/').'#organization';
    }

    /** @return array<string, mixed> */
    public function organization(): array
    {
        $offices = content()->offices();
        $primary = $offices->firstWhere('is_primary', true) ?? $offices->first();

        return array_filter([
            '@type' => 'Organization',
            '@id' => $this->organizationId(),
            'name' => $this->brand(),
            'legalName' => setting('legal_name', config('site.company.legal_name')),
            'url' => url('/'),
            'logo' => asset('images/brand/logo-mark.png'),
            'description' => __('site.meta.default_description'),
            'email' => setting('primary_email', 'info@aviadrones.com'),
            'telephone' => $primary?->phones[0] ?? null,
            'address' => $primary ? $this->postalAddress($primary) : null,
            'location' => $offices->map(fn (Office $office) => [
                '@type' => 'Place',
                'name' => $office->t('name'),
                'address' => $this->postalAddress($office),
            ])->values()->all(),
            'contactPoint' => $offices->flatMap(fn (Office $office) => collect($office->phones ?? [])->map(fn ($phone) => [
                '@type' => 'ContactPoint',
                'telephone' => $phone,
                'contactType' => 'customer service',
                'areaServed' => $office->country_code,
                'availableLanguage' => ['English', 'French'],
            ]))->values()->all(),
            'sameAs' => array_values(array_filter([
                setting('linkedin_url'), setting('x_url'), setting('facebook_url'), setting('instagram_url'), setting('youtube_url'),
            ])),
        ]);
    }

    /** @return array<string, mixed> */
    public function localBusiness(Office $office): array
    {
        return array_filter([
            '@type' => 'ProfessionalService',
            '@id' => url('/').'#office-'.$office->id,
            'name' => $this->brand().' — '.$office->city,
            'parentOrganization' => ['@id' => $this->organizationId()],
            'url' => lroute('contact'),
            'image' => asset('images/og-default.jpg'),
            'telephone' => $office->phones[0] ?? null,
            'email' => $office->emails[0] ?? null,
            'address' => $this->postalAddress($office),
            'geo' => $office->latitude ? [
                '@type' => 'GeoCoordinates',
                'latitude' => $office->latitude,
                'longitude' => $office->longitude,
            ] : null,
        ]);
    }

    /** @return array<string, mixed> */
    private function postalAddress(Office $office): array
    {
        return array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $office->t('address', 'en') ?: null,
            'addressLocality' => $office->city,
            'addressCountry' => $office->country_code,
        ]);
    }

    /** @return array<string, mixed> */
    private function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => url('/').'#website',
            'url' => url('/'),
            'name' => $this->brand(),
            'inLanguage' => array_keys(locales()),
            'publisher' => ['@id' => $this->organizationId()],
        ];
    }
}
