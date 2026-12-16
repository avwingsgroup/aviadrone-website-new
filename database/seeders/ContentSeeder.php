<?php

namespace Database\Seeders;

use App\Models\ContentBlock;
use App\Models\Experience;
use App\Models\Feature;
use App\Models\Industry;
use App\Models\Media;
use App\Models\Office;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Technology;
use App\Support\ContentCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds all website content in every configured language.
 *
 * Structure (slugs, icons, images, ordering) is defined here; translatable
 * text lives in database/seeders/content/{locale}.php.
 *
 * Safe to re-run on a live site: by default it only adds what is missing
 * (new page-content keys, SEO pages and settings; other content types only
 * when their table is empty), so edits made in the admin are kept.
 * Set SEED_OVERWRITE_CONTENT=true to reset everything to the seed files.
 */
class ContentSeeder extends Seeder
{
    /** @var array<string, array<string, mixed>> */
    private array $content = [];

    /** Content keys that are proposed copy, pending client approval. */
    private const REVIEW_BLOCKS = ['about.mission.body', 'about.vision.body'];

    private bool $overwrite = false;

    public function run(): void
    {
        $this->overwrite = filter_var(config('site.seed.overwrite_content'), FILTER_VALIDATE_BOOL);

        foreach (array_keys(config('site.locales')) as $locale) {
            $path = __DIR__."/content/{$locale}.php";
            $this->content[$locale] = file_exists($path) ? require $path : [];
        }

        // Keyed records: missing keys are always added.
        $this->blocks();
        $this->seo();
        $this->settings();

        // Collections: seeded on a fresh install (or when overwriting).
        $collections = [
            'services' => Service::class,
            'industries' => Industry::class,
            'technologies' => Technology::class,
            'experiences' => Experience::class,
            'features' => Feature::class,
            'offices' => Office::class,
            'media' => Media::class,
        ];
        foreach ($collections as $method => $model) {
            if ($this->overwrite || ! $model::query()->exists()) {
                $this->{$method}();
            } else {
                $this->command?->line("  Skipped {$method}: already has content (set SEED_OVERWRITE_CONTENT=true to reset).");
            }
        }

        ContentCache::flush();
    }

    /** Create, or (only when overwriting) update, a keyed record. */
    private function put(string $model, array $match, array $values): void
    {
        $this->overwrite ? $model::updateOrCreate($match, $values) : $model::firstOrCreate($match, $values);
    }

    /**
     * Collect one value per locale from the content files.
     *
     * @return array<string, mixed>
     */
    private function tr(string $path): array
    {
        $values = [];
        foreach ($this->content as $locale => $data) {
            $value = data_get($data, $path);
            if ($value !== null && $value !== '' && $value !== []) {
                $values[$locale] = $value;
            }
        }

        return $values;
    }

    private function blocks(): void
    {
        $order = 0;
        foreach ($this->content['en']['blocks'] as $key => $english) {
            $value = [];
            foreach ($this->content as $locale => $data) {
                if (isset($data['blocks'][$key])) {
                    $value[$locale] = $data['blocks'][$key];
                }
            }

            $segments = explode('.', $key);

            $this->put(ContentBlock::class, ['key' => $key], [
                'page' => $segments[0],
                'label' => Str::headline(implode(' ', array_slice($segments, 1))) ?: Str::headline($segments[0]),
                'type' => mb_strlen($english) > 90 || str_contains($english, "\n") ? 'textarea' : 'text',
                'value' => $value,
                'needs_review' => in_array($key, self::REVIEW_BLOCKS, true),
                'sort_order' => $order++,
            ]);
        }
    }

    private function seo(): void
    {
        foreach (array_keys($this->content['en']['seo']) as $page) {
            $this->put(SeoMeta::class, ['page' => $page], [
                'title' => $this->tr("seo.$page.0"),
                'description' => $this->tr("seo.$page.1"),
            ]);
        }
    }

