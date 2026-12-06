<?php

namespace App\Support;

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
use Illuminate\Support\Collection;

/**
 * Read-side access to public website content. Everything is cached
 * (see ContentCache) and invalidated automatically on any content write.
 */
class Content
{
    /** @return Collection<int, Service> */
    public function services(): Collection
    {
        return ContentCache::remember('services', fn () => Service::active()->ordered()->get());
    }

    public function service(string $slug): ?Service
    {
        return $this->services()->firstWhere('slug', $slug);
    }

    /** @return Collection<int, Industry> */
    public function industries(): Collection
    {
        return ContentCache::remember('industries', fn () => Industry::active()->ordered()->get());
    }

    /** @return Collection<int, Technology> */
    public function technologies(): Collection
    {
        return ContentCache::remember('technologies', fn () => Technology::active()->ordered()->get());
    }

    /** @return Collection<int, Experience> */
    public function experiences(): Collection
    {
        return ContentCache::remember('experiences', fn () => Experience::active()->ordered()->get());
    }

    /** @return Collection<int, Feature> */
    public function features(string $group): Collection
    {
        return ContentCache::remember('features', fn () => Feature::active()->ordered()->get()->groupBy('group'))
            ->get($group, collect());
    }

    /** @return Collection<int, Office> */
    public function offices(): Collection
    {
        return ContentCache::remember('offices', fn () => Office::active()->orderByDesc('is_primary')->ordered()->get());
    }

    /** @return Collection<int, Media> */
    public function gallery(string $collection = 'gallery'): Collection
    {
        return ContentCache::remember("media.$collection", fn () => Media::active()->where('collection', $collection)->ordered()->get());
    }

    public function block(string $key): ?ContentBlock
    {
        return $this->blocks()->get($key);
    }

    /** @return Collection<string, ContentBlock> */
    public function blocks(): Collection
    {
        return ContentCache::remember('blocks', fn () => ContentBlock::all()->keyBy('key'));
    }

    public function seo(string $page): ?SeoMeta
    {
        return ContentCache::remember('seo', fn () => SeoMeta::all()->keyBy('page'))->get($page);
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        $value = ContentCache::remember('settings', fn () => Setting::pluck('value', 'key'))->get($key);

        return blank($value) ? $default : $value;
    }
}
