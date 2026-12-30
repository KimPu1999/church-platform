<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('communication_templates')) Schema::create('communication_templates', function (Blueprint $t) { $t->id(); $t->string('name')->unique(); $t->string('channel')->default('in_app'); $t->string('subject')->nullable(); $t->text('body'); $t->string('status')->default('active'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); });
        if (!Schema::hasTable('communication_messages')) Schema::create('communication_messages', function (Blueprint $t) { $t->id(); $t->string('reference')->unique(); $t->string('subject'); $t->text('body'); $t->string('channel')->default('in_app'); $t->string('audience_type')->default('selected_users'); $t->json('recipient_user_ids')->nullable(); $t->foreignId('template_id')->nullable()->constrained('communication_templates')->nullOnDelete(); $t->string('status')->default('draft'); $t->timestamp('scheduled_at')->nullable(); $t->timestamp('sent_at')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['status', 'channel', 'scheduled_at']); });
        if (!Schema::hasTable('communication_groups')) Schema::create('communication_groups', function (Blueprint $t) { $t->id(); $t->string('name')->unique(); $t->text('description')->nullable(); $t->json('user_ids')->nullable(); $t->string('status')->default('active'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); });
        if (!Schema::hasTable('communication_deliveries')) Schema::create('communication_deliveries', function (Blueprint $t) { $t->id(); $t->foreignId('message_id')->constrained('communication_messages')->cascadeOnDelete(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $t->string('channel'); $t->string('status')->default('queued'); $t->timestamp('delivered_at')->nullable(); $t->text('failure_reason')->nullable(); $t->unsignedInteger('attempts')->default(0); $t->timestamps(); $t->unique(['message_id', 'user_id', 'channel']); $t->index(['status', 'channel']); });
        if (!Schema::hasTable('communication_preferences')) Schema::create('communication_preferences', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete(); $t->boolean('email_enabled')->default(true); $t->boolean('sms_enabled')->default(true); $t->boolean('push_enabled')->default(true); $t->boolean('in_app_enabled')->default(true); $t->boolean('event_reminders')->default(true); $t->boolean('ministry_reminders')->default(true); $t->boolean('church_announcements')->default(true); $t->timestamps(); });
    }
    public function down(): void { Schema::dropIfExists('communication_preferences'); Schema::dropIfExists('communication_deliveries'); Schema::dropIfExists('communication_groups'); Schema::dropIfExists('communication_messages'); Schema::dropIfExists('communication_templates'); }
};
