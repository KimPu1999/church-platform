<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('evangelism_campaigns')) Schema::create('evangelism_campaigns', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('title'); $t->text('description')->nullable();
            $t->string('campaign_type')->default('community_outreach'); $t->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedBigInteger('mission_program_id')->nullable(); $t->unsignedBigInteger('event_id')->nullable();
            $t->date('starts_on')->nullable(); $t->date('ends_on')->nullable(); $t->string('status')->default('draft');
            $t->boolean('public_visible')->default(false); $t->text('restricted_notes')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
            $t->index(['status', 'starts_on']);
        });
        if (!Schema::hasTable('evangelism_activities')) Schema::create('evangelism_activities', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('campaign_id')->nullable()->constrained('evangelism_campaigns')->nullOnDelete();
            $t->unsignedBigInteger('mission_activity_id')->nullable(); $t->unsignedBigInteger('event_id')->nullable(); $t->string('title'); $t->string('activity_type')->default('conversation');
            $t->timestamp('starts_at')->nullable(); $t->timestamp('ends_at')->nullable(); $t->string('venue')->nullable(); $t->string('status')->default('draft');
            $t->boolean('public_visible')->default(false); $t->unsignedInteger('attendance_total')->default(0); $t->text('operational_notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['starts_at', 'status']);
        });
        if (!Schema::hasTable('evangelism_teams')) Schema::create('evangelism_teams', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('campaign_id')->nullable()->constrained('evangelism_campaigns')->nullOnDelete(); $t->string('name');
            $t->foreignId('leader_user_id')->nullable()->constrained('users')->nullOnDelete(); $t->text('description')->nullable(); $t->string('status')->default('active'); $t->timestamps();
        });
        if (!Schema::hasTable('evangelism_team_members')) Schema::create('evangelism_team_members', function (Blueprint $t) {
            $t->id(); $t->foreignId('team_id')->constrained('evangelism_teams')->cascadeOnDelete(); $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedBigInteger('volunteer_profile_id')->nullable(); $t->string('role')->default('member'); $t->string('eligibility_status')->default('pending_review'); $t->timestamps();
            $t->unique(['team_id', 'user_id', 'volunteer_profile_id']);
        });
        if (!Schema::hasTable('evangelism_resources')) Schema::create('evangelism_resources', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->text('description')->nullable(); $t->string('resource_type'); $t->string('language', 20)->default('en');
            $t->string('source_type')->default('document'); $t->unsignedBigInteger('source_id')->nullable(); $t->string('file_path')->nullable(); $t->string('external_url')->nullable();
            $t->text('license_information')->nullable(); $t->boolean('translation_rights_confirmed')->default(false); $t->string('review_status')->default('draft');
            $t->boolean('public_visible')->default(false); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['review_status', 'public_visible']);
        });
        if (!Schema::hasTable('evangelism_followups')) Schema::create('evangelism_followups', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('activity_id')->nullable()->constrained('evangelism_activities')->nullOnDelete();
            $t->string('participant_reference'); $t->string('requested_contact_type'); $t->string('consent_status')->default('pending'); $t->string('preferred_contact_method')->nullable();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->date('next_contact_on')->nullable(); $t->string('status')->default('open');
            $t->timestamp('opted_out_at')->nullable(); $t->text('restricted_notes')->nullable(); $t->timestamps(); $t->index(['consent_status', 'status', 'next_contact_on']);
        });

        if (!Schema::hasTable('discipleship_participants')) Schema::create('discipleship_participants', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $t->string('display_name'); $t->string('contact_email')->nullable(); $t->string('contact_phone')->nullable(); $t->string('preferred_language', 20)->default('en');
            $t->string('source')->default('self_registration'); $t->boolean('membership_created')->default(false); $t->string('status')->default('active'); $t->text('restricted_notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['user_id', 'member_id', 'status']);
        });
        if (!Schema::hasTable('discipleship_consents')) Schema::create('discipleship_consents', function (Blueprint $t) {
            $t->id(); $t->foreignId('participant_id')->constrained('discipleship_participants')->cascadeOnDelete(); $t->string('purpose');
            $t->string('status')->default('pending'); $t->timestamp('granted_at')->nullable(); $t->timestamp('withdrawn_at')->nullable(); $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete(); $t->string('source')->default('portal'); $t->timestamps();
            $t->unique(['participant_id', 'purpose']);
        });
        if (!Schema::hasTable('discipleship_pathways')) Schema::create('discipleship_pathways', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('name'); $t->text('description')->nullable(); $t->string('language', 20)->default('en');
            $t->boolean('public_visible')->default(false); $t->string('status')->default('draft'); $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('discipleship_pathway_stages')) Schema::create('discipleship_pathway_stages', function (Blueprint $t) {
            $t->id(); $t->foreignId('pathway_id')->constrained('discipleship_pathways')->cascadeOnDelete(); $t->string('title'); $t->text('description')->nullable();
            $t->unsignedInteger('display_order')->default(0); $t->unsignedBigInteger('course_id')->nullable(); $t->string('status')->default('active'); $t->timestamps(); $t->unique(['pathway_id', 'display_order']);
        });
        if (!Schema::hasTable('discipleship_learning_plans')) Schema::create('discipleship_learning_plans', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('participant_id')->constrained('discipleship_participants')->cascadeOnDelete(); $t->foreignId('pathway_id')->nullable()->constrained('discipleship_pathways')->nullOnDelete();
            $t->foreignId('stage_id')->nullable()->constrained('discipleship_pathway_stages')->nullOnDelete(); $t->unsignedBigInteger('course_id')->nullable(); $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status')->default('proposed'); $t->boolean('participant_accepted')->default(false); $t->timestamp('accepted_at')->nullable(); $t->date('target_date')->nullable(); $t->timestamps(); $t->index(['participant_id', 'status']);
        });
        if (!Schema::hasTable('discipleship_progress_events')) Schema::create('discipleship_progress_events', function (Blueprint $t) {
            $t->id(); $t->foreignId('plan_id')->constrained('discipleship_learning_plans')->cascadeOnDelete(); $t->foreignId('participant_id')->constrained('discipleship_participants')->cascadeOnDelete();
            $t->string('event_type'); $t->string('status')->default('recorded'); $t->text('participant_note')->nullable(); $t->text('private_reflection')->nullable(); $t->boolean('reflection_private')->default(true); $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
            $t->index(['participant_id', 'created_at']);
        });
        if (!Schema::hasTable('discipleship_mentors')) Schema::create('discipleship_mentors', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete(); $t->string('status')->default('pending_review');
            $t->boolean('eligibility_confirmed')->default(false); $t->boolean('training_confirmed')->default(false); $t->boolean('safeguarding_cleared')->default(false); $t->unsignedInteger('workload_limit')->default(3); $t->text('restricted_notes')->nullable(); $t->timestamps(); $t->unique('user_id');
        });
        if (!Schema::hasTable('discipleship_mentor_assignments')) Schema::create('discipleship_mentor_assignments', function (Blueprint $t) {
            $t->id(); $t->foreignId('participant_id')->constrained('discipleship_participants')->cascadeOnDelete(); $t->foreignId('mentor_id')->constrained('discipleship_mentors')->cascadeOnDelete();
            $t->string('status')->default('proposed'); $t->boolean('participant_agreed')->default(false); $t->boolean('mentor_agreed')->default(false); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('started_at')->nullable(); $t->timestamp('ended_at')->nullable(); $t->text('restricted_notes')->nullable(); $t->timestamps(); $t->index(['participant_id', 'status']);
        });
        if (!Schema::hasTable('discipleship_sessions')) Schema::create('discipleship_sessions', function (Blueprint $t) {
            $t->id(); $t->foreignId('assignment_id')->constrained('discipleship_mentor_assignments')->cascadeOnDelete(); $t->timestamp('starts_at'); $t->timestamp('ends_at')->nullable(); $t->string('location')->nullable(); $t->string('status')->default('scheduled'); $t->text('participant_notes')->nullable(); $t->text('private_notes')->nullable(); $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['starts_at', 'status']);
        });
        if (!Schema::hasTable('discipleship_reading_plans')) Schema::create('discipleship_reading_plans', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('title'); $t->string('language', 20)->default('en'); $t->text('description')->nullable(); $t->string('status')->default('draft'); $t->boolean('public_visible')->default(false); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('discipleship_reading_items')) Schema::create('discipleship_reading_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('reading_plan_id')->constrained('discipleship_reading_plans')->cascadeOnDelete(); $t->unsignedInteger('day_number'); $t->string('reference_text'); $t->string('translation')->nullable(); $t->text('prompt')->nullable(); $t->timestamps(); $t->unique(['reading_plan_id', 'day_number']);
        });

        if (!Schema::hasTable('baptism_preparation_programs')) Schema::create('baptism_preparation_programs', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('title'); $t->text('description')->nullable(); $t->foreignId('pathway_id')->nullable()->constrained('discipleship_pathways')->nullOnDelete(); $t->string('language', 20)->default('en'); $t->string('status')->default('draft'); $t->boolean('public_visible')->default(false); $t->timestamps();
        });
        if (!Schema::hasTable('baptism_applications')) Schema::create('baptism_applications', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('participant_id')->constrained('discipleship_participants')->cascadeOnDelete(); $t->foreignId('program_id')->nullable()->constrained('baptism_preparation_programs')->nullOnDelete();
            $t->foreignId('ceremony_request_id')->nullable()->constrained('ceremony_requests')->nullOnDelete(); $t->string('status')->default('submitted'); $t->boolean('consent_confirmed')->default(false); $t->text('applicant_statement')->nullable(); $t->text('restricted_notes')->nullable(); $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('submitted_at')->nullable(); $t->timestamps(); $t->index(['status', 'participant_id']);
        });
        if (!Schema::hasTable('baptism_review_decisions')) Schema::create('baptism_review_decisions', function (Blueprint $t) {
            $t->id(); $t->foreignId('application_id')->constrained('baptism_applications')->cascadeOnDelete(); $t->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete(); $t->string('decision'); $t->text('restricted_notes')->nullable(); $t->timestamp('decided_at')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('baptism_service_links')) Schema::create('baptism_service_links', function (Blueprint $t) {
            $t->id(); $t->foreignId('application_id')->constrained('baptism_applications')->cascadeOnDelete(); $t->unsignedBigInteger('worship_service_id')->nullable(); $t->foreignId('ceremony_request_id')->nullable()->constrained('ceremony_requests')->nullOnDelete(); $t->timestamp('scheduled_at')->nullable(); $t->string('location')->nullable(); $t->string('status')->default('planned'); $t->timestamps(); $t->index(['scheduled_at', 'status']);
        });
        if (!Schema::hasTable('baptism_completion_records')) Schema::create('baptism_completion_records', function (Blueprint $t) {
            $t->id(); $t->foreignId('application_id')->unique()->constrained('baptism_applications')->cascadeOnDelete(); $t->foreignId('ceremony_request_id')->nullable()->constrained('ceremony_requests')->nullOnDelete(); $t->date('completed_on'); $t->foreignId('confirmed_by')->constrained('users')->cascadeOnDelete(); $t->string('status')->default('confirmed'); $t->text('restricted_notes')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('baptism_certificate_links')) Schema::create('baptism_certificate_links', function (Blueprint $t) {
            $t->id(); $t->foreignId('application_id')->unique()->constrained('baptism_applications')->cascadeOnDelete(); $t->foreignId('church_certificate_id')->nullable()->constrained('church_certificates')->nullOnDelete(); $t->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete(); $t->string('status')->default('pending'); $t->timestamps();
        });
        if (!Schema::hasTable('discipleship_membership_handoffs')) Schema::create('discipleship_membership_handoffs', function (Blueprint $t) {
            $t->id(); $t->foreignId('participant_id')->constrained('discipleship_participants')->cascadeOnDelete(); $t->foreignId('application_id')->nullable()->constrained('baptism_applications')->nullOnDelete(); $t->foreignId('membership_application_id')->nullable()->constrained('membership_applications')->nullOnDelete(); $t->string('status')->default('proposed'); $t->boolean('participant_consent')->default(false); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('discipleship_referral_links')) Schema::create('discipleship_referral_links', function (Blueprint $t) {
            $t->id(); $t->foreignId('participant_id')->constrained('discipleship_participants')->cascadeOnDelete(); $t->string('referral_type'); $t->string('consent_status')->default('pending'); $t->unsignedBigInteger('pastoral_case_id')->nullable(); $t->unsignedBigInteger('prayer_request_id')->nullable(); $t->text('minimum_necessary_summary')->nullable(); $t->foreignId('referred_by')->nullable()->constrained('users')->nullOnDelete(); $t->string('status')->default('referred'); $t->timestamps();
        });
        if (!Schema::hasTable('evangelism_audit_events')) Schema::create('evangelism_audit_events', function (Blueprint $t) {
            $t->id(); $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('action'); $t->string('resource_type'); $t->unsignedBigInteger('resource_id')->nullable(); $t->json('metadata')->nullable(); $t->ipAddress('ip_address')->nullable(); $t->timestamps(); $t->index(['resource_type', 'resource_id']);
        });

        $permissions = ['evangelism.dashboard.view','evangelism.campaigns.manage','evangelism.activities.manage','evangelism.teams.manage','evangelism.followups.assign','evangelism.resources.publish','discipleship.pathways.manage','discipleship.plans.manage','discipleship.mentors.manage','discipleship.assignments.approve','discipleship.sessions.manage','discipleship.reports.view','baptism.applications.review','baptism.services.manage','baptism.records.confirm','baptism.certificates.issue','baptism.records.correct'];
        foreach ($permissions as $slug) DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug)), 'created_at' => now(), 'updated_at' => now()]);
        $roles = DB::table('roles')->whereIn('slug', ['super_admin','church_admin','church_secretary','pastor','mission_admin','mission_coordinator','discipleship_coordinator','evangelism_coordinator','mentor','safeguarding_reviewer'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        foreach ($roles as $role) foreach ($permissionIds as $permission) DB::table('permission_role')->updateOrInsert(['role_id' => $role, 'permission_id' => $permission], []);
    }

    public function down(): void
    {
        foreach (['evangelism_audit_events','discipleship_referral_links','discipleship_membership_handoffs','baptism_certificate_links','baptism_completion_records','baptism_service_links','baptism_review_decisions','baptism_applications','baptism_preparation_programs','discipleship_reading_items','discipleship_reading_plans','discipleship_sessions','discipleship_mentor_assignments','discipleship_mentors','discipleship_progress_events','discipleship_learning_plans','discipleship_pathway_stages','discipleship_pathways','discipleship_consents','discipleship_participants','evangelism_followups','evangelism_resources','evangelism_team_members','evangelism_teams','evangelism_activities','evangelism_campaigns'] as $table) Schema::dropIfExists($table);
    }
};
