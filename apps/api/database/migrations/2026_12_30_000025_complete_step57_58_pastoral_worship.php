<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('pastoral_care_requests')) Schema::table('pastoral_care_requests', function (Blueprint $t) {
            if (!Schema::hasColumn('pastoral_care_requests', 'preferred_contact_time')) $t->string('preferred_contact_time')->nullable();
            if (!Schema::hasColumn('pastoral_care_requests', 'consent_to_contact')) $t->boolean('consent_to_contact')->default(false);
            if (!Schema::hasColumn('pastoral_care_requests', 'priority')) $t->string('priority')->default('normal');
            if (!Schema::hasColumn('pastoral_care_requests', 'preferred_contact_window')) $t->string('preferred_contact_window')->nullable();
        });
        if (Schema::hasTable('pastoral_cases')) Schema::table('pastoral_cases', function (Blueprint $t) {
            if (!Schema::hasColumn('pastoral_cases', 'category')) $t->string('category')->nullable();
            if (!Schema::hasColumn('pastoral_cases', 'closed_reason')) $t->string('closed_reason')->nullable();
            if (!Schema::hasColumn('pastoral_cases', 'consent_recorded_at')) $t->timestamp('consent_recorded_at')->nullable();
        });
        if (!Schema::hasTable('pastoral_care_teams')) Schema::create('pastoral_care_teams', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('team_type')->default('care'); $t->text('description')->nullable(); $t->string('status')->default('active');
            $t->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['team_type', 'status']);
        });
        if (!Schema::hasTable('pastoral_care_team_members')) Schema::create('pastoral_care_team_members', function (Blueprint $t) {
            $t->id(); $t->foreignId('team_id')->constrained('pastoral_care_teams')->cascadeOnDelete(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('role')->default('care_coordinator'); $t->string('status')->default('active'); $t->timestamp('available_from')->nullable(); $t->timestamp('available_until')->nullable(); $t->unsignedSmallInteger('assignment_limit')->nullable();
            $t->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->unique(['team_id', 'user_id']);
        });
        if (!Schema::hasTable('pastoral_case_assignment_history')) Schema::create('pastoral_case_assignment_history', function (Blueprint $t) {
            $t->id(); $t->foreignId('case_id')->constrained('pastoral_cases')->cascadeOnDelete(); $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('team_id')->nullable()->constrained('pastoral_care_teams')->nullOnDelete();
            $t->string('action'); $t->text('reason')->nullable(); $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['case_id', 'created_at']);
        });
        if (!Schema::hasTable('pastoral_case_status_history')) Schema::create('pastoral_case_status_history', function (Blueprint $t) {
            $t->id(); $t->foreignId('case_id')->constrained('pastoral_cases')->cascadeOnDelete(); $t->string('from_status')->nullable(); $t->string('to_status'); $t->text('reason')->nullable(); $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('pastoral_availability')) Schema::create('pastoral_availability', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $t->date('available_on')->nullable(); $t->time('starts_at')->nullable(); $t->time('ends_at')->nullable(); $t->string('status')->default('available'); $t->string('notes')->nullable(); $t->timestamps(); $t->index(['user_id', 'available_on']);
        });
        if (!Schema::hasTable('pastoral_safeguarding_concerns')) Schema::create('pastoral_safeguarding_concerns', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('case_id')->nullable()->constrained('pastoral_cases')->nullOnDelete(); $t->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('urgency')->default('standard'); $t->string('status')->default('reported'); $t->text('concern_ciphertext'); $t->string('referral_status')->default('not_referred'); $t->foreignId('designated_reviewer_id')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['urgency', 'status']);
        });
        if (!Schema::hasTable('pastoral_care_audit_logs')) Schema::create('pastoral_care_audit_logs', function (Blueprint $t) {
            $t->id(); $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('action'); $t->string('resource_type'); $t->unsignedBigInteger('resource_id')->nullable(); $t->json('metadata')->nullable(); $t->ipAddress('ip_address')->nullable(); $t->timestamps(); $t->index(['resource_type', 'resource_id']);
        });

        if (Schema::hasTable('worship_services')) Schema::table('worship_services', function (Blueprint $t) {
            if (!Schema::hasColumn('worship_services', 'timezone')) $t->string('timezone')->default('Asia/Yangon');
            if (!Schema::hasColumn('worship_services', 'description')) $t->text('description')->nullable();
            if (!Schema::hasColumn('worship_services', 'service_leader_id')) $t->foreignId('service_leader_id')->nullable()->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('worship_services', 'preacher_id')) $t->foreignId('preacher_id')->nullable()->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('worship_services', 'approval_status')) $t->string('approval_status')->default('not_submitted');
            if (!Schema::hasColumn('worship_services', 'recurrence_rule')) $t->string('recurrence_rule')->nullable();
            if (!Schema::hasColumn('worship_services', 'recurrence_until')) $t->date('recurrence_until')->nullable();
        });
        if (Schema::hasTable('worship_service_assignments')) Schema::table('worship_service_assignments', function (Blueprint $t) {
            if (!Schema::hasColumn('worship_service_assignments', 'confirmed_at')) $t->timestamp('confirmed_at')->nullable();
            if (!Schema::hasColumn('worship_service_assignments', 'replacement_requested')) $t->boolean('replacement_requested')->default(false);
            if (!Schema::hasColumn('worship_service_assignments', 'change_reason')) $t->text('change_reason')->nullable();
        });
        if (!Schema::hasTable('worship_service_occurrences')) Schema::create('worship_service_occurrences', function (Blueprint $t) {
            $t->id(); $t->foreignId('service_id')->constrained('worship_services')->cascadeOnDelete(); $t->date('service_date'); $t->time('starts_at')->nullable(); $t->time('ends_at')->nullable(); $t->string('status')->default('scheduled'); $t->text('override_reason')->nullable(); $t->timestamps(); $t->unique(['service_id', 'service_date']);
        });
        if (!Schema::hasTable('worship_sermon_revisions')) Schema::create('worship_sermon_revisions', function (Blueprint $t) {
            $t->id(); $t->foreignId('sermon_id')->constrained('sermons')->cascadeOnDelete(); $t->unsignedInteger('version')->default(1); $t->string('title')->nullable(); $t->text('outline')->nullable(); $t->text('preparation_notes_ciphertext')->nullable(); $t->text('application_points')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['sermon_id', 'version']);
        });
        if (Schema::hasTable('sermons')) Schema::table('sermons', function (Blueprint $t) {
            if (!Schema::hasColumn('sermons', 'subtitle')) $t->string('subtitle')->nullable();
            if (!Schema::hasColumn('sermons', 'summary')) $t->text('summary')->nullable();
            if (!Schema::hasColumn('sermons', 'outline')) $t->text('outline')->nullable();
            if (!Schema::hasColumn('sermons', 'preparation_notes_ciphertext')) $t->text('preparation_notes_ciphertext')->nullable();
            if (!Schema::hasColumn('sermons', 'approval_status')) $t->string('approval_status')->default('not_submitted');
        });
        if (!Schema::hasTable('worship_scripture_references')) Schema::create('worship_scripture_references', function (Blueprint $t) {
            $t->id(); $t->foreignId('sermon_id')->nullable()->constrained('sermons')->cascadeOnDelete(); $t->foreignId('service_id')->nullable()->constrained('worship_services')->cascadeOnDelete(); $t->string('book'); $t->unsignedSmallInteger('chapter'); $t->unsignedSmallInteger('start_verse'); $t->unsignedSmallInteger('end_verse')->nullable(); $t->string('translation')->nullable(); $t->string('label')->nullable(); $t->timestamps(); $t->index(['book', 'chapter']);
        });
        if (!Schema::hasTable('worship_songs')) Schema::create('worship_songs', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('title'); $t->string('alternate_title')->nullable(); $t->string('language')->default('en'); $t->string('composer')->nullable(); $t->string('publisher')->nullable(); $t->string('copyright_attribution')->nullable(); $t->string('original_key')->nullable(); $t->string('preferred_key')->nullable(); $t->unsignedSmallInteger('tempo_bpm')->nullable(); $t->string('time_signature')->nullable(); $t->unsignedSmallInteger('duration_seconds')->nullable(); $t->string('category')->nullable(); $t->json('tags')->nullable(); $t->string('status')->default('draft'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['category', 'status']);
        });
        if (!Schema::hasTable('worship_song_licenses')) Schema::create('worship_song_licenses', function (Blueprint $t) {
            $t->id(); $t->foreignId('song_id')->constrained('worship_songs')->cascadeOnDelete(); $t->string('license_type'); $t->string('license_reference')->nullable(); $t->date('expires_on')->nullable(); $t->boolean('lyrics_allowed')->default(false); $t->boolean('recording_allowed')->default(false); $t->boolean('chord_sheet_allowed')->default(false); $t->text('notes')->nullable(); $t->string('status')->default('active'); $t->timestamps();
        });
        if (!Schema::hasTable('worship_setlists')) Schema::create('worship_setlists', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('service_id')->nullable()->constrained('worship_services')->nullOnDelete(); $t->string('title'); $t->string('status')->default('draft'); $t->foreignId('worship_leader_id')->nullable()->constrained('users')->nullOnDelete(); $t->text('transition_notes')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['service_id', 'status']);
        });
        if (!Schema::hasTable('worship_setlist_items')) Schema::create('worship_setlist_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('setlist_id')->constrained('worship_setlists')->cascadeOnDelete(); $t->foreignId('song_id')->nullable()->constrained('worship_songs')->nullOnDelete(); $t->string('item_type')->default('song'); $t->string('label')->nullable(); $t->unsignedInteger('display_order')->default(0); $t->string('key')->nullable(); $t->unsignedSmallInteger('planned_duration_seconds')->nullable(); $t->text('transition_notes')->nullable(); $t->text('instrument_notes')->nullable(); $t->timestamps(); $t->index(['setlist_id', 'display_order']);
        });
        if (!Schema::hasTable('worship_teams')) Schema::create('worship_teams', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('team_type')->default('worship'); $t->text('description')->nullable(); $t->string('status')->default('active'); $t->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('worship_team_members')) Schema::create('worship_team_members', function (Blueprint $t) {
            $t->id(); $t->foreignId('team_id')->constrained('worship_teams')->cascadeOnDelete(); $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete(); $t->string('role'); $t->json('skills')->nullable(); $t->string('status')->default('active'); $t->timestamps(); $t->unique(['team_id', 'user_id', 'member_id']);
        });
        if (!Schema::hasTable('worship_volunteer_availability')) Schema::create('worship_volunteer_availability', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $t->date('available_on'); $t->string('status')->default('available'); $t->text('notes')->nullable(); $t->timestamps(); $t->unique(['user_id', 'available_on']);
        });
        if (!Schema::hasTable('worship_choir_groups')) Schema::create('worship_choir_groups', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('name_my')->nullable(); $t->foreignId('director_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('status')->default('active'); $t->timestamps();
        });
        if (!Schema::hasTable('worship_choir_members')) Schema::create('worship_choir_members', function (Blueprint $t) {
            $t->id(); $t->foreignId('choir_group_id')->constrained('worship_choir_groups')->cascadeOnDelete(); $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete(); $t->string('voice_part')->nullable(); $t->string('status')->default('active'); $t->timestamps();
        });
        if (!Schema::hasTable('worship_rehearsal_attendance')) Schema::create('worship_rehearsal_attendance', function (Blueprint $t) {
            $t->id(); $t->foreignId('rehearsal_id')->constrained('worship_rehearsals')->cascadeOnDelete(); $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete(); $t->string('status')->default('present'); $t->text('notes')->nullable(); $t->timestamps(); $t->unique(['rehearsal_id', 'user_id', 'member_id']);
        });
        if (!Schema::hasTable('worship_run_sheet_items')) Schema::create('worship_run_sheet_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('service_id')->constrained('worship_services')->cascadeOnDelete(); $t->unsignedInteger('sequence')->default(0); $t->string('activity'); $t->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete(); $t->time('planned_start')->nullable(); $t->unsignedSmallInteger('planned_duration_seconds')->nullable(); $t->timestamp('actual_start')->nullable(); $t->timestamp('actual_end')->nullable(); $t->string('status')->default('pending'); $t->text('operational_notes')->nullable(); $t->timestamps(); $t->index(['service_id', 'sequence']);
        });
        if (!Schema::hasTable('worship_media_assets')) Schema::create('worship_media_assets', function (Blueprint $t) {
            $t->id(); $t->foreignId('service_id')->nullable()->constrained('worship_services')->nullOnDelete(); $t->foreignId('sermon_id')->nullable()->constrained('sermons')->nullOnDelete(); $t->string('asset_type'); $t->string('platform')->nullable(); $t->string('public_url')->nullable(); $t->string('storage_path')->nullable(); $t->string('status')->default('draft'); $t->string('caption_status')->default('not_started'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['asset_type', 'status']);
        });
        if (!Schema::hasTable('worship_approval_requests')) Schema::create('worship_approval_requests', function (Blueprint $t) {
            $t->id(); $t->string('resource_type'); $t->unsignedBigInteger('resource_id'); $t->string('approval_type'); $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $t->string('status')->default('pending'); $t->text('comments')->nullable(); $t->timestamp('submitted_at')->nullable(); $t->timestamp('reviewed_at')->nullable(); $t->timestamps(); $t->index(['resource_type', 'resource_id', 'status']);
        });
        if (!Schema::hasTable('worship_audit_logs')) Schema::create('worship_audit_logs', function (Blueprint $t) {
            $t->id(); $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('action'); $t->string('resource_type'); $t->unsignedBigInteger('resource_id')->nullable(); $t->json('metadata')->nullable(); $t->ipAddress('ip_address')->nullable(); $t->timestamps(); $t->index(['resource_type', 'resource_id']);
        });

        $permissions = [
            'pastoral.dashboard.view','pastoral.requests.manage','pastoral.assignments.manage','pastoral.appointments.manage','pastoral.visits.manage','pastoral.followups.manage','pastoral.teams.manage','pastoral.availability.manage','pastoral.safeguarding.review','pastoral.audit.view',
            'worship.dashboard.view','worship.services.manage','worship.services.approve','worship.sermons.edit','worship.sermons.publish','worship.songs.manage','worship.setlists.manage','worship.teams.manage','worship.assignments.manage','worship.rehearsals.manage','worship.run_sheets.manage','worship.media.publish','worship.reports.view','worship.audit.view',
        ];
        foreach ($permissions as $slug) DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug)), 'updated_at' => now(), 'created_at' => now()]);
        $roles = DB::table('roles')->whereIn('slug', ['super_admin','church_admin','pastor','church_secretary','worship_coordinator','worship_leader','safeguarding_reviewer'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        foreach ($roles as $role) foreach ($permissionIds as $permission) DB::table('permission_role')->updateOrInsert(['role_id' => $role, 'permission_id' => $permission], []);
    }

    public function down(): void
    {
        foreach (['worship_audit_logs','worship_approval_requests','worship_media_assets','worship_run_sheet_items','worship_rehearsal_attendance','worship_choir_members','worship_choir_groups','worship_volunteer_availability','worship_team_members','worship_teams','worship_setlist_items','worship_setlists','worship_song_licenses','worship_songs','worship_scripture_references','worship_sermon_revisions','worship_service_occurrences','pastoral_care_audit_logs','pastoral_safeguarding_concerns','pastoral_availability','pastoral_case_status_history','pastoral_case_assignment_history','pastoral_care_team_members','pastoral_care_teams'] as $table) Schema::dropIfExists($table);
    }
};
