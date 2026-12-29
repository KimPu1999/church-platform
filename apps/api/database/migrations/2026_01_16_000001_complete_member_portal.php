<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('member_update_requests')) Schema::create('member_update_requests', function (Blueprint $t) { $t->id(); $t->foreignId('member_id')->constrained('members')->cascadeOnDelete(); $t->foreignId('requested_by')->constrained('users')->cascadeOnDelete(); $t->json('requested_changes'); $t->string('status')->default('pending'); $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $t->text('review_comments')->nullable(); $t->timestamps(); });
        if (!Schema::hasTable('member_fellowship_requests')) Schema::create('member_fellowship_requests', function (Blueprint $t) { $t->id(); $t->foreignId('member_id')->constrained('members')->cascadeOnDelete(); $t->foreignId('fellowship_id')->constrained('fellowships')->cascadeOnDelete(); $t->foreignId('requested_by')->constrained('users')->cascadeOnDelete(); $t->string('status')->default('pending'); $t->text('reason')->nullable(); $t->timestamps(); $t->unique(['member_id','fellowship_id','status']); });
        if (!Schema::hasTable('member_privacy_preferences')) Schema::create('member_privacy_preferences', function (Blueprint $t) { $t->id(); $t->foreignId('member_id')->unique()->constrained('members')->cascadeOnDelete(); $t->boolean('directory_visible')->default(false); $t->boolean('show_contact')->default(false); $t->boolean('show_photo')->default(false); $t->timestamps(); });
        if (!Schema::hasTable('member_notification_preferences')) Schema::create('member_notification_preferences', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete(); $t->json('preferences')->nullable(); $t->timestamps(); });
        if (!Schema::hasTable('member_portal_preferences')) Schema::create('member_portal_preferences', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete(); $t->string('language')->default('en'); $t->string('theme')->default('system'); $t->boolean('sidebar_collapsed')->default(false); $t->timestamps(); });
        if (!Schema::hasTable('member_data_requests')) Schema::create('member_data_requests', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $t->string('request_type'); $t->string('status')->default('pending'); $t->timestamp('completed_at')->nullable(); $t->timestamps(); });
        if (!Schema::hasTable('web_push_subscriptions')) Schema::create('web_push_subscriptions', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $t->text('endpoint'); $t->string('public_key')->nullable(); $t->string('auth_token')->nullable(); $t->timestamps(); $t->unique(['user_id','endpoint']); });
    }
    public function down(): void { foreach (['web_push_subscriptions','member_data_requests','member_portal_preferences','member_notification_preferences','member_privacy_preferences','member_fellowship_requests','member_update_requests'] as $table) Schema::dropIfExists($table); }
};
