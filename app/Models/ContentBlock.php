<?php

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Model;

class ContentBlock extends Model
{
    use FlushesContentCache, HasTranslations, Sortable;

    protected $guarded = ['id'];

    protected array $translatable = ['value'];

    protected $casts = ['needs_review' => 'boolean'];
}
