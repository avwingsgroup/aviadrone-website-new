<?php

namespace App\Livewire\Admin\Resources;

use App\Support\Images;
use BladeUI\Icons\Factory as IconFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Generic list + edit screen for a sortable, translatable content model.
 *
 * Subclasses describe their fields; this class builds the form state,
 * validation rules and persistence. Field definition keys:
 *   label, type (text|textarea|list|lines|select|number|email|url|slug|icon|image|checkbox),
 *   translatable, required, options (select), hint, rows, span (full|half), rules (extra), max.
 * "list" = translatable list of strings, edited one item per line.
 * "lines" = non-translatable list of strings, edited one item per line.
 */
abstract class ResourceManager extends Component
{
    #[Url(except: null)]
    public ?int $edit = null;

    public bool $creating = false;

    /** @var array<string, mixed> */
    public array $form = [];

    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** @return array<string, array<string, mixed>> */
    abstract protected function fields(): array;

    abstract protected function heading(): string;

    abstract protected function singular(): string;

    protected function description(): ?string
    {
        return null;
    }

    protected function listTitle(Model $record): string
    {
        return (string) $record->t('title');
    }

    protected function listMeta(Model $record): ?string
    {
        return null;
    }

    protected function listIcon(Model $record): ?string
    {
        return $record->getAttribute('icon');
    }

    protected function publicUrl(Model $record): ?string
    {
        return null;
    }

    /** Narrow the list (e.g. by group). */
    protected function scope(Builder $query): Builder
    {
        return $query;
    }

    /** Attributes forced on newly created records. @return array<string, mixed> */
    protected function createDefaults(): array
    {
        return [];
    }

    protected function afterSave(Model $record): void {}

    /**
     * Optional filter shown above the list: a public property bound to a select.
     *
     * @return array{property: string, label: string, options: array<string, string>}|null
     */
    protected function filters(): ?array
    {
        return null;
    }

    public function mount(): void
    {
        if ($this->edit) {
            $this->startEdit($this->edit);
        }
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->edit = null;
        $this->creating = true;
        $this->form = $this->blankForm();
    }

    public function startEdit(int $id): void
    {
        $record = $this->model()::find($id);
        if (! $record) {
            $this->edit = null;

            return;
        }

        $this->resetValidation();
        $this->creating = false;
        $this->edit = $record->getKey();
        $this->form = $this->toForm($record);
    }

    public function cancel(): void
    {
        $this->resetValidation();
        $this->edit = null;
        $this->creating = false;
        $this->form = [];
    }

    public function save(): void
    {
        $record = $this->edit ? $this->model()::findOrFail($this->edit) : null;

        $this->validate($this->formRules($record), [], $this->attributeNames());

        $data = $this->fromForm();

        if ($record) {
            $record->update($data);
        } else {
            $class = $this->model();
            $record = new $class;
            $record->fill($this->createDefaults() + $data);
            if ($this->sortable()) {
                $record->setAttribute('sort_order', ((int) $this->scope($class::query())->max('sort_order')) + 1);
            }
            $record->save();
        }

        $this->afterSave($record);
        $this->startEdit($record->getKey());
        $this->dispatch('notify', message: $this->singular().' saved.');
    }

    public function toggle(int $id): void
    {
        $record = $this->model()::findOrFail($id);
        $record->update(['is_active' => ! $record->getAttribute('is_active')]);
        $this->dispatch('notify', message: $record->getAttribute('is_active') ? 'Now visible on the website.' : 'Hidden from the website.');
    }

    public function move(int $id, int $direction): void
    {
        $records = $this->scope($this->model()::query())->orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $records->search(fn (Model $r) => $r->getKey() === $id);
        $target = $index + ($direction < 0 ? -1 : 1);

        if ($index === false || ! isset($records[$target])) {
            return;
        }

        $ordered = $records->all();
        [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];
        foreach (array_values($ordered) as $position => $record) {
            if ((int) $record->getAttribute('sort_order') !== $position) {
                $record->update(['sort_order' => $position]);
            }
        }
    }

    public function delete(int $id): void
    {
        Gate::authorize('admin');

        $this->model()::findOrFail($id)->delete();
        if ($this->edit === $id) {
            $this->cancel();
        }
        $this->dispatch('notify', message: $this->singular().' deleted.');
    }

    public function render(): View
    {
        $current = $this->edit ? $this->model()::find($this->edit) : null;

        return view('livewire.admin.resource', [
            'heading' => $this->heading(),
            'singular' => $this->singular(),
            'description' => $this->description(),
            'fields' => $this->fields(),
            'filters' => $this->filters(),
            'records' => $this->scope($this->model()::query())->orderBy('sort_order')->orderBy('id')->get(),
            'current' => $current,
            'sortable' => $this->sortable(),
            'hasActive' => $this->hasColumn('is_active'),
            'present' => fn (Model $r) => [
                'title' => $this->listTitle($r),
                'meta' => $this->listMeta($r),
                'icon' => $this->listIcon($r),
                'url' => $this->publicUrl($r),
                'review' => (bool) $r->getAttribute('needs_review'),
                'active' => $r->getAttribute('is_active') ?? true,
            ],
        ])->layout('components.layouts.admin')->title($this->heading());
    }

