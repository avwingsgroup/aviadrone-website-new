<?php

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Model;

class Office extends Model
{
    use FlushesContentCache, HasTranslations, Sortable;

    protected $guarded = ['id'];

    protected array $translatable = ['name', 'address'];

    protected $casts = ['phones' => 'array', 'emails' => 'array', 'is_active' => 'boolean', 'is_primary' => 'boolean', 'needs_review' => 'boolean', 'latitude' => 'float', 'longitude' => 'float'];

    public function countryName(?string $locale = null): string
    {
        return \Locale::getDisplayRegion('-'.$this->country_code, $locale ?? app()->getLocale()) ?: $this->country_code;
    }

    /** Digits only, for wa.me links. Preserves the number exactly as entered. */
    public function whatsappNumber(): ?string
    {
        return $this->whatsapp ? preg_replace('/\D+/', '', $this->whatsapp) : null;
    }
}
