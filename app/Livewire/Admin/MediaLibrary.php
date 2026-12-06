<?php

namespace App\Livewire\Admin;

use App\Models\Experience;
use App\Models\Industry;
use App\Models\Media;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Models\Technology;
use App\Support\ImageProcessor;
use App\Support\Images;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

#[Layout('components.layouts.admin')]
#[Title('Media library')]
class MediaLibrary extends Component
{
    use WithFileUploads;

    public const COLLECTIONS = [
        'gallery' => 'Experience gallery',
        'library' => 'Library (for pages)',
    ];

    #[Url(except: 'gallery')]
    public string $collection = 'gallery';

    /** @var TemporaryUploadedFile|null */
    public $upload = null;

    public string $uploadAlt = '';

    public string $uploadCaption = '';

    public bool $uploadTransparent = false;

    public ?int $edit = null;

    /** @var array<string, array<string, string>> */
    public array $form = ['alt' => [], 'caption' => []];

    public function updatedCollection(): void
    {
        if (! array_key_exists($this->collection, self::COLLECTIONS)) {
            $this->collection = 'gallery';
        }
        $this->edit = null;
    }

    public function save(ImageProcessor $processor): void
    {
        $this->validate([
            'upload' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288', 'dimensions:min_width=400,min_height=300,max_width=8000,max_height=8000'],
            'uploadAlt' => ['required', 'string', 'max:200'],
            'uploadCaption' => ['nullable', 'string', 'max:200'],
            'uploadTransparent' => ['boolean'],
        ], [
            'upload.dimensions' => 'Images must be at least 400×300 and at most 8000×8000 pixels.',
        ], ['upload' => 'image', 'uploadAlt' => 'alt text', 'uploadCaption' => 'caption']);

        try {
            $result = $processor->process($this->upload, $this->uploadAlt, $this->uploadTransparent);
        } catch (Throwable $e) {
            Log::error('Image upload failed', ['error' => $e->getMessage()]);
            $this->addError('upload', 'The image could not be processed. Try a JPG or PNG file.');

            return;
        }

        Media::create([
            'collection' => $this->collection,
            'path' => Images::fallbackPath($result['name']),
            'variants' => array_map(fn ($w) => Images::path($result['name'], "-{$w}"), $result['widths']),
            'width' => $result['width'],
            'height' => $result['height'],
            'alt' => ['en' => trim($this->uploadAlt)],
            'caption' => filled($this->uploadCaption) ? ['en' => trim($this->uploadCaption)] : null,
            'sort_order' => (int) Media::where('collection', $this->collection)->max('sort_order') + 1,
            'is_active' => true,
        ]);

        $this->reset('upload', 'uploadAlt', 'uploadCaption', 'uploadTransparent');
        $this->dispatch('notify', message: 'Image uploaded. Add translations for the alt text and caption.');
    }

    public function startEdit(int $id): void
    {
        $media = Media::findOrFail($id);
        $blank = array_fill_keys(array_keys(locales()), '');
        $this->resetValidation();
        $this->edit = $media->id;
        $this->form = [
            'alt' => array_merge($blank, array_map('strval', $media->translations('alt'))),
            'caption' => array_merge($blank, array_map('strval', $media->translations('caption'))),
        ];
    }

    public function cancel(): void
    {
        $this->edit = null;
    }

    public function update(): void
    {
        $names = [];
        foreach (array_keys(locales()) as $l) {
            $names["form.alt.{$l}"] = 'alt text ('.strtoupper($l).')';
            $names["form.caption.{$l}"] = 'caption ('.strtoupper($l).')';
        }

        $this->validate([
            'form.alt.en' => ['required', 'string', 'max:200'],
            'form.alt.*' => ['nullable', 'string', 'max:200'],
            'form.caption.*' => ['nullable', 'string', 'max:200'],
        ], [], $names);

        $clean = fn (array $values) => array_filter(array_map(fn ($v) => trim((string) $v), $values), fn ($v) => $v !== '');

        Media::findOrFail($this->edit)->update([
            'alt' => $clean($this->form['alt']),
            'caption' => $clean($this->form['caption']) ?: null,
        ]);

        $this->edit = null;
        $this->dispatch('notify', message: 'Image details saved.');
    }

    public function toggle(int $id): void
    {
        $media = Media::findOrFail($id);
        $media->update(['is_active' => ! $media->is_active]);
    }

    public function move(int $id, int $direction): void
    {
        $items = Media::where('collection', $this->collection)->orderBy('sort_order')->orderBy('id')->get()->values()->all();
        $index = collect($items)->search(fn (Media $m) => $m->id === $id);
        $target = $index + ($direction < 0 ? -1 : 1);
        if ($index === false || ! isset($items[$target])) {
            return;
        }
        [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
        foreach ($items as $position => $item) {
            if ($item->sort_order !== $position) {
                $item->update(['sort_order' => $position]);
            }
        }
    }

    public function delete(int $id, ImageProcessor $processor): void
    {
        Gate::authorize('admin');

        $media = Media::findOrFail($id);
        $name = pathinfo($media->path, PATHINFO_FILENAME);

        if ($usedBy = $this->usage($name)) {
            $this->dispatch('notify', type: 'error', message: 'This image is still used by: '.implode(', ', $usedBy).'. Choose another image there first.');

            return;
        }

        $media->delete();
        // Only uploaded files are removed; images shipped with the site stay on disk.
        if (! Media::where('path', $media->path)->exists()) {
            $processor->delete($name);
        }

        $this->dispatch('notify', message: 'Image removed.');
    }

    /** @return list<string> */
    private function usage(string $name): array
    {
        $used = [];
        foreach ([Service::class => 'Service', Industry::class => 'Industry', Technology::class => 'Technology', Experience::class => 'Experience'] as $model => $label) {
            foreach ($model::where('image', $name)->get() as $record) {
                $used[] = $label.' “'.$record->t('title').'”';
            }
        }
        foreach (SeoMeta::where('og_image', 'like', "%/{$name}.%")->pluck('page') as $page) {
            $used[] = "SEO image for {$page}";
        }

        return $used;
    }

    public function render()
    {
        return view('livewire.admin.media-library', [
            'items' => Media::where('collection', $this->collection)->orderBy('sort_order')->orderBy('id')->get(),
            'counts' => Media::selectRaw('collection, count(*) as total')->groupBy('collection')->pluck('total', 'collection'),
        ]);
    }
}
