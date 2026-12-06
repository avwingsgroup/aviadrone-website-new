<?php

namespace App\Http\Controllers;

use App\Support\ContentCache;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /** Named routes included in the sitemap, with priority. */
    private const PAGES = [
        'home' => '1.0',
        'about' => '0.8',
        'services.index' => '0.9',
        'industries' => '0.8',
        'technology' => '0.7',
        'operations' => '0.7',
        'compliance' => '0.6',
        'experience' => '0.7',
        'contact' => '0.8',
        'privacy' => '0.2',
    ];

    public function sitemap(): Response
    {
        $xml = ContentCache::remember('sitemap.xml', function () {
            $entries = [];

            foreach (self::PAGES as $name => $priority) {
                if (content()->seo($name === 'services.index' ? 'services' : $name)?->noindex) {
                    continue;
                }
                $entries[] = $this->entry(fn ($locale) => route($name, ['locale' => $locale]), $priority);
            }

            foreach (content()->services() as $service) {
                $entries[] = $this->entry(
                    fn ($locale) => route('services.show', ['locale' => $locale, 'service' => $service->slug]),
                    '0.8',
                    $service->updated_at?->toAtomString()
                );
            }

            return view('sitemap', ['entries' => array_merge(...$entries)])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = app()->environment('production')
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /livewire', 'Allow: /', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * One <url> per locale, each listing every alternate (hreflang).
     *
     * @return list<array{loc: string, alternates: array<string, string>, priority: string, lastmod: ?string}>
     */
    private function entry(callable $url, string $priority, ?string $lastmod = null): array
    {
        $alternates = [];
        foreach (array_keys(locales()) as $locale) {
            $alternates[$locale] = $url($locale);
        }

        return array_map(fn ($loc) => [
            'loc' => $loc,
            'alternates' => $alternates,
            'priority' => $priority,
            'lastmod' => $lastmod,
        ], array_values($alternates));
    }
}
