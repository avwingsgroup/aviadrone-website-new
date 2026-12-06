<?php

namespace App\Livewire\Admin\Resources;

use App\Models\Service;
use Illuminate\Database\Eloquent\Model;

class Services extends ResourceManager
{
    protected function model(): string
    {
        return Service::class;
    }

    protected function heading(): string
    {
        return 'Services';
    }

    protected function singular(): string
    {
        return 'Service';
    }

    protected function description(): ?string
    {
        return 'Each active service gets its own page at /{language}/services/{slug}, appears in the navigation, the home page grid and the contact form. Use the arrows to change the order.';
    }

    protected function listMeta(Model $record): ?string
    {
        return '/services/'.$record->slug;
    }

    protected function publicUrl(Model $record): ?string
    {
        return $record->is_active ? route('services.show', ['locale' => 'en', 'service' => $record->slug]) : null;
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => 'Title', 'translatable' => true, 'required' => true],
            'slug' => ['label' => 'URL slug', 'type' => 'slug', 'required' => true, 'hint' => 'Lower-case letters, numbers and hyphens. Changing it changes the page URL.'],
            'icon' => ['label' => 'Icon', 'type' => 'icon', 'required' => true, 'hint' => 'A <a href="https://lucide.dev/icons" target="_blank" rel="noopener" class="underline">Lucide</a> icon name, e.g. <code>scan-eye</code>.'],
            'image' => ['label' => 'Image', 'type' => 'image', 'hint' => 'Upload new images in the media library.'],
            'is_active' => ['label' => 'Visible on the website', 'type' => 'checkbox', 'default' => true],
            'summary' => ['label' => 'Summary', 'type' => 'textarea', 'translatable' => true, 'required' => true, 'rows' => 2, 'max' => 400, 'hint' => 'Shown on cards and as the page introduction.'],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'translatable' => true, 'rows' => 8, 'hint' => 'Separate paragraphs with a blank line.'],
            'applications' => ['label' => 'Operational applications', 'type' => 'list', 'translatable' => true],
            'industry_relevance' => ['label' => 'Industry relevance', 'type' => 'textarea', 'translatable' => true],
            'meta_title' => ['label' => 'SEO title', 'translatable' => true, 'max' => 120, 'hint' => 'About 50–60 characters. Defaults to the title.'],
            'meta_description' => ['label' => 'SEO description', 'type' => 'textarea', 'translatable' => true, 'rows' => 2, 'max' => 300, 'hint' => 'About 150–160 characters. Defaults to the summary.'],
        ];
    }
}
