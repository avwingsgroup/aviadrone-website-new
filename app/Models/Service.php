<?php

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use FlushesContentCache, HasTranslations, Sortable;

    protected $guarded = ['id'];

    protected array $translatable = ['title', 'summary', 'description', 'applications', 'industry_relevance', 'meta_title', 'meta_description'];

    protected $casts = ['is_active' => 'boolean'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
