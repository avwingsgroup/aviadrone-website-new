<?php

namespace App\Livewire\Admin\Resources;

use App\Models\Industry;
use Illuminate\Database\Eloquent\Model;

class Industries extends ResourceManager
{
    protected function model(): string
    {
        return Industry::class;
    }

    protected function heading(): string
    {
        return 'Industries';
    }

    protected function singular(): string
    {
        return 'Industry';
    }

    protected function description(): ?string
    {
        return 'Sectors shown on the Industries page and in the home page explorer.';
    }

    protected function publicUrl(Model $record): ?string
    {
        return $record->is_active ? route('industries', ['locale' => 'en']).'#'.$record->slug : null;
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => 'Title', 'translatable' => true, 'required' => true],
            'slug' => ['label' => 'Anchor slug', 'type' => 'slug', 'required' => true, 'hint' => 'Used for the #anchor link on the Industries page.'],
            'icon' => ['label' => 'Icon', 'type' => 'icon', 'required' => true, 'hint' => 'A <a href="https://lucide.dev/icons" target="_blank" rel="noopener" class="underline">Lucide</a> icon name.'],
            'image' => ['label' => 'Image', 'type' => 'image'],
            'is_active' => ['label' => 'Visible on the website', 'type' => 'checkbox', 'default' => true],
            'summary' => ['label' => 'Summary', 'type' => 'textarea', 'translatable' => true, 'rows' => 2, 'max' => 400],
            'applications' => ['label' => 'Applications', 'type' => 'list', 'translatable' => true],
        ];
    }
}
