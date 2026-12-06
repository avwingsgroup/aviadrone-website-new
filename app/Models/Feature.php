<?php

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Model;

class Feature extends Model
{
    use FlushesContentCache, HasTranslations, Sortable;

    protected $guarded = ['id'];

    protected array $translatable = ['title', 'description'];

    protected $casts = ['is_active' => 'boolean', 'needs_review' => 'boolean'];

    /** Groups rendered across the site, with admin labels. */
    public const GROUPS = [
        'capability' => 'Additional capabilities',
        'process' => 'Operational model stages',
        'compliance' => 'Regulatory & compliance framework',
        'deployment' => 'Deployment & field capability',
        'procurement' => 'Technology procurement & advisory',
        'advantage' => 'The Aviadrones advantage',
        'value' => 'Core values (proposed)',
    ];
}
