<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('website_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $table->string('key');
            $table->json('value');
            $table->string('status')->default('published');
            $table->timestamps();
            $table->unique(['church_id', 'key']);
        });

        Schema::create('website_setting_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_setting_id')->constrained('website_settings')->cascadeOnDelete();
            $table->json('value');
            $table->unsignedInteger('version')->default(1);
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('homepage_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $table->string('section_key');
            $table->string('title')->nullable();
            $table->json('content')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['church_id', 'section_key']);
            $table->index(['status', 'is_enabled', 'sort_order']);
        });

        Schema::create('website_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->json('content_blocks')->nullable();
            $table->string('cover_url')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_description')->nullable();
            $table->string('visibility')->default('public');
            $table->string('status')->default('draft');
            $table->timestamp('publish_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['church_id', 'slug']);
            $table->index(['status', 'publish_at']);
        });

        Schema::create('navigation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $table->string('menu')->default('header');
            $table->string('label');
            $table->string('label_my')->nullable();
            $table->string('link_type')->default('internal');
            $table->string('target_url');
            $table->foreignId('parent_id')->nullable()->constrained('navigation_items')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->string('status')->default('published');
            $table->timestamps();
            $table->index(['church_id', 'menu', 'status', 'sort_order']);
        });

        Schema::create('content_reviews', function (Blueprint $table) {
            $table->id();
            $table->string('reviewable_type');
            $table->unsignedBigInteger('reviewable_id');
            $table->string('status')->default('pending');
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['reviewable_type', 'reviewable_id', 'status']);
        });

        Schema::create('visit_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->date('requested_date')->nullable();
            $table->text('message')->nullable();
            $table->boolean('contact_consent')->default(false);
            $table->string('status')->default('new');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->ipAddress('ip_address')->nullable();
            $table->timestamps();
            $table->index(['church_id', 'status']);
        });

        Schema::create('website_activity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('metadata')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->timestamps();
            $table->index(['church_id', 'created_at']);
        });

        if (Schema::hasTable('contact_messages')) {
            Schema::table('contact_messages', function (Blueprint $table) {
                if (!Schema::hasColumn('contact_messages', 'status')) $table->string('status')->default('new');
                if (!Schema::hasColumn('contact_messages', 'contact_consent')) $table->boolean('contact_consent')->default(false);
                if (!Schema::hasColumn('contact_messages', 'assigned_to')) $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('contact_messages') && Schema::hasColumn('contact_messages', 'assigned_to')) {
            Schema::table('contact_messages', function (Blueprint $table) { $table->dropForeign(['assigned_to']); $table->dropColumn(['assigned_to', 'contact_consent', 'status']); });
        }
        foreach (['website_activity', 'visit_requests', 'content_reviews', 'navigation_items', 'website_pages', 'homepage_sections', 'website_setting_versions', 'website_settings'] as $table) Schema::dropIfExists($table);
    }
};
