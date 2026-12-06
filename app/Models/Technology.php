<?php

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Model;

class Technology extends Model
{
    use FlushesContentCache, HasTranslations, Sortable;

    protected $guarded = ['id'];

    protected array $translatable = ['title', 'description', 'specs'];

    protected $casts = ['is_active' => 'boolean'];

    public const CATEGORIES = [
        'platform' => 'Aerial platforms',
        'imaging' => 'Imaging & sensors',
        'payload' => 'Payloads',
        'software' => 'Processing software',
        'control' => 'Mission planning & control',
    ];
}
