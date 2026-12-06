<?php

namespace App\Livewire\Admin\Resources;

use App\Models\Office;
use App\Support\Countries;
use Illuminate\Database\Eloquent\Model;

class Offices extends ResourceManager
{
    protected function model(): string
    {
        return Office::class;
    }

    protected function heading(): string
    {
        return 'Offices & contact details';
    }

    protected function singular(): string
    {
        return 'Office';
    }

    protected function description(): ?string
    {
        return 'Office cards, map pins, footer contacts and structured data (schema.org) all come from here. Phone numbers are shown exactly as entered.';
    }

    protected function listTitle(Model $record): string
    {
        return $record->t('name').' · '.$record->city;
    }

    protected function listMeta(Model $record): ?string
    {
        return implode(' · ', array_filter([$record->countryName(), ...($record->phones ?? [])]));
    }

    protected function listIcon(Model $record): ?string
    {
        return $record->is_primary ? 'star' : 'building-2';
    }

    protected function publicUrl(Model $record): ?string
    {
        return $record->is_active ? route('contact', ['locale' => 'en']) : null;
    }

    protected function afterSave(Model $record): void
    {
        if ($record->is_primary) {
            Office::whereKeyNot($record->getKey())->where('is_primary', true)->update(['is_primary' => false]);
        }
    }

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Office name', 'translatable' => true, 'required' => true, 'hint' => 'e.g. “Nigeria Office”.'],
            'country_code' => ['label' => 'Country', 'type' => 'select', 'required' => true, 'options' => Countries::options('en')],
            'city' => ['label' => 'City', 'required' => true],
            'address' => ['label' => 'Street address', 'type' => 'textarea', 'translatable' => true, 'rows' => 2],
            'phones' => ['label' => 'Phone numbers', 'type' => 'lines', 'rows' => 3, 'span' => 'half', 'hint' => 'One per line, in international format.', 'rules' => [function ($attribute, $value, $fail) {
                foreach (self::lines((string) $value) as $line) {
                    if (! preg_match('/^\+?[0-9 ()\-.]{6,25}$/', $line)) {
                        $fail("“{$line}” is not a valid phone number.");
                    }
                }
            }]],
            'emails' => ['label' => 'Email addresses', 'type' => 'lines', 'rows' => 3, 'span' => 'half', 'hint' => 'One per line.', 'rules' => [function ($attribute, $value, $fail) {
                foreach (self::lines((string) $value) as $line) {
                    if (! filter_var($line, FILTER_VALIDATE_EMAIL)) {
                        $fail("“{$line}” is not a valid email address.");
                    }
                }
            }]],
            'whatsapp' => ['label' => 'WhatsApp number', 'rules' => ['regex:/^\+?[0-9 ()\-.]{6,25}$/'], 'hint' => 'Leave empty to hide the WhatsApp button for this office.'],
            'latitude' => ['label' => 'Map latitude', 'type' => 'number', 'rules' => ['between:-90,90']],
            'longitude' => ['label' => 'Map longitude', 'type' => 'number', 'rules' => ['between:-180,180']],
            'is_primary' => ['label' => 'Primary office', 'type' => 'checkbox', 'hint' => 'Used as the main address in structured data.'],
            'is_active' => ['label' => 'Visible on the website', 'type' => 'checkbox', 'default' => true],
            'needs_review' => ['label' => 'Needs confirmation', 'type' => 'checkbox', 'hint' => 'Shows a “needs confirmation” badge to signed-in admins.'],
            'review_note' => ['label' => 'Review note (internal)', 'type' => 'textarea', 'rows' => 2, 'max' => 2000],
        ];
    }
}