    private function services(): void
    {
        $structure = [
            'aerial-surveillance-monitoring' => ['scan-eye', 'surveillance-gimbal'],
            'geospatial-mapping-data-acquisition' => ['map', 'vtol-sky'],
            'infrastructure-inspection-asset-monitoring' => ['radio-tower', 'powerline'],
            'environmental-monitoring-assessment' => ['leaf', 'wind-inspection'],
            'aviation-logistics-flight-charter' => ['plane', 'helicopter'],
            'procurement-equipment-supply' => ['package-search', 'about-drone'],
        ];

        $order = 0;
        foreach ($structure as $slug => [$icon, $image]) {
            $fields = ['title', 'summary', 'description', 'applications', 'industry_relevance', 'meta_title', 'meta_description'];
            $data = ['icon' => $icon, 'image' => $image, 'sort_order' => $order++, 'is_active' => true];
            foreach ($fields as $field) {
                $data[$field] = $this->tr("services.$slug.$field");
            }
            Service::updateOrCreate(['slug' => $slug], $data);
        }
    }

    private function industries(): void
    {
        $structure = [
            'oil-gas' => ['flame', 'industry-oil-gas'],
            'security-surveillance' => ['shield-check', 'surveillance-gimbal'],
            'maritime' => ['ship', 'maritime-tanker'],
            'geospatial-remote-sensing' => ['earth', 'vtol-sky'],
            'agriculture' => ['sprout', 'crop-spraying'],
            'construction-infrastructure' => ['hard-hat', 'construction'],
            'telecom' => ['radio-tower', 'telecom-tower'],
            'mining' => ['pickaxe', null],
        ];

        $order = 0;
        foreach ($structure as $slug => [$icon, $image]) {
            Industry::updateOrCreate(['slug' => $slug], [
                'icon' => $icon,
                'image' => $image,
                'title' => $this->tr("industries.$slug.title"),
                'summary' => $this->tr("industries.$slug.summary"),
                'applications' => $this->tr("industries.$slug.applications"),
                'sort_order' => $order++,
                'is_active' => true,
            ]);
        }
    }

    private function technologies(): void
    {
        $structure = [
            'multirotor' => ['platform', 'drone', 'platform-multirotor'],
            'fixed-wing' => ['platform', 'plane', 'platform-fixed-wing'],
            'vtol' => ['platform', 'plane-takeoff', 'platform-vtol-long-range'],
            'imaging' => ['imaging', 'aperture', null],
            'payloads' => ['payload', 'focus', null],
            'software' => ['software', 'layers', null],
            'mission-control' => ['control', 'route', null],
        ];

        $order = 0;
        foreach ($structure as $key => [$category, $icon, $image]) {
            Technology::updateOrCreate(['title->en' => $this->content['en']['technologies'][$key][0]], [
                'category' => $category,
                'icon' => $icon,
                'image' => $image,
                'title' => $this->tr("technologies.$key.0"),
                'description' => $this->tr("technologies.$key.1"),
                'specs' => $this->tr("technologies.$key.2"),
                'sort_order' => $order++,
                'is_active' => true,
            ]);
        }
    }

    private function experiences(): void
    {
        $structure = [
            'anti-bunkering' => ['shield-check', 'security', null],
            'oil-spill' => ['droplets', 'environment', null],
            'pipeline-offshore' => ['waves', 'oil-gas', 'pipeline'],
            'terrain-dem' => ['mountain', 'geospatial', null],
            'road-urban' => ['map', 'infrastructure', 'construction'],
            'telecom-tower' => ['radio-tower', 'telecom', 'telecom-tower'],
            'powerline' => ['zap', 'power', 'powerline'],
            'waterway-dredging' => ['anchor', 'maritime', null],
        ];

        $order = 0;
        foreach ($structure as $key => [$icon, $sector, $image]) {
            Experience::updateOrCreate(['title->en' => $this->content['en']['experiences'][$key][0]], [
                'icon' => $icon,
                'sector' => $sector,
                'image' => $image,
                'title' => $this->tr("experiences.$key.0"),
                'description' => $this->tr("experiences.$key.1"),
                'sort_order' => $order++,
                'is_active' => true,
            ]);
        }
    }

