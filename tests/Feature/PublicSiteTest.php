<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use App\Models\Service;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
    }

    /** @return array<string, array{string}> */
    public static function locales(): array
    {
        return ['en' => ['en'], 'es' => ['es'], 'de' => ['de'], 'fr' => ['fr'], 'pt' => ['pt']];
    }

    #[DataProvider('locales')]
    public function test_every_page_renders_in_every_language(string $locale): void
    {
        $paths = ['', 'about', 'services', 'industries', 'technology', 'operations', 'compliance', 'experience', 'contact', 'privacy'];

        foreach ($paths as $path) {
            $this->get("/{$locale}/{$path}")->assertOk()->assertSee('<html lang="'.$locale.'"', false);
        }

        foreach (content()->services() as $service) {
            $this->get("/{$locale}/services/{$service->slug}")->assertOk()->assertSee($service->t('title', $locale));
        }
    }

    public function test_pages_declare_canonical_and_hreflang_alternates(): void
    {
        $response = $this->get('/fr/about')->assertOk();

        $response->assertSee('<link rel="canonical" href="'.url('/fr/about').'">', false);
        foreach (array_keys(locales()) as $locale) {
            $response->assertSee('hreflang="'.$locale.'" href="'.url("/{$locale}/about").'"', false);
        }
        $response->assertSee('hreflang="x-default" href="'.url('/en/about').'"', false);
        $response->assertSee('application/ld+json', false);
    }

    public function test_root_redirects_to_the_browser_language(): void
    {
        $this->get('/')->assertRedirect('/en');
        $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9,en;q=0.8')->get('/')->assertRedirect('/fr');
        $this->withUnencryptedCookie('site_locale', 'pt')->get('/')->assertRedirect('/pt');
    }

    public function test_visiting_a_locale_remembers_it(): void
    {
        $this->get('/de/contact')->assertCookie('site_locale', 'de', encrypted: false);
    }

    public function test_unprefixed_urls_redirect_permanently(): void
    {
        $this->get('/about')->assertStatus(301)->assertRedirect('/en/about');
        $this->get('/services/aerial-surveillance-monitoring')->assertStatus(301)->assertRedirect('/en/services/aerial-surveillance-monitoring');
    }

    public function test_unknown_pages_return_404(): void
    {
        $this->get('/en/services/does-not-exist')->assertNotFound();
        $this->get('/xx/about')->assertNotFound();
    }

    public function test_sitemap_lists_every_page_with_alternates(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $response->assertSee('<loc>'.url('/pt/services/geospatial-mapping-data-acquisition').'</loc>', false);
        $response->assertSee('hreflang="de"', false);
    }

    public function test_robots_blocks_crawlers_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    }

    public function test_contact_details_are_published_exactly_as_supplied(): void
    {
        $this->get('/en/contact')
            ->assertSee('+257650135245')
            ->assertSee('+234-706-339-6378')
            ->assertSee('+234-705-244-9584')
            ->assertSee('+234-907-793-7546')
            ->assertSee('info@aviadrones.com')
            ->assertSee('aviadronesenergy@gmail.com');
    }

    public function test_reseeding_keeps_edits_made_in_the_admin(): void
    {
        $service = Service::first();
        $service->setTranslation('title', 'en', 'Edited in admin')->save();
        ContentBlock::where('key', 'hero.eyebrow')->update(['value' => json_encode(['en' => 'Edited eyebrow'])]);
        ContentBlock::where('key', 'cta.title')->delete();

        $this->seed(ContentSeeder::class);

        $this->assertSame('Edited in admin', $service->fresh()->t('title', 'en'));
        $this->assertSame('Edited eyebrow', ContentBlock::where('key', 'hero.eyebrow')->sole()->t('value', 'en'));
        $this->assertTrue(ContentBlock::where('key', 'cta.title')->exists(), 'Missing keys are restored');
        $this->assertSame(1, Service::where('slug', $service->slug)->count());
    }

    public function test_review_flags_are_hidden_from_the_public(): void
    {
        $this->get('/en/about')->assertDontSee(__('site.labels.proposed'));
    }
}
