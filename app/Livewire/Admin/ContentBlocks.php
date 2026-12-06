<?php

namespace App\Livewire\Admin;

use App\Models\ContentBlock;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Page content')]
class ContentBlocks extends Component
{
    /** Section labels; keys are the first segment of each block key. */
    public const SECTIONS = [
        'hero' => 'Home: hero',
        'intro' => 'Home: introduction',
        'services' => 'Services section',
        'industries' => 'Industries section',
        'process' => 'Operational model',
        'technology' => 'Technology section',
        'deployment' => 'Deployment & field capability',
        'compliance' => 'Regulatory & compliance',
        'experience' => 'Operational experience',
        'procurement' => 'Procurement & advisory',
        'advantage' => 'The Aviadrones advantage',
        'about' => 'About page',
        'header' => 'Page headers',
        'contact' => 'Contact page',
        'cta' => 'Call-to-action band',
        'footer' => 'Footer',
    ];

    #[Url(except: 'hero')]
    public string $page = 'hero';

    #[Url(except: null)]
    public ?int $edit = null;

    /** @var array<string, array<string, string>|bool> */
    public array $form = ['value' => [], 'needs_review' => false];

    public function mount(): void
    {
        if ($this->edit && ($block = ContentBlock::find($this->edit))) {
            $this->page = $block->page;
            $this->startEdit($block->id);
        }
    }

    public function updatedPage(): void
    {
        $this->cancel();
    }

    public function startEdit(int $id): void
    {
        $block = ContentBlock::findOrFail($id);
        $this->resetValidation();
        $this->edit = $block->id;
        $this->form = [
            'value' => collect(array_keys(locales()))->mapWithKeys(fn ($l) => [$l => (string) ($block->translations('value')[$l] ?? '')])->all(),
            'needs_review' => $block->needs_review,
        ];
    }

    public function cancel(): void
    {
        $this->resetValidation();
        $this->edit = null;
    }

    public function save(): void
    {
        $block = ContentBlock::findOrFail($this->edit);
        $max = $block->type === 'textarea' ? 10000 : 500;

        $this->validate([
            'form.value.en' => ['required', 'string', "max:{$max}"],
            'form.value.*' => ['nullable', 'string', "max:{$max}"],
            'form.needs_review' => ['boolean'],
        ], [], collect(array_keys(locales()))->mapWithKeys(fn ($l) => ["form.value.{$l}" => 'text ('.strtoupper($l).')'])->all());

        $block->update([
            'value' => array_filter(array_map(fn ($v) => trim((string) $v), $this->form['value']), fn ($v) => $v !== ''),
            'needs_review' => (bool) $this->form['needs_review'],
        ]);

        $this->dispatch('notify', message: 'Content saved.');
        $this->edit = null;
    }

    public function render()
    {
        $counts = ContentBlock::selectRaw('page, count(*) as total, sum(case when needs_review then 1 else 0 end) as review')
            ->groupBy('page')->get()->keyBy('page');

        $sections = collect(self::SECTIONS)->filter(fn ($l, $k) => $counts->has($k))
            ->union($counts->keys()->diff(array_keys(self::SECTIONS))->mapWithKeys(fn ($k) => [$k => ucfirst($k)]));

        return view('livewire.admin.content-blocks', [
            'sections' => $sections,
            'counts' => $counts,
            'blocks' => ContentBlock::where('page', $this->page)->orderBy('sort_order')->get(),
        ]);
    }
}
