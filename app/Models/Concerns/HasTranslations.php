<?php

namespace App\Models\Concerns;

/**
 * Locale-keyed JSON columns: {"en": "...", "fr": "..."}.
 *
 * Declare `protected array $translatable = ['title', ...]` on the model.
 * Read with $model->t('title'); falls back to the fallback locale.
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        $this->mergeCasts(array_fill_keys($this->translatable, 'array'));
    }

    public function t(string $field, ?string $locale = null): mixed
    {
        $values = $this->getAttribute($field);

        if (! is_array($values)) {
            return $values ?? '';
        }

        $locale ??= app()->getLocale();
        $value = $values[$locale] ?? null;

        if (blank($value)) {
            $value = $values[config('app.fallback_locale', 'en')] ?? null;
        }

        return $value ?? '';
    }

    /** @return array<string, mixed> */
    public function translations(string $field): array
    {
        $values = $this->getAttribute($field);

        return is_array($values) ? $values : [];
    }

    public function setTranslation(string $field, string $locale, mixed $value): static
    {
        $values = $this->translations($field);
        $values[$locale] = $value;
        $this->setAttribute($field, $values);

        return $this;
    }

    /** @return list<string> */
    public function translatableFields(): array
    {
        return $this->translatable;
    }
}
