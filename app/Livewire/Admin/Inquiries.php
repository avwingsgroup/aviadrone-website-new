<?php

namespace App\Livewire\Admin;

use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.admin')]
#[Title('Inquiries')]
class Inquiries extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    /** '' = everything except spam; otherwise an InquiryStatus value. */
    #[Url(except: '')]
    public string $status = '';

    #[Url(except: null)]
    public ?int $view = null;

    public string $editStatus = '';

    public string $notes = '';

    public function mount(): void
    {
        if ($this->view) {
            $this->open($this->view);
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function open(int $id): void
    {
        $inquiry = Inquiry::find($id);
        if (! $inquiry) {
            $this->view = null;

            return;
        }

        if (! $inquiry->read_at) {
            $inquiry->forceFill(['read_at' => now()])->save();
        }

        $this->view = $inquiry->id;
        $this->editStatus = $inquiry->status->value;
        $this->notes = (string) $inquiry->admin_notes;
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->view = null;
    }

    public function save(): void
    {
        $this->validate([
            'editStatus' => ['required', Rule::enum(InquiryStatus::class)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        Inquiry::findOrFail($this->view)->update([
            'status' => $this->editStatus,
            'admin_notes' => $this->notes ?: null,
        ]);

        $this->dispatch('notify', message: 'Inquiry updated.');
    }

    public function setStatus(int $id, string $status): void
    {
        $status = InquiryStatus::from($status);
        Inquiry::findOrFail($id)->update(['status' => $status]);
        if ($this->view === $id) {
            $this->editStatus = $status->value;
        }
        $this->dispatch('notify', message: 'Marked as '.mb_strtolower($status->label()).'.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('delete-inquiries');

        Inquiry::findOrFail($id)->delete();
        if ($this->view === $id) {
            $this->view = null;
        }
        $this->dispatch('notify', message: 'Inquiry deleted.');
    }

    public function export(): StreamedResponse
    {
        $rows = $this->query()->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, ['ID', 'Received', 'Status', 'Name', 'Organization', 'Email', 'Phone', 'Country', 'Service', 'Subject', 'Message', 'Language', 'Notes']);
            foreach ($rows as $i) {
                fputcsv($out, array_map($this->csvSafe(...), [
                    $i->id, $i->created_at->toDateTimeString(), $i->status->label(), $i->name, $i->organization, $i->email,
                    $i->phone, $i->countryName(), $i->service, $i->subject, $i->message, $i->locale, $i->admin_notes,
                ]));
            }
            fclose($out);
        }, 'inquiries-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralise spreadsheet formula injection. */
    private function csvSafe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function query(): Builder
    {
        return Inquiry::query()
            ->search($this->search)
            ->when($this->status === '', fn (Builder $q) => $q->where('status', '!=', InquiryStatus::Spam))
            ->when($this->status !== '' && InquiryStatus::tryFrom($this->status), fn (Builder $q) => $q->where('status', $this->status))
            ->latest();
    }

    public function render()
    {
        $counts = Inquiry::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('livewire.admin.inquiries', [
            'inquiries' => $this->query()->paginate(20),
            'current' => $this->view ? Inquiry::find($this->view) : null,
            'statuses' => InquiryStatus::cases(),
            'counts' => $counts,
        ]);
    }
}
