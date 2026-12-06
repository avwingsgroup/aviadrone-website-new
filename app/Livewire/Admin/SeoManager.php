<?php

namespace App\Livewire\Admin;

use App\Models\SeoMeta;
use App\Support\Images;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('SEO')]
class SeoManager extends Component
{
    /** page key => [label, route name] */
    public const PAGES = [
        'home' => ['Home', 'home'],
        'about' => ['About', 'about'],
        'services' => ['Services overview', 'services.index'],
        'industries' => ['Industries', 'industries'],
        'technology' => ['Technology & systems', 'technology'],
        'operations' => ['Operations', 'operations'],
        'compliance' => ['Regulatory & compliance', 'compliance'],
        'experience' => ['Operational experience', 'experience'],
        'contact' => ['Contact', 'contact'],
        'privacy' => ['Privacy notice', 'privacy'],
    ];

    #[Url(except: null)]
    public ?string $edit = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public function mount(): void
    {
        if ($this->edit) {
            $this->startEdit($this->edit);
        }
    }

    public function startEdit(string $page): void
    {
        if (! array_key_exists($page, self::PAGES)) {
            $this->edit = null;

            return;
        }

        $meta = SeoMeta::firstOrNew(['page' => $page]);
        $blank = array_fill_keys(array_keys(locales()), '');
        $this->resetValidation();
        $this->edit = $page;
        $this->form = [
            'title' => array_merge($blank, array_map('strval', $meta->translations('title'))),
            'description' => array_merge($blank, array_map('strval', $meta->translations('description'))),
            'og_image' => $meta->og_image ? pathinfo($meta->og_image, PATHINFO_FILENAME) : '',
            'noindex' => (bool) $meta->noindex,
        ];
    }

    public function cancel(): void
    {
        $this->resetValidation();
        $this->edit = null;
    }

    public function save(): void
    {
        abort_unless(array_key_exists((string) $this->edit, self::PAGES), 404);

        $names = [];
        foreach (array_keys(locales()) as $l) {
            $names["form.title.{$l}"] = 'title ('.strtoupper($l).')';
            $names["form.description.{$l}"] = 'description ('.strtoupper($l).')';
        }

        $this->validate([
            'form.title.en' => ['required', 'string', 'max:120'],
            'form.title.*' => ['nullable', 'string', 'max:120'],
            'form.description.en' => ['required', 'string', 'max:320'],
            'form.description.*' => ['nullable', 'string', 'max:320'],
            'form.og_image' => ['nullable', Rule::in(Images::names())],
            'form.noindex' => ['boolean'],
        ], [], $names);

        $clean = fn (array $values) => array_filter(array_map(fn ($v) => trim((string) $v), $values), fn ($v) => $v !== '');
        $image = $this->form['og_image'] ?: null;

        SeoMeta::updateOrCreate(['page' => $this->edit], [
            'title' => $clean($this->form['title']),
            'description' => $clean($this->form['description']),
            'og_image' => $image ? Images::fallbackPath($image) : null,
            'noindex' => (bool) $this->form['noindex'],
        ]);

        $this->dispatch('notify', message: 'SEO settings saved.');
        $this->edit = null;
    }

    public function render()
    {
        return view('livewire.admin.seo-manager', [
            'metas' => SeoMeta::all()->keyBy('page'),
        ]);
    }
}
