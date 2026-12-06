<?php

namespace App\Livewire\Admin\Resources;

use App\Models\Feature;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class Features extends ResourceManager
{
    #[Url]
    public string $group = 'capability';

    public function mount(): void
    {
        if (! array_key_exists($this->group, Feature::GROUPS)) {
            $this->group = 'capability';
        }

        parent::mount();
    }

    public function updatedGroup(): void
    {
        if (! array_key_exists($this->group, Feature::GROUPS)) {
            $this->group = 'capability';
        }
        $this->cancel();
    }

    protected function model(): string
    {
        return Feature::class;
    }

    protected function heading(): string
    {
        return 'Feature lists';
    }

    protected function singular(): string
    {
        return 'Item';
    }

    protected function description(): ?string
    {
        return 'Short title + description lists used across the site: additional capabilities, the five operational stages, compliance framework, field capability, procurement, advantages and values.';
    }

    protected function filters(): ?array
    {
        return ['property' => 'group', 'label' => 'List', 'options' => Feature::GROUPS];
    }

    protected function scope(Builder $query): Builder
    {
        return $query->where('group', $this->group);
    }

    protected function createDefaults(): array
    {
        return ['group' => $this->group];
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => 'Title', 'translatable' => true, 'required' => true],
            'group' => ['label' => 'List', 'type' => 'select', 'required' => true, 'options' => Feature::GROUPS, 'default' => $this->group],
            'icon' => ['label' => 'Icon', 'type' => 'icon', 'hint' => 'Optional <a href="https://lucide.dev/icons" target="_blank" rel="noopener" class="underline">Lucide</a> icon name.'],
            'is_active' => ['label' => 'Visible on the website', 'type' => 'checkbox', 'default' => true],
            'needs_review' => ['label' => 'Needs review', 'type' => 'checkbox', 'hint' => 'Shows a “proposed” badge to signed-in admins. Untick once approved.'],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'translatable' => true, 'rows' => 2],
        ];
    }
}
