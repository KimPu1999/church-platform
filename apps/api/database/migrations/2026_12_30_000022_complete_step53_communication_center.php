<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('communication_campaigns', 'approval_fingerprint')) {
            Schema::table('communication_campaigns', fn (Blueprint $t) => $t->string('approval_fingerprint', 64)->nullable()->index());
        }
        if (!Schema::hasColumn('communication_approval_requests', 'content_fingerprint')) {
            Schema::table('communication_approval_requests', function (Blueprint $t) {
                $t->string('content_fingerprint', 64)->nullable()->index();
                $t->timestamp('decided_at')->nullable();
            });
        }

        if (!Schema::hasTable('communication_template_versions')) Schema::create('communication_template_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('template_id')->constrained('communication_templates')->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->string('subject')->nullable();
            $t->text('body');
            $t->json('allowed_variables')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['template_id', 'version']);
        });
        if (!Schema::hasTable('communication_provider_configs')) Schema::create('communication_provider_configs', function (Blueprint $t) {
            $t->id();
            $t->string('provider_type');
            $t->string('environment')->default('local');
            $t->string('provider_name')->nullable();
            $t->boolean('enabled')->default(false);
            $t->string('configuration_reference')->nullable();
            $t->string('status')->default('not_configured');
            $t->timestamp('last_verified_at')->nullable();
            $t->string('last_error')->nullable();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['provider_type', 'environment']);
        });
        if (!Schema::hasTable('communication_schedules')) Schema::create('communication_schedules', function (Blueprint $t) {
            $t->id(); $t->foreignId('campaign_id')->constrained('communication_campaigns')->cascadeOnDelete();
            $t->timestamp('run_at'); $t->string('timezone')->default('Asia/Yangon'); $t->string('status')->default('scheduled');
            $t->timestamp('claimed_at')->nullable(); $t->timestamp('completed_at')->nullable(); $t->timestamps();
            $t->index(['status', 'run_at']);
        });
        if (!Schema::hasTable('communication_campaign_deliveries')) Schema::create('communication_campaign_deliveries', function (Blueprint $t) {
            $t->id(); $t->foreignId('campaign_id')->constrained('communication_campaigns')->cascadeOnDelete(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('channel'); $t->string('status')->default('queued'); $t->unsignedInteger('attempts')->default(0);
            $t->timestamp('available_at')->nullable(); $t->timestamp('delivered_at')->nullable(); $t->string('provider_message_id')->nullable();
            $t->string('suppressed_reason')->nullable(); $t->text('failure_reason')->nullable(); $t->timestamps();
            $t->unique(['campaign_id', 'user_id', 'channel']); $t->index(['status', 'channel']);
        });
        if (!Schema::hasTable('communication_delivery_events')) Schema::create('communication_delivery_events', function (Blueprint $t) {
            $t->id(); $t->foreignId('campaign_delivery_id')->nullable()->constrained('communication_campaign_deliveries')->cascadeOnDelete();
            $t->foreignId('delivery_id')->nullable()->constrained('communication_deliveries')->cascadeOnDelete(); $t->string('provider');
            $t->string('event_id'); $t->string('event_type'); $t->string('payload_hash', 64); $t->json('payload')->nullable();
            $t->timestamp('occurred_at')->nullable(); $t->timestamp('processed_at')->nullable(); $t->timestamps();
            $t->unique(['provider', 'event_id']); $t->index(['payload_hash', 'event_type']);
        });
        if (!Schema::hasTable('communication_push_subscriptions')) Schema::create('communication_push_subscriptions', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $t->string('provider')->default('web_push');
            $t->string('token_hash', 64); $t->string('status')->default('active'); $t->timestamp('last_seen_at')->nullable(); $t->timestamp('revoked_at')->nullable(); $t->timestamps();
            $t->unique(['user_id', 'provider', 'token_hash']);
        });
        if (!Schema::hasTable('communication_audit_logs')) Schema::create('communication_audit_logs', function (Blueprint $t) {
            $t->id(); $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('action');
            $t->string('resource_type')->nullable(); $t->string('resource_reference')->nullable(); $t->string('result')->default('success');
            $t->text('redacted_summary')->nullable(); $t->ipAddress('ip_address')->nullable(); $t->timestamps(); $t->index(['resource_type', 'resource_reference']);
        });
        if (!Schema::hasTable('communication_consent_events')) Schema::create('communication_consent_events', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $t->string('channel'); $t->string('topic')->default('general');
            $t->string('status'); $t->string('source')->nullable(); $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
            $t->index(['user_id', 'channel', 'topic']);
        });
        if (!Schema::hasTable('communication_unsubscribe_tokens')) Schema::create('communication_unsubscribe_tokens', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $t->string('token_hash', 64)->unique(); $t->string('channel');
            $t->timestamp('expires_at')->nullable(); $t->timestamp('used_at')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('communication_emergency_notices')) Schema::create('communication_emergency_notices', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('title'); $t->text('body'); $t->string('severity')->default('high');
            $t->json('channels'); $t->json('audience_rules')->nullable(); $t->string('status')->default('draft'); $t->timestamp('expires_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable(); $t->timestamp('queued_at')->nullable(); $t->timestamps(); $t->index(['status', 'severity']);
        });

        $permissions = [
            'communications.campaigns.update', 'communications.campaigns.review', 'communications.campaigns.send',
            'communications.emergency.approve', 'communications.consent.review', 'communications.reports.view',
            'communications.reports.export', 'communications.audit.view', 'communications.webhooks.receive',
        ];
        foreach ($permissions as $slug) DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug)), 'updated_at' => now(), 'created_at' => now()]);
        $roleIds = DB::table('roles')->whereIn('slug', ['super_admin', 'church_admin', 'pastor', 'church_secretary'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        foreach ($roleIds as $roleId) foreach ($permissionIds as $permissionId) DB::table('permission_role')->updateOrInsert(['role_id' => $roleId, 'permission_id' => $permissionId], []);
    }

    public function down(): void
    {
        foreach (['communication_emergency_notices','communication_unsubscribe_tokens','communication_consent_events','communication_audit_logs','communication_push_subscriptions','communication_delivery_events','communication_campaign_deliveries','communication_schedules','communication_provider_configs','communication_template_versions'] as $table) Schema::dropIfExists($table);
        if (Schema::hasColumn('communication_approval_requests', 'content_fingerprint')) Schema::table('communication_approval_requests', fn (Blueprint $t) => $t->dropColumn(['content_fingerprint', 'decided_at']));
        if (Schema::hasColumn('communication_campaigns', 'approval_fingerprint')) Schema::table('communication_campaigns', fn (Blueprint $t) => $t->dropColumn('approval_fingerprint'));
    }
};
