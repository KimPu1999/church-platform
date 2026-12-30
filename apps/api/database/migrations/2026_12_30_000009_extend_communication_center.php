<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('communication_campaigns')) Schema::create('communication_campaigns', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('name'); $t->string('campaign_type')->default('church_notice');
            $t->string('channel')->default('in_app'); $t->string('language')->default('en'); $t->string('subject')->nullable(); $t->text('body');
            $t->string('audience_type')->default('church_members'); $t->json('audience_rules')->nullable(); $t->string('status')->default('draft');
            $t->boolean('approval_required')->default(true); $t->timestamp('scheduled_at')->nullable(); $t->timestamp('expires_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('sent_at')->nullable(); $t->timestamps(); $t->index(['channel', 'status', 'scheduled_at']);
        });
        if (!Schema::hasTable('communication_campaign_versions')) Schema::create('communication_campaign_versions', function (Blueprint $t) {
            $t->id(); $t->foreignId('campaign_id')->constrained('communication_campaigns')->cascadeOnDelete(); $t->unsignedInteger('version');
            $t->string('subject')->nullable(); $t->text('body'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
            $t->unique(['campaign_id', 'version']);
        });
        if (!Schema::hasTable('communication_approval_requests')) Schema::create('communication_approval_requests', function (Blueprint $t) {
            $t->id(); $t->foreignId('campaign_id')->constrained('communication_campaigns')->cascadeOnDelete(); $t->string('status')->default('pending');
            $t->foreignId('requested_by')->constrained('users')->cascadeOnDelete(); $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('comments')->nullable(); $t->timestamp('reviewed_at')->nullable(); $t->timestamps(); $t->index(['campaign_id', 'status']);
        });
        if (!Schema::hasTable('communication_audience_segments')) Schema::create('communication_audience_segments', function (Blueprint $t) {
            $t->id(); $t->string('name')->unique(); $t->json('rules')->nullable(); $t->string('status')->default('active'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('communication_consents')) Schema::create('communication_consents', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $t->string('channel'); $t->string('topic')->default('general');
            $t->string('status')->default('granted'); $t->string('source')->nullable(); $t->timestamp('granted_at')->nullable(); $t->timestamp('withdrawn_at')->nullable(); $t->timestamps(); $t->unique(['user_id', 'channel', 'topic']);
        });
        if (!Schema::hasTable('communication_suppressions')) Schema::create('communication_suppressions', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $t->string('channel'); $t->string('topic')->default('general'); $t->string('reason')->nullable(); $t->timestamps(); $t->unique(['user_id', 'channel', 'topic']);
        });
        if (!Schema::hasTable('communication_delivery_attempts')) Schema::create('communication_delivery_attempts', function (Blueprint $t) {
            $t->id(); $t->foreignId('delivery_id')->constrained('communication_deliveries')->cascadeOnDelete(); $t->unsignedInteger('attempt_number'); $t->string('provider_status')->nullable(); $t->string('response_code')->nullable(); $t->text('failure_reason')->nullable(); $t->timestamps(); $t->unique(['delivery_id', 'attempt_number']);
        });
        if (!Schema::hasTable('communication_webhook_events')) Schema::create('communication_webhook_events', function (Blueprint $t) {
            $t->id(); $t->string('provider'); $t->string('event_id'); $t->string('event_type'); $t->json('payload')->nullable(); $t->boolean('signature_verified')->default(false); $t->timestamp('processed_at')->nullable(); $t->timestamps(); $t->unique(['provider', 'event_id']);
        });
        if (!Schema::hasTable('church_newsletters')) Schema::create('church_newsletters', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('title'); $t->unsignedInteger('issue_number')->nullable(); $t->date('publication_date')->nullable(); $t->json('content')->nullable(); $t->string('language')->default('en'); $t->string('status')->default('draft'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('published_at')->nullable(); $t->timestamps(); $t->index(['status', 'publication_date']);
        });
        if (!Schema::hasTable('church_bulletins')) Schema::create('church_bulletins', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('title'); $t->date('service_date')->nullable(); $t->json('content')->nullable(); $t->string('status')->default('draft'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('published_at')->nullable(); $t->timestamps(); $t->index(['status', 'service_date']);
        });
        if (!Schema::hasTable('message_conversations')) Schema::create('message_conversations', function (Blueprint $t) { $t->id(); $t->string('reference')->unique(); $t->string('subject'); $t->string('status')->default('open'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); });
        if (!Schema::hasTable('message_participants')) Schema::create('message_participants', function (Blueprint $t) { $t->id(); $t->foreignId('conversation_id')->constrained('message_conversations')->cascadeOnDelete(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $t->timestamp('last_read_at')->nullable(); $t->timestamps(); $t->unique(['conversation_id', 'user_id']); });
        if (!Schema::hasTable('member_messages')) Schema::create('member_messages', function (Blueprint $t) { $t->id(); $t->foreignId('conversation_id')->constrained('message_conversations')->cascadeOnDelete(); $t->foreignId('sender_id')->constrained('users')->cascadeOnDelete(); $t->text('body'); $t->timestamp('sent_at')->useCurrent(); $t->timestamps(); });
        if (!Schema::hasTable('communication_greeting_rules')) Schema::create('communication_greeting_rules', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('occasion'); $t->string('channel')->default('in_app'); $t->foreignId('template_id')->nullable()->constrained('communication_templates')->nullOnDelete(); $t->boolean('enabled')->default(false); $t->timestamp('last_run_at')->nullable(); $t->timestamps(); $t->unique(['occasion', 'channel']); });
        if (!Schema::hasTable('communication_reminder_rules')) Schema::create('communication_reminder_rules', function (Blueprint $t) { $t->id(); $t->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete(); $t->string('name'); $t->string('channel')->default('in_app'); $t->integer('offset_minutes')->default(1440); $t->boolean('enabled')->default(false); $t->timestamps(); $t->index(['event_id', 'enabled']); });

        $permissions = ['communications.view','communications.announcements.manage','communications.campaigns.create','communications.campaigns.approve','communications.campaigns.dispatch','communications.templates.manage','communications.newsletters.publish','communications.bulletins.publish','communications.messages.manage','communications.audiences.manage','communications.deliveries.view','communications.deliveries.retry','communications.analytics.view','communications.exports.manage','communications.providers.manage','communications.settings.manage'];
        foreach ($permissions as $slug) DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug)), 'updated_at' => now(), 'created_at' => now()]);
        $roleIds = DB::table('roles')->whereIn('slug', ['super_admin', 'church_admin', 'pastor', 'church_secretary'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        foreach ($roleIds as $roleId) foreach ($permissionIds as $permissionId) DB::table('permission_role')->updateOrInsert(['role_id' => $roleId, 'permission_id' => $permissionId], []);
    }
    public function down(): void { foreach (['communication_reminder_rules','communication_greeting_rules','member_messages','message_participants','message_conversations','church_bulletins','church_newsletters','communication_webhook_events','communication_delivery_attempts','communication_suppressions','communication_consents','communication_audience_segments','communication_approval_requests','communication_campaign_versions','communication_campaigns'] as $table) Schema::dropIfExists($table); }
};