    private function features(): void
    {
        $icons = [
            'capability' => ['oil-gas-data' => 'chart-column', 'preventive-maintenance' => 'wrench', 'volume-measurements' => 'ruler', 'asset-management' => 'building-2', 'vessel-inspection' => 'ship', 'mapping-3d' => 'layers', 'platform-monitoring' => 'waves', 'gas-leak' => 'wind', 'window-cleaning' => 'building', 'crop-spraying' => 'sprout', 'light-show' => 'sparkles', 'environmental' => 'leaf'],
            'process' => ['assessment' => 'clipboard-list', 'mission-planning' => 'route', 'regulatory' => 'gavel', 'deployment' => 'drone', 'acquisition' => 'satellite'],
            'compliance' => ['ncaa' => 'landmark', 'euc' => 'file-check', 'security-clearance' => 'shield-check', 'faa-pilots' => 'badge-check', 'risk-assessment' => 'clipboard-check', 'safety-ethics' => 'handshake'],
            'deployment' => ['environments' => 'globe', 'portable' => 'briefcase', 'terrain' => 'waves', 'logistics' => 'plane'],
            'procurement' => ['sourcing' => 'factory', 'advisory' => 'users', 'supply' => 'package', 'integration' => 'puzzle'],
            'advantage' => ['aviation-model' => 'plane', 'compliance' => 'clipboard-check', 'flexible' => 'drone', 'sourcing' => 'network', 'integrated' => 'puzzle'],
            'value' => ['safety' => 'shield-check', 'integrity' => 'scale', 'precision' => 'crosshair', 'accountability' => 'user-check', 'innovation' => 'lightbulb'],
        ];

        foreach ($icons as $group => $items) {
            $order = 0;
            foreach ($items as $key => $icon) {
                Feature::updateOrCreate(
                    ['group' => $group, 'title->en' => $this->content['en']['features'][$group][$key][0]],
                    [
                        'icon' => $icon,
                        'title' => $this->tr("features.$group.$key.0"),
                        'description' => $this->tr("features.$group.$key.1"),
                        'needs_review' => $group === 'value',
                        'sort_order' => $order++,
                        'is_active' => true,
                    ]
                );
            }
        }
    }

    private function offices(): void
    {
        Office::updateOrCreate(['city' => 'Port Harcourt'], [
            'country_code' => 'NG',
            'name' => $this->tr('offices.port-harcourt.0'),
            'address' => $this->tr('offices.port-harcourt.1'),
            'phones' => ['+234-706-339-6378', '+234-705-244-9584', '+234-907-793-7546'],
            'emails' => ['info@aviadrones.com', 'aviadronesenergy@gmail.com'],
            'whatsapp' => '+234-706-339-6378',
            'latitude' => 4.8290,
            'longitude' => 7.0310,
            'is_primary' => true,
            'needs_review' => true,
            'review_note' => 'Confirm which number should receive WhatsApp messages (currently the first listed number). Map pin is placed approximately at Stadium Road, Rumuomasi; adjust latitude/longitude if needed.',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        Office::updateOrCreate(['city' => 'Douala'], [
            'country_code' => 'CM',
            'name' => $this->tr('offices.douala.0'),
            'address' => $this->tr('offices.douala.1'),
            // Preserved exactly as supplied. +257 is the Burundi country code;
            // Cameroon numbers use +237. Must be confirmed before publication.
            'phones' => ['+257650135245'],
            'emails' => [],
            'whatsapp' => '+257650135245',
            'latitude' => 4.0650,
            'longitude' => 9.7130,
            'is_primary' => false,
            'needs_review' => true,
            'review_note' => 'Phone supplied as +257650135245 and kept exactly as supplied. +257 is the Burundi country code; Cameroon numbers start with +237 (e.g. +237 650 135 245). Confirm the correct number before publication. Map pin is approximate (New-Deïdo, Douala).',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    private function media(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('images/site/manifest.json')), true) ?: [];

        $order = 0;
        foreach (array_keys($this->content['en']['media']) as $name) {
            $info = $manifest[$name] ?? ['widths' => [], 'width' => null, 'height' => null];
            Media::updateOrCreate(['collection' => 'gallery', 'path' => "images/site/{$name}.jpg"], [
                'variants' => array_map(fn ($w) => "images/site/{$name}-{$w}", $info['widths']),
                'width' => $info['width'],
                'height' => $info['height'],
                'alt' => $this->tr("media.$name.0"),
                'caption' => $this->tr("media.$name.1"),
                'sort_order' => $order++,
                'is_active' => true,
            ]);
        }
    }

    private function settings(): void
    {
        $defaults = [
            'company_name' => config('site.company.name'),
            'legal_name' => config('site.company.legal_name'),
            'primary_email' => 'info@aviadrones.com',
            'secondary_email' => 'aviadronesenergy@gmail.com',
            'inquiry_email' => config('site.inquiry_email'),
            'whatsapp' => '+234-706-339-6378',
            'google_analytics_id' => config('site.google_analytics_id'),
            'google_site_verification' => config('site.google_site_verification'),
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
