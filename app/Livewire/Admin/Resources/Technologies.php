<?php

namespace App\Livewire\Admin\Resources;

use App\Models\Technology;
use Illuminate\Database\Eloquent\Model;

class Technologies extends ResourceManager
{
    protected function model(): string
    {
        return Technology::class;
    }

    protected function heading(): string
    {
        return 'Technology & systems';
    }

    protected function singular(): string
    {
        return 'System';
    }

    protected function description(): ?string
    {
        return 'Platforms, sensors, payloads and software shown on the Technology page. Items with an image appear as large platform cards.';
    }

    protected function listMeta(Model $record): ?string
    {
        return Technology::CATEGORIES[$record->category] ?? $record->category;
    }

    protected function publicUrl(Model $record): ?string
    {
        return $record->is_active ? route('technology', ['locale' => 'en']) : null;
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => 'Title', 'translatable' => true, 'required' => true],
            'category' => ['label' => 'Category', 'type' => 'select', 'required' => true, 'options' => Technology::CATEGORIES],
            'icon' => ['label' => 'Icon', 'type' => 'icon', 'required' => true, 'hint' => 'A <a href="https://lucide.dev/icons" target="_blank" rel="noopener" class="underline">Lucide</a> icon name.'],
            'image' => ['label' => 'Image', 'type' => 'image', 'hint' => 'Transparent cut-outs work best for platforms.'],
            'is_active' => ['label' => 'Visible on the website', 'type' => 'checkbox', 'default' => true],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'translatable' => true],
            'specs' => ['label' => 'Key points', 'type' => 'list', 'translatable' => true, 'rows' => 4],
        ];
    }
}
