<?php

namespace App\Models;

use App\Enums\InquiryStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'status' => InquiryStatus::class,
        'read_at' => 'datetime',
    ];

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.mb_strtolower($term).'%';

        return $query->where(fn (Builder $q) => $q
            ->whereRaw('lower(name) like ?', [$like])
            ->orWhereRaw('lower(email) like ?', [$like])
            ->orWhereRaw('lower(organization) like ?', [$like])
            ->orWhereRaw('lower(subject) like ?', [$like]));
    }

    public function countryName(): ?string
    {
        return $this->country ? (\Locale::getDisplayRegion('-'.$this->country, 'en') ?: $this->country) : null;
    }
}