    /* ------------------------------------------------------------------ */

    protected function sortable(): bool
    {
        return $this->hasColumn('sort_order');
    }

    private function hasColumn(string $column): bool
    {
        static $columns = [];
        $table = (new ($this->model()))->getTable();
        $columns[$table] ??= Schema::getColumnListing($table);

        return in_array($column, $columns[$table], true);
    }

    /** @return array<string, mixed> */
    protected function blankForm(): array
    {
        $form = [];
        foreach ($this->fields() as $name => $f) {
            $form[$name] = match (true) {
                ! empty($f['translatable']) => array_fill_keys(array_keys(locales()), ''),
                ($f['type'] ?? null) === 'checkbox' => (bool) ($f['default'] ?? false),
                default => (string) ($f['default'] ?? ''),
            };
        }

        return $form;
    }

    /** @return array<string, mixed> */
    protected function toForm(Model $record): array
    {
        $form = [];
        foreach ($this->fields() as $name => $f) {
            $type = $f['type'] ?? 'text';
            $value = $record->getAttribute($name);

            if (! empty($f['translatable'])) {
                $values = is_array($value) ? $value : [];
                foreach (array_keys(locales()) as $locale) {
                    $v = $values[$locale] ?? '';
                    $form[$name][$locale] = is_array($v) ? implode("\n", $v) : (string) $v;
                }
            } elseif ($type === 'lines') {
                $form[$name] = implode("\n", (array) $value);
            } elseif ($type === 'checkbox') {
                $form[$name] = (bool) $value;
            } else {
                $form[$name] = $value === null ? '' : (string) $value;
            }
        }

        return $form;
    }

    /** @return array<string, mixed> */
    protected function fromForm(): array
    {
        $data = [];
        foreach ($this->fields() as $name => $f) {
            $type = $f['type'] ?? 'text';
            $value = $this->form[$name] ?? null;

            if (! empty($f['translatable'])) {
                $values = [];
                foreach (array_keys(locales()) as $locale) {
                    $v = trim((string) ($value[$locale] ?? ''));
                    if ($v === '') {
                        continue;
                    }
                    $values[$locale] = $type === 'list' ? self::lines($v) : $v;
                }
                $data[$name] = $values;
            } elseif ($type === 'lines') {
                $data[$name] = self::lines((string) $value);
            } elseif ($type === 'checkbox') {
                $data[$name] = (bool) $value;
            } elseif ($type === 'number') {
                $data[$name] = $value === '' || $value === null ? null : (float) $value;
            } else {
                $v = trim((string) $value);
                $data[$name] = $v === '' ? null : $v;
            }
        }

        return $data;
    }

    /** @return list<string> */
    protected static function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $text) ?: []), fn ($l) => $l !== ''));
    }

    /** @return array<string, mixed> */
    protected function formRules(?Model $record): array
    {
        $rules = [];
        $table = (new ($this->model()))->getTable();

        foreach ($this->fields() as $name => $f) {
            $type = $f['type'] ?? 'text';
            $required = ! empty($f['required']);
            $max = $f['max'] ?? (in_array($type, ['textarea', 'list', 'lines'], true) ? 20000 : 255);
            $key = "form.{$name}";

            if (! empty($f['translatable'])) {
                $rules["{$key}.en"] = [$required ? 'required' : 'nullable', 'string', "max:{$max}"];
                $rules["{$key}.*"] = ['nullable', 'string', "max:{$max}"];

                continue;
            }

            $rules[$key] = match ($type) {
                'checkbox' => ['boolean'],
                'number' => ['nullable', 'numeric', ...($f['rules'] ?? [])],
                'email' => [$required ? 'required' : 'nullable', 'email', 'max:190'],
                'url' => [$required ? 'required' : 'nullable', 'url:https,http', 'max:255'],
                'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique($table, $name)->ignore($record?->getKey())],
                'select' => [$required ? 'required' : 'nullable', Rule::in(array_map('strval', array_keys($f['options'])))],
                'image' => ['nullable', Rule::in(Images::names())],
                'icon' => [$required ? 'required' : 'nullable', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/', function ($attribute, $value, $fail) {
                    if (filled($value) && ! rescue(fn () => app(IconFactory::class)->svg('lucide-'.$value), false, false)) {
                        $fail('This is not a Lucide icon name (see lucide.dev/icons).');
                    }
                }],
                default => [$required ? 'required' : 'nullable', 'string', "max:{$max}"],
            };

            if (! empty($f['rules']) && $type !== 'number') {
                $rules[$key] = [...$rules[$key], ...$f['rules']];
            }
        }

        return $rules;
    }

    /** @return array<string, string> */
    protected function attributeNames(): array
    {
        $names = [];
        foreach ($this->fields() as $name => $f) {
            $label = mb_strtolower($f['label']);
            $names["form.{$name}"] = $label;
            if (! empty($f['translatable'])) {
                foreach (array_keys(locales()) as $locale) {
                    $names["form.{$name}.{$locale}"] = $label.' ('.strtoupper($locale).')';
                }
            }
        }

        return $names;
    }
}
