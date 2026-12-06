<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\ContentBlocks;
use App\Livewire\Admin\Inquiries;
use App\Livewire\Admin\Login;
use App\Livewire\Admin\MediaLibrary;
use App\Livewire\Admin\Resources\Features;
use App\Livewire\Admin\Resources\Offices;
use App\Livewire\Admin\Resources\Services;
use App\Livewire\Admin\SeoManager;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Users;
use App\Models\ContentBlock;
use App\Models\Inquiry;
use App\Models\Media;
use App\Models\Office;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Support\ImageProcessor;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);

        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'Secret-pass-123', 'role' => Role::Admin, 'is_active' => true]);
        $this->editor = User::create(['name' => 'Editor', 'email' => 'editor@example.com', 'password' => 'Secret-pass-123', 'role' => Role::Editor, 'is_active' => true]);
    }

    private const ROUTES = ['dashboard', 'inquiries', 'content', 'services', 'industries', 'technologies', 'experiences', 'features', 'offices', 'media', 'seo'];

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Sign in');
    }

    public function test_admins_can_open_every_screen(): void
    {
        foreach ([...self::ROUTES, 'settings', 'users'] as $route) {
            $this->actingAs($this->admin)->get(route("admin.{$route}"))->assertOk();
        }
    }

    public function test_editors_can_manage_content_but_not_settings_or_users(): void
    {
        foreach (self::ROUTES as $route) {
            $this->actingAs($this->editor)->get(route("admin.{$route}"))->assertOk();
        }

        $this->actingAs($this->editor)->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($this->editor)->get(route('admin.users'))->assertForbidden();
    }

    public function test_admin_pages_are_not_indexed(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertSee('noindex, nofollow', false);
    }

    public function test_users_can_sign_in(): void
    {
        RateLimiter::clear('admin-login:admin@example.com|127.0.0.1');

        Livewire::test(Login::class)
            ->set('email', 'admin@example.com')
            ->set('password', 'Secret-pass-123')
            ->call('login')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->admin);
        $this->assertNotNull($this->admin->fresh()->last_login_at);
    }

    public function test_wrong_passwords_and_inactive_accounts_are_rejected(): void
    {
        Livewire::test(Login::class)->set('email', 'admin@example.com')->set('password', 'wrong')->call('login')->assertHasErrors('email');

        $this->editor->update(['is_active' => false]);
        Livewire::test(Login::class)->set('email', 'editor@example.com')->set('password', 'Secret-pass-123')->call('login')->assertHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivated_users_are_signed_out(): void
    {
        $this->editor->update(['is_active' => false]);

        $this->actingAs($this->editor)->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_logging_in_is_rate_limited(): void
    {
        $component = Livewire::test(Login::class)->set('email', 'admin@example.com');
        for ($i = 0; $i < 5; $i++) {
            $component->set('password', 'wrong')->call('login');
        }

        $component->set('password', 'Secret-pass-123')->call('login')->assertHasErrors('email');
        $this->assertGuest();
    }

    public function test_inquiries_can_be_viewed_updated_and_exported(): void
    {
        $inquiry = Inquiry::create(['name' => 'Ada', 'email' => 'ada@example.com', 'subject' => 'Survey', 'message' => '=HYPERLINK("x") please call', 'locale' => 'en', 'status' => 'new']);

        $component = Livewire::actingAs($this->editor)->test(Inquiries::class, ['view' => $inquiry->id])
            ->assertSee('Survey')
            ->set('editStatus', 'in_progress')
            ->set('notes', 'Called back')
            ->call('save')
            ->assertHasNoErrors();

        $inquiry->refresh();
        $this->assertSame('in_progress', $inquiry->status->value);
        $this->assertSame('Called back', $inquiry->admin_notes);
        $this->assertNotNull($inquiry->read_at);

        $export = $component->call('export');
        $export->assertFileDownloaded('inquiries-'.now()->format('Y-m-d').'.csv');
    }

    public function test_only_admins_can_delete_inquiries(): void
    {
        $inquiry = Inquiry::create(['name' => 'Ada', 'email' => 'ada@example.com', 'subject' => 'Survey', 'message' => 'Hello there', 'locale' => 'en', 'status' => 'new']);

        Livewire::actingAs($this->editor)->test(Inquiries::class)->call('delete', $inquiry->id)->assertForbidden();
        $this->assertModelExists($inquiry);

        Livewire::actingAs($this->admin)->test(Inquiries::class)->call('delete', $inquiry->id);
        $this->assertModelMissing($inquiry);
    }

    public function test_services_can_be_edited_in_every_language_and_the_site_updates(): void
    {
        $service = Service::where('slug', 'aerial-surveillance-monitoring')->sole();

        Livewire::actingAs($this->editor)->test(Services::class)
            ->call('startEdit', $service->id)
            ->set('form.title.en', 'Aerial Surveillance')
            ->set('form.title.fr', 'Surveillance aérienne par drone')
            ->set('form.applications.en', "First use\n\n  Second use  ")
            ->call('save')
            ->assertHasNoErrors();

        $service->refresh();
        $this->assertSame('Surveillance aérienne par drone', $service->t('title', 'fr'));
        $this->assertSame(['First use', 'Second use'], $service->t('applications', 'en'));

        $this->get('/fr/services/aerial-surveillance-monitoring')->assertSee('Surveillance aérienne par drone');
    }

    public function test_service_validation(): void
    {
        $service = Service::first();

        Livewire::actingAs($this->editor)->test(Services::class)
            ->call('startEdit', $service->id)
            ->set('form.title.en', '')
            ->set('form.slug', 'Not A Slug')
            ->set('form.icon', 'definitely-not-an-icon')
            ->set('form.image', 'missing-image')
            ->call('save')
            ->assertHasErrors(['form.title.en', 'form.slug', 'form.icon', 'form.image']);
    }

    public function test_a_new_service_can_be_created_and_hidden(): void
    {
        Livewire::actingAs($this->editor)->test(Services::class)
            ->call('create')
            ->set('form.title.en', 'Thermal Surveys')
            ->set('form.slug', 'thermal-surveys')
            ->set('form.icon', 'thermometer')
            ->set('form.summary.en', 'Thermal imaging surveys.')
            ->call('save')
            ->assertHasNoErrors();

        $this->get('/en/services/thermal-surveys')->assertOk();

        $service = Service::where('slug', 'thermal-surveys')->sole();
        Livewire::actingAs($this->editor)->test(Services::class)->call('toggle', $service->id);
        $this->get('/en/services/thermal-surveys')->assertNotFound();
    }

    public function test_editors_cannot_delete_content(): void
    {
        $service = Service::first();

        Livewire::actingAs($this->editor)->test(Services::class)->call('delete', $service->id)->assertForbidden();
        $this->assertModelExists($service);
    }

    public function test_items_can_be_reordered(): void
    {
        $first = Service::orderBy('sort_order')->first();

        Livewire::actingAs($this->editor)->test(Services::class)->call('move', $first->id, 1);

        $this->assertSame(1, $first->fresh()->sort_order);
    }

    public function test_feature_lists_are_filtered_by_group(): void
    {
        Livewire::actingAs($this->editor)->test(Features::class, ['group' => 'compliance'])
            ->assertSee('Nigerian Civil Aviation Authority')
            ->assertDontSee('Crop Spraying');
    }

    public function test_office_phone_numbers_are_kept_exactly(): void
    {
        $office = Office::where('city', 'Douala')->sole();

        Livewire::actingAs($this->editor)->test(Offices::class)
            ->call('startEdit', $office->id)
            ->assertSet('form.phones', '+257650135245')
            ->set('form.review_note', 'Checked with the client')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['+257650135245'], $office->fresh()->phones);

        Livewire::actingAs($this->editor)->test(Offices::class)
            ->call('startEdit', $office->id)
            ->set('form.phones', "+237 600 000 000\nnot a number")
            ->call('save')
            ->assertHasErrors('form.phones');
    }

    public function test_only_one_office_is_primary(): void
    {
        $douala = Office::where('city', 'Douala')->sole();

        Livewire::actingAs($this->editor)->test(Offices::class)
            ->call('startEdit', $douala->id)->set('form.is_primary', true)->call('save');

        $this->assertSame(1, Office::where('is_primary', true)->count());
        $this->assertTrue($douala->fresh()->is_primary);
    }

    public function test_page_content_can_be_edited_and_approved(): void
    {
        $block = ContentBlock::where('key', 'about.mission.body')->sole();
        $this->assertTrue($block->needs_review);

        Livewire::actingAs($this->editor)->test(ContentBlocks::class)
            ->call('startEdit', $block->id)
            ->set('form.value.en', 'Our approved mission.')
            ->set('form.needs_review', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse($block->fresh()->needs_review);
        $this->get('/en/about')->assertSee('Our approved mission.');
    }

    public function test_seo_titles_can_be_edited(): void
    {
        Livewire::actingAs($this->editor)->test(SeoManager::class)
            ->call('startEdit', 'about')
            ->set('form.title.de', 'Über Aviadrones')
            ->set('form.noindex', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->get('/de/about')->assertSee('<title>Über Aviadrones</title>', false)->assertSee('noindex, nofollow', false);
        $this->get('/sitemap.xml')->assertDontSee('<loc>'.url('/en/about').'</loc>', false);
    }

    public function test_settings_are_validated_and_saved(): void
    {
        Livewire::actingAs($this->admin)->test(Settings::class)
            ->set('values.google_analytics_id', 'UA-123')
            ->set('values.inquiry_email', 'ops@example.com, nope')
            ->call('save')
            ->assertHasErrors(['values.google_analytics_id', 'values.inquiry_email']);

        Livewire::actingAs($this->admin)->test(Settings::class)
            ->set('values.google_analytics_id', 'G-ABC123XYZ')
            ->set('values.inquiry_email', 'ops@example.com, sales@example.com')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('G-ABC123XYZ', Setting::where('key', 'google_analytics_id')->value('value'));
    }

    public function test_users_can_be_managed_without_locking_out_the_last_admin(): void
    {
        Livewire::actingAs($this->admin)->test(Users::class)
            ->call('create')
            ->set('name', 'New Editor')->set('email', 'new@example.com')->set('role', 'editor')->set('password', 'Another-pass-456')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'role' => 'editor']);

        Livewire::actingAs($this->admin)->test(Users::class)
            ->call('edit', $this->admin->id)->set('role', 'editor')->call('save')
            ->assertHasErrors('role');
        $this->assertTrue($this->admin->fresh()->isAdmin());

        Livewire::actingAs($this->editor)->test(Users::class)->assertForbidden();
    }

    public function test_images_can_be_uploaded_with_responsive_variants(): void
    {
        $component = Livewire::actingAs($this->editor)->test(MediaLibrary::class)
            ->set('upload', UploadedFile::fake()->image('field.jpg', 1200, 800))
            ->set('uploadAlt', 'Survey team at work')
            ->call('save')
            ->assertHasNoErrors();

        $media = Media::where('collection', 'gallery')->latest('id')->first();
        $name = pathinfo($media->path, PATHINFO_FILENAME);

        try {
            $this->assertFileExists(storage_path("app/public/media/{$name}-480.avif"));
            $this->assertFileExists(storage_path("app/public/media/{$name}-960.webp"));
            $this->assertFileExists(storage_path("app/public/media/{$name}.jpg"));
            $this->get('/en/experience')->assertSee("storage/media/{$name}-480.avif", false);

            $component->call('delete', $media->id)->assertForbidden();
        } finally {
            app(ImageProcessor::class)->delete($name);
        }

        $this->assertFileDoesNotExist(storage_path("app/public/media/{$name}.jpg"));
    }
}
