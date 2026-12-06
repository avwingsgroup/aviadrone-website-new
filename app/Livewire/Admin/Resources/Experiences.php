<?php

namespace App\Livewire\Admin\Resources;

use App\Models\Experience;
use Illuminate\Database\Eloquent\Model;

class Experiences extends ResourceManager
{
    protected function model(): string
    {
        return Experience::class;
    }

    protected function heading(): string
    {
        return 'Operational experience';
    }

    protected function singular(): string
    {
        return 'Experience area';
    }

    protected function description(): ?string
    {
        return 'Deployment experience areas. Only list work that can be substantiated: do not add client names, locations or figures that have not been approved for publication.';
    }

    protected function listMeta(Model $record): ?string
    {
        return $record->sector;
    }

    protected function publicUrl(Model $record): ?string
    {
        return $record->is_active ? route('experience', ['locale' => 'en']) : null;
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => 'Title', 'translatable' => true, 'required' => true],
            'sector' => ['label' => 'Sector tag', 'max' => 60, 'hint' => 'Short internal tag, e.g. security, energy, telecom.'],
            'icon' => ['label' => 'Icon', 'type' => 'icon', 'required' => true, 'hint' => 'A <a href="https://lucide.dev/icons" target="_blank" rel="noopener" class="underline">Lucide</a> icon name.'],
            'image' => ['label' => 'Image', 'type' => 'image'],
            'is_active' => ['label' => 'Visible on the website', 'type' => 'checkbox', 'default' => true],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'translatable' => true],
        ];
    }
}
