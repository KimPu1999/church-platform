<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('prayer_requests')) {
            Schema::table('prayer_requests', function (Blueprint $t) {
                if (!Schema::hasColumn('prayer_requests', 'is_anonymous')) $t->boolean('is_anonymous')->default(false);
                if (!Schema::hasColumn('prayer_requests', 'tracking_token_hash')) $t->string('tracking_token_hash')->nullable()->unique();
                if (!Schema::hasColumn('prayer_requests', 'sharing_scope')) $t->string('sharing_scope')->default('requester_only');
                if (!Schema::hasColumn('prayer_requests', 'consent_version')) $t->string('consent_version')->nullable();
                if (!Schema::hasColumn('prayer_requests', 'follow_up_due_at')) $t->timestamp('follow_up_due_at')->nullable();
                if (!Schema::hasColumn('prayer_requests', 'reviewed_at')) $t->timestamp('reviewed_at')->nullable();
            });
        }

        $tables = [
            'prayer_request_consents' => function (Blueprint $t) {
                $t->id();
                $t->foreignId('prayer_request_id')->constrained('prayer_requests')->cascadeOnDelete();
                $t->string('purpose');
                $t->string('allowed_audience')->default('requester_only');
                $t->string('status')->default('granted');
                $t->string('policy_version')->default('step64-v1');
                $t->string('source')->default('web');
                $t->timestamp('granted_at')->nullable();
                $t->timestamp('withdrawn_at')->nullable();
                $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->index(['prayer_request_id', 'purpose', 'status']);
            },
            'prayer_request_reviews' => function (Blueprint $t) {
                $t->id();
                $t->foreignId('prayer_request_id')->constrained('prayer_requests')->cascadeOnDelete();
                $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('decision');
                $t->text('restricted_comments')->nullable();
                $t->json('reviewed_version')->nullable();
                $t->timestamps();
                $t->index(['prayer_request_id', 'decision']);
            },
            'prayer_request_access_grants' => function (Blueprint $t) {
                $t->id();
                $t->foreignId('prayer_request_id')->constrained('prayer_requests')->cascadeOnDelete();
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('group_id')->nullable()->constrained('prayer_teams')->nullOnDelete();
                $t->string('access_scope');
                $t->string('status')->default('active');
                $t->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('granted_at')->nullable();
                $t->timestamp('revoked_at')->nullable();
                $t->timestamps();
                $t->index(['prayer_request_id', 'status']);
            },
            'prayer_ministry_leaders' => function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('display_name')->nullable();
                $t->string('languages')->nullable();
                $t->json('availability')->nullable();
                $t->boolean('approved')->default(false);
                $t->boolean('training_current')->default(false);
                $t->text('restricted_screening_notes')->nullable();
                $t->string('status')->default('pending');
                $t->timestamps();
                $t->unique('user_id');
            },
            'prayer_ministry_groups' => function (Blueprint $t) {
                $t->id();
                $t->foreignId('prayer_team_id')->nullable()->constrained('prayer_teams')->nullOnDelete();
                $t->string('group_type')->default('intercession');
                $t->string('reference')->unique();
                $t->string('visibility')->default('private');
                $t->string('language')->default('en');
                $t->unsignedInteger('capacity')->nullable();
                $t->string('schedule')->nullable();
                $t->string('venue')->nullable();
                $t->string('status')->default('active');
                $t->timestamps();
                $t->index(['group_type', 'status']);
            },
            'prayer_ministry_group_members' => function (Blueprint $t) {
                $t->id();
                $t->foreignId('group_id')->constrained('prayer_ministry_groups')->cascadeOnDelete();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('role')->default('member');
                $t->string('status')->default('active');
                $t->timestamp('invited_at')->nullable();
                $t->timestamp('joined_at')->nullable();
                $t->timestamps();
                $t->unique(['group_id', 'user_id']);
            },
            'prayer_ministry_chains' => function (Blueprint $t) {
                $t->id();
                $t->string('reference')->unique();
                $t->string('title');
                $t->text('description')->nullable();
                $t->string('chain_type')->default('weekly');
                $t->dateTime('starts_at');
                $t->dateTime('ends_at')->nullable();
                $t->string('timezone')->default('Asia/Yangon');
                $t->unsignedInteger('slot_minutes')->default(60);
                $t->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('group_id')->nullable()->constrained('prayer_ministry_groups')->nullOnDelete();
                $t->string('status')->default('draft');
                $t->timestamps();
                $t->index(['starts_at', 'status']);
            },
            'prayer_ministry_chain_shifts' => function (Blueprint $t) {
                $t->id();
                $t->foreignId('chain_id')->constrained('prayer_ministry_chains')->cascadeOnDelete();
                $t->string('reference')->unique();
                $t->dateTime('starts_at');
                $t->dateTime('ends_at');
                $t->foreignId('participant_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('status')->default('open');
                $t->timestamp('confirmed_at')->nullable();
                $t->timestamp('completed_at')->nullable();
                $t->timestamps();
                $t->index(['chain_id', 'starts_at', 'status']);
            },
            'prayer_ministry_meeting_registrations' => function (Blueprint $t) {
                $t->id();
                $t->foreignId('meeting_id')->constrained('prayer_meetings')->cascadeOnDelete();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('status')->default('registered');
                $t->timestamps();
                $t->unique(['meeting_id', 'user_id']);
            },
            'prayer_ministry_attendance' => function (Blueprint $t) {
                $t->id();
                $t->foreignId('meeting_id')->constrained('prayer_meetings')->cascadeOnDelete();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->timestamp('checked_in_at')->nullable();
                $t->timestamp('checked_out_at')->nullable();
                $t->string('checkin_token_hash')->nullable();
                $t->timestamps();
                $t->unique(['meeting_id', 'user_id']);
            },
            'prayer_ministry_followups' => function (Blueprint $t) {
                $t->id();
                $t->foreignId('prayer_request_id')->constrained('prayer_requests')->cascadeOnDelete();
                $t->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('follow_up_type');
                $t->string('contact_method')->nullable();
                $t->boolean('consent_checked')->default(false);
                $t->dateTime('scheduled_at')->nullable();
                $t->string('status')->default('pending');
                $t->text('outcome')->nullable();
                $t->text('next_action')->nullable();
                $t->text('restricted_notes')->nullable();
                $t->timestamps();
                $t->index(['status', 'scheduled_at']);
            },
            'prayer_wall_posts' => function (Blueprint $t) {
                $t->id();
                $t->foreignId('prayer_request_id')->nullable()->constrained('prayer_requests')->nullOnDelete();
                $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('display_name')->default('Anonymous');
                $t->string('title');
                $t->text('approved_text');
                $t->string('visibility')->default('members');
                $t->string('moderation_status')->default('draft');
                $t->foreignId('consent_id')->nullable()->constrained('prayer_request_consents')->nullOnDelete();
                $t->timestamp('published_at')->nullable();
                $t->timestamp('withdrawn_at')->nullable();
                $t->timestamps();
                $t->index(['visibility', 'moderation_status']);
            },
            'prayer_ministry_audits' => function (Blueprint $t) {
                $t->id();
                $t->foreignId('prayer_request_id')->nullable()->constrained('prayer_requests')->nullOnDelete();
                $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('action');
                $t->string('scope')->nullable();
                $t->json('metadata')->nullable();
                $t->ipAddress('ip_address')->nullable();
                $t->timestamps();
                $t->index(['prayer_request_id', 'created_at']);
            },
        ];

        foreach ($tables as $name => $definition) if (!Schema::hasTable($name)) Schema::create($name, $definition);

        foreach ([
            'prayer.dashboard.view', 'prayer.requests.create', 'prayer.requests.review', 'prayer.requests.assign',
            'prayer.requests.confidential.view', 'prayer.groups.manage', 'prayer.chains.manage',
            'prayer.meetings.manage', 'prayer.attendance.record', 'prayer.followups.manage',
            'prayer.wall.moderate', 'prayer.testimonies.approve', 'prayer.consents.manage',
            'prayer.reports.view', 'prayer.exports.create',
        ] as $slug) DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug)), 'created_at' => now(), 'updated_at' => now()]);

        $permissionIds = DB::table('permissions')->whereIn('slug', [
            'prayer.dashboard.view', 'prayer.requests.create', 'prayer.requests.review', 'prayer.requests.assign',
            'prayer.requests.confidential.view', 'prayer.groups.manage', 'prayer.chains.manage',
            'prayer.meetings.manage', 'prayer.attendance.record', 'prayer.followups.manage',
            'prayer.wall.moderate', 'prayer.testimonies.approve', 'prayer.consents.manage',
            'prayer.reports.view', 'prayer.exports.create',
        ])->pluck('id');
        foreach (DB::table('roles')->whereIn('slug', ['super_admin', 'church_admin', 'pastor', 'church_secretary', 'prayer_coordinator', 'prayer_leader', 'safeguarding_reviewer'])->pluck('id') as $roleId) {
            foreach ($permissionIds as $permissionId) DB::table('permission_role')->updateOrInsert(['role_id' => $roleId, 'permission_id' => $permissionId], []);
        }
    }

    public function down(): void
    {
        foreach (['prayer_ministry_audits', 'prayer_wall_posts', 'prayer_ministry_followups', 'prayer_ministry_attendance', 'prayer_ministry_meeting_registrations', 'prayer_ministry_chain_shifts', 'prayer_ministry_chains', 'prayer_ministry_group_members', 'prayer_ministry_groups', 'prayer_ministry_leaders', 'prayer_request_access_grants', 'prayer_request_reviews', 'prayer_request_consents'] as $table) Schema::dropIfExists($table);
    }
};
