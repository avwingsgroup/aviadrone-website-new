<?php

namespace App\Livewire\Admin;

use App\Enums\InquiryStatus;
use App\Models\ContentBlock;
use App\Models\Feature;
use App\Models\Industry;
use App\Models\Inquiry;
use App\Models\Office;
use App\Models\Service;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render()
    {
        $stats = [
            ['New inquiries', Inquiry::where('status', InquiryStatus::New)->count(), 'inbox', route('admin.inquiries', ['status' => 'new'])],
            ['Inquiries (30 days)', Inquiry::where('created_at', '>=', now()->subDays(30))->count(), 'trending-up', route('admin.inquiries')],
            ['Active services', Service::where('is_active', true)->count(), 'briefcase', route('admin.services')],
            ['Industries', Industry::where('is_active', true)->count(), 'factory', route('admin.industries')],
        ];

        $review = collect()
            ->concat(Office::where('needs_review', true)->get()->map(fn (Office $o) => [
                'type' => 'Office', 'title' => $o->t('name').' ('.$o->city.')', 'note' => $o->review_note, 'url' => route('admin.offices', ['edit' => $o->id]),
            ]))
            ->concat(ContentBlock::where('needs_review', true)->get()->map(fn (ContentBlock $b) => [
                'type' => 'Page content', 'title' => $b->label ?: $b->key, 'note' => 'Proposed wording: not taken from the company profile. Approve or rewrite before publication.', 'url' => route('admin.content', ['page' => $b->page, 'edit' => $b->id]),
            ]))
            ->concat(Feature::where('needs_review', true)->get()->map(fn (Feature $f) => [
                'type' => Feature::GROUPS[$f->group] ?? $f->group, 'title' => $f->t('title'), 'note' => 'Proposed: not stated in the company profile.', 'url' => route('admin.features', ['group' => $f->group, 'edit' => $f->id]),
            ]));

        $checklist = [
            ['Production environment', app()->isProduction(), 'APP_ENV=production and APP_DEBUG=false in .env.'],
            ['Debug mode off', ! config('app.debug'), 'Set APP_DEBUG=false.'],
            ['HTTPS site URL', str_starts_with((string) config('app.url'), 'https://'), 'Set APP_URL to the https:// domain.'],
            ['Mail delivery configured', ! in_array(config('mail.default'), ['log', 'array'], true), 'Configure MAIL_* in .env so inquiry emails are delivered.'],
            ['Google Analytics', filled(setting('google_analytics_id')), 'Add the GA4 measurement ID in Site settings.'],
            ['Search Console verification', filled(setting('google_site_verification')), 'Add the verification token in Site settings.'],
        ];

        return view('livewire.admin.dashboard', [
            'stats' => $stats,
            'recent' => Inquiry::latest()->limit(6)->get(),
            'review' => $review,
            'checklist' => $checklist,
        ]);
    }
}
