<?php

namespace Tests\Feature;

use App\Livewire\ContactForm;
use App\Mail\InquiryConfirmation;
use App\Mail\InquiryReceived;
use App\Models\Inquiry;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
        RateLimiter::clear('inquiry:'.sha1('127.0.0.1'));
        Mail::fake();
    }

    private function filledForm(): Testable
    {
        $component = Livewire::test(ContactForm::class)
            ->set('name', 'Ada Okafor')
            ->set('organization', 'Delta Pipelines')
            ->set('email', 'ada@example.com')
            ->set('phone', '+234 800 000 0000')
            ->set('country', 'NG')
            ->set('service', 'aerial-surveillance-monitoring')
            ->set('subject', 'Pipeline surveillance')
            ->set('message', 'We need right-of-way surveillance for a 40 km corridor.');

        $this->travel(5)->seconds();

        return $component;
    }

    public function test_a_valid_inquiry_is_stored_and_both_emails_are_sent(): void
    {
        $this->filledForm()->call('submit')->assertHasNoErrors()->assertSet('sent', true);

        $inquiry = Inquiry::sole();
        $this->assertSame('Ada Okafor', $inquiry->name);
        $this->assertSame('Aerial Surveillance & Monitoring', $inquiry->service);
        $this->assertSame('new', $inquiry->status->value);

        Mail::assertSent(InquiryReceived::class, 1);
        Mail::assertSent(InquiryConfirmation::class, fn ($mail) => $mail->hasTo('ada@example.com'));
    }

    public function test_required_fields_are_validated(): void
    {
        $component = Livewire::test(ContactForm::class);
        $this->travel(5)->seconds();

        $component->call('submit')
            ->assertHasErrors(['name', 'email', 'subject', 'message'])
            ->assertHasNoErrors(['organization', 'phone', 'country', 'service']);

        $this->assertSame(0, Inquiry::count());
    }

    public function test_invalid_values_are_rejected(): void
    {
        $this->filledForm()
            ->set('email', 'not-an-email')
            ->set('country', 'ZZ')
            ->set('service', 'made-up')
            ->set('phone', 'call me')
            ->call('submit')
            ->assertHasErrors(['email', 'country', 'service', 'phone']);
    }

    public function test_the_honeypot_silently_discards_bots(): void
    {
        $this->filledForm()->set('website', 'http://spam.example')->call('submit')->assertSet('sent', true);

        $this->assertSame(0, Inquiry::count());
        Mail::assertNothingSent();
    }

    public function test_instant_submissions_are_rejected(): void
    {
        Livewire::test(ContactForm::class)
            ->set('name', 'Bot')->set('email', 'bot@example.com')->set('subject', 'Hello')->set('message', 'Buy now buy now')
            ->call('submit')
            ->assertHasErrors('form');

        $this->assertSame(0, Inquiry::count());
    }

    public function test_submissions_are_rate_limited(): void
    {
        for ($i = 0; $i < config('site.inquiry.max_attempts'); $i++) {
            $this->filledForm()->call('submit')->assertHasNoErrors();
        }

        $this->filledForm()->call('submit')->assertHasErrors('form');
        $this->assertSame(config('site.inquiry.max_attempts'), Inquiry::count());
    }

    public function test_html_is_stripped_from_stored_values(): void
    {
        $this->filledForm()->set('message', '<script>alert(1)</script>Please call us back today.')->call('submit');

        $this->assertSame('alert(1)Please call us back today.', Inquiry::sole()->message);
    }

    public function test_a_service_can_be_preselected_from_the_url(): void
    {
        $this->get('/en/contact?service=environmental-monitoring-assessment')->assertOk();

        Livewire::test(ContactForm::class, ['preselect' => 'environmental-monitoring-assessment'])
            ->assertSet('service', 'environmental-monitoring-assessment');
    }
}
