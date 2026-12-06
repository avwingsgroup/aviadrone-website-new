<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Content tables. Every user-facing text column is JSON keyed by locale,
 * e.g. {"en": "Aerial Surveillance", "fr": "Surveillance aérienne"}.
 * List columns hold {"en": ["item", "item"], ...}.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('icon', 60)->default('drone');
            $table->string('image')->nullable();
            $table->json('title');
            $table->json('summary')->nullable();
            $table->json('description')->nullable();
            $table->json('applications')->nullable();
            $table->json('industry_relevance')->nullable();
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('industries', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('icon', 60)->default('factory');
            $table->string('image')->nullable();
            $table->json('title');
            $table->json('summary')->nullable();
            $table->json('applications')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('technologies', function (Blueprint $table) {
            $table->id();
            $table->string('category', 40)->index();
            $table->string('icon', 60)->default('cpu');
            $table->string('image')->nullable();
            $table->json('title');
            $table->json('description')->nullable();
            $table->json('specs')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('experiences', function (Blueprint $table) {
            $table->id();
            $table->string('icon', 60)->default('target');
            $table->string('image')->nullable();
            $table->string('sector', 60)->nullable();
            $table->json('title');
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Short, grouped lists: compliance items, operational stages,
        // deployment capabilities, procurement, advantages, values, ...
        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->string('group', 40)->index();
            $table->string('icon', 60)->nullable();
            $table->json('title');
            $table->json('description')->nullable();
            $table->boolean('needs_review')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('offices', function (Blueprint $table) {
            $table->id();
            $table->string('country_code', 2);
            $table->json('name');
            $table->string('city');
            $table->json('address')->nullable();
            $table->json('phones')->nullable();      // plain array of strings
            $table->json('emails')->nullable();      // plain array of strings
            $table->string('whatsapp')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('needs_review')->default(false);
            $table->text('review_note')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Editable page copy, addressed by dotted keys: "home.hero.title".
        Schema::create('content_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('page', 40)->index();
            $table->string('label');
            $table->string('type', 20)->default('text'); // text | textarea
            $table->json('value');
            $table->boolean('needs_review')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('seo_metas', function (Blueprint $table) {
            $table->id();
            $table->string('page')->unique();
            $table->json('title')->nullable();
            $table->json('description')->nullable();
            $table->string('og_image')->nullable();
            $table->boolean('noindex')->default(false);
            $table->timestamps();
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('collection', 40)->default('gallery')->index();
            $table->string('path');
            $table->json('variants')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->json('alt')->nullable();
            $table->json('caption')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('organization')->nullable();
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->string('country', 2)->nullable();
            $table->string('service')->nullable();
            $table->string('subject');
            $table->text('message');
            $table->string('locale', 5)->default('en');
            $table->string('status', 20)->default('new')->index();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        foreach (['inquiries', 'settings', 'media', 'seo_metas', 'content_blocks', 'offices', 'features', 'experiences', 'technologies', 'industries', 'services'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
