<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('fellowship_categories')) Schema::create('fellowship_categories', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('myanmar_name')->nullable(); $t->string('code')->unique(); $t->text('description')->nullable();
            $t->string('icon')->nullable(); $t->string('color', 20)->nullable(); $t->unsignedInteger('display_order')->default(0); $t->string('status')->default('active'); $t->timestamps();
        });
        if (!Schema::hasTable('fellowship_years')) Schema::create('fellowship_years', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->date('starts_on'); $t->date('ends_on'); $t->string('status')->default('draft');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('closed_at')->nullable(); $t->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['starts_on', 'ends_on', 'status']);
        });
        if (!Schema::hasTable('fellowship_code_counters')) Schema::create('fellowship_code_counters', function (Blueprint $t) {
            $t->id(); $t->string('prefix')->unique(); $t->unsignedInteger('next_number')->default(1); $t->unsignedTinyInteger('padding')->default(6); $t->timestamps();
        });
        if (!Schema::hasTable('fellowship_annual_records')) Schema::create('fellowship_annual_records', function (Blueprint $t) {
            $t->id(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->foreignId('fellowship_year_id')->constrained('fellowship_years')->restrictOnDelete();
            $t->string('status')->default('active'); $t->date('starts_on')->nullable(); $t->date('ends_on')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->unique(['fellowship_id', 'fellowship_year_id']);
        });
        if (Schema::hasTable('fellowships')) Schema::table('fellowships', function (Blueprint $t) {
            if (!Schema::hasColumn('fellowships', 'fellowship_no')) $t->string('fellowship_no')->nullable()->unique();
            if (!Schema::hasColumn('fellowships', 'myanmar_name')) $t->string('myanmar_name')->nullable();
            if (!Schema::hasColumn('fellowships', 'code')) $t->string('code')->nullable()->unique();
            if (!Schema::hasColumn('fellowships', 'category_id')) $t->foreignId('category_id')->nullable()->constrained('fellowship_categories')->nullOnDelete();
            if (!Schema::hasColumn('fellowships', 'mission')) $t->text('mission')->nullable();
            if (!Schema::hasColumn('fellowships', 'vision')) $t->text('vision')->nullable();
            if (!Schema::hasColumn('fellowships', 'established_at')) $t->date('established_at')->nullable();
            if (!Schema::hasColumn('fellowships', 'status')) $t->string('status')->default('active');
            if (!Schema::hasColumn('fellowships', 'settings')) $t->json('settings')->nullable();
            if (!Schema::hasColumn('fellowships', 'archived_at')) $t->timestamp('archived_at')->nullable();
            if (!Schema::hasColumn('fellowships', 'created_by')) $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('fellowships', 'updated_by')) $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->index(['status', 'category_id']);
        });
        if (!Schema::hasTable('fellowship_role_definitions')) Schema::create('fellowship_role_definitions', function (Blueprint $t) {
            $t->id(); $t->foreignId('fellowship_id')->nullable()->constrained()->cascadeOnDelete(); $t->string('name'); $t->string('code'); $t->text('description')->nullable(); $t->text('responsibility')->nullable(); $t->json('allowed_permissions')->nullable(); $t->string('status')->default('active'); $t->timestamps(); $t->unique(['fellowship_id', 'code']);
        });
        if (!Schema::hasTable('fellowship_role_assignments')) Schema::create('fellowship_role_assignments', function (Blueprint $t) {
            $t->id(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->foreignId('member_id')->constrained()->cascadeOnDelete(); $t->foreignId('role_definition_id')->constrained('fellowship_role_definitions')->restrictOnDelete(); $t->foreignId('fellowship_year_id')->nullable()->constrained('fellowship_years')->nullOnDelete();
            $t->date('starts_on'); $t->date('ends_on')->nullable(); $t->string('status')->default('active'); $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete(); $t->text('notes')->nullable(); $t->timestamps(); $t->index(['fellowship_id', 'fellowship_year_id', 'status']);
        });
        if (!Schema::hasTable('fellowship_leadership_terms')) Schema::create('fellowship_leadership_terms', function (Blueprint $t) {
            $t->id(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->foreignId('member_id')->constrained()->cascadeOnDelete(); $t->string('role')->default('leader'); $t->foreignId('fellowship_year_id')->nullable()->constrained('fellowship_years')->nullOnDelete();
            $t->date('starts_on'); $t->date('ends_on')->nullable(); $t->string('status')->default('active'); $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete(); $t->text('appointment_notes')->nullable(); $t->timestamps(); $t->index(['fellowship_id', 'role', 'status']);
        });
        if (!Schema::hasTable('fellowship_schedules')) Schema::create('fellowship_schedules', function (Blueprint $t) {
            $t->id(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->foreignId('fellowship_year_id')->nullable()->constrained('fellowship_years')->nullOnDelete(); $t->string('title'); $t->string('meeting_day')->nullable(); $t->string('frequency')->default('weekly'); $t->time('starts_at')->nullable(); $t->time('ends_at')->nullable(); $t->string('timezone')->default('Asia/Yangon'); $t->string('venue')->nullable(); $t->foreignId('meeting_leader_id')->nullable()->constrained('members')->nullOnDelete(); $t->string('recurrence_rule')->nullable(); $t->date('starts_on')->nullable(); $t->date('ends_on')->nullable(); $t->string('status')->default('active'); $t->timestamps(); $t->index(['fellowship_id', 'status']);
        });
        if (!Schema::hasTable('fellowship_schedule_exceptions')) Schema::create('fellowship_schedule_exceptions', function (Blueprint $t) {
            $t->id(); $t->foreignId('schedule_id')->constrained('fellowship_schedules')->cascadeOnDelete(); $t->date('exception_date'); $t->string('type')->default('cancelled'); $t->date('rescheduled_date')->nullable(); $t->string('venue')->nullable(); $t->text('reason')->nullable(); $t->timestamps(); $t->unique(['schedule_id', 'exception_date']);
        });
        if (!Schema::hasTable('fellowship_meetings')) Schema::create('fellowship_meetings', function (Blueprint $t) {
            $t->id(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->foreignId('fellowship_year_id')->nullable()->constrained('fellowship_years')->nullOnDelete(); $t->foreignId('schedule_id')->nullable()->constrained('fellowship_schedules')->nullOnDelete(); $t->string('title'); $t->date('meeting_date'); $t->time('starts_at')->nullable(); $t->time('ends_at')->nullable(); $t->string('location')->nullable(); $t->foreignId('meeting_leader_id')->nullable()->constrained('members')->nullOnDelete(); $t->string('status')->default('scheduled'); $t->text('agenda')->nullable(); $t->json('agenda_sections')->nullable(); $t->timestamps(); $t->index(['fellowship_id', 'meeting_date', 'status']);
        });
        if (!Schema::hasTable('fellowship_meeting_minutes')) Schema::create('fellowship_meeting_minutes', function (Blueprint $t) {
            $t->id(); $t->foreignId('meeting_id')->constrained('fellowship_meetings')->cascadeOnDelete(); $t->string('title'); $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete(); $t->text('agenda_summary')->nullable(); $t->text('discussion_summary')->nullable(); $t->text('decisions')->nullable(); $t->string('review_status')->default('draft'); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('approved_at')->nullable(); $t->unsignedInteger('version')->default(1); $t->timestamps();
        });
        if (!Schema::hasTable('fellowship_action_items')) Schema::create('fellowship_action_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('minutes_id')->constrained('fellowship_meeting_minutes')->cascadeOnDelete(); $t->string('title'); $t->text('description')->nullable(); $t->foreignId('assigned_member_id')->nullable()->constrained('members')->nullOnDelete(); $t->date('due_date')->nullable(); $t->string('status')->default('open'); $t->timestamps();
        });
        if (!Schema::hasTable('fellowship_activities')) Schema::create('fellowship_activities', function (Blueprint $t) {
            $t->id(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->foreignId('fellowship_year_id')->nullable()->constrained('fellowship_years')->nullOnDelete(); $t->string('title'); $t->text('description')->nullable(); $t->string('category')->default('custom'); $t->date('starts_on'); $t->date('ends_on')->nullable(); $t->time('starts_at')->nullable(); $t->time('ends_at')->nullable(); $t->string('location')->nullable(); $t->foreignId('organizer_id')->nullable()->constrained('members')->nullOnDelete(); $t->unsignedInteger('expected_participants')->nullable(); $t->string('status')->default('draft'); $t->string('visibility')->default('private'); $t->string('cover_url')->nullable(); $t->timestamps(); $t->index(['fellowship_id', 'starts_on', 'status']);
        });
        if (!Schema::hasTable('fellowship_activity_participants')) Schema::create('fellowship_activity_participants', function (Blueprint $t) {
            $t->id(); $t->foreignId('activity_id')->constrained('fellowship_activities')->cascadeOnDelete(); $t->foreignId('member_id')->constrained()->cascadeOnDelete(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->string('participation_role')->default('participant'); $t->timestamp('registered_at')->useCurrent(); $t->string('status')->default('registered'); $t->timestamps(); $t->unique(['activity_id', 'member_id']);
        });
        if (!Schema::hasTable('fellowship_budget_plans')) Schema::create('fellowship_budget_plans', function (Blueprint $t) {
            $t->id(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->foreignId('fellowship_year_id')->constrained('fellowship_years')->restrictOnDelete(); $t->string('name'); $t->decimal('planned_income', 15, 2)->default(0); $t->decimal('planned_expenses', 15, 2)->default(0); $t->string('currency', 3)->default('MMK'); $t->string('approval_status')->default('draft'); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->unique(['fellowship_id', 'fellowship_year_id']);
        });
        if (!Schema::hasTable('fellowship_budget_entries')) Schema::create('fellowship_budget_entries', function (Blueprint $t) {
            $t->id(); $t->foreignId('budget_plan_id')->constrained('fellowship_budget_plans')->cascadeOnDelete(); $t->string('type'); $t->string('category'); $t->decimal('amount', 15, 2); $t->text('description')->nullable(); $t->string('receipt_path')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('fellowship_reports')) Schema::create('fellowship_reports', function (Blueprint $t) {
            $t->id(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->foreignId('fellowship_year_id')->nullable()->constrained('fellowship_years')->nullOnDelete(); $t->string('title'); $t->string('report_type')->default('monthly'); $t->string('reporting_period')->nullable(); $t->text('summary')->nullable(); $t->text('achievements')->nullable(); $t->text('challenges')->nullable(); $t->text('recommendations')->nullable(); $t->string('status')->default('draft'); $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete(); $t->text('review_comments')->nullable(); $t->timestamp('submitted_at')->nullable(); $t->timestamp('approved_at')->nullable(); $t->unsignedInteger('version')->default(1); $t->timestamps(); $t->index(['fellowship_id', 'fellowship_year_id', 'status']);
        });
        if (!Schema::hasTable('fellowship_transfers')) Schema::create('fellowship_transfers', function (Blueprint $t) {
            $t->id(); $t->foreignId('member_id')->constrained()->cascadeOnDelete(); $t->foreignId('source_fellowship_id')->nullable()->constrained('fellowships')->nullOnDelete(); $t->foreignId('destination_fellowship_id')->constrained('fellowships')->cascadeOnDelete(); $t->foreignId('source_year_id')->nullable()->constrained('fellowship_years')->nullOnDelete(); $t->foreignId('destination_year_id')->nullable()->constrained('fellowship_years')->nullOnDelete(); $t->date('effective_date'); $t->text('reason')->nullable(); $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $t->string('status')->default('draft'); $t->timestamps(); $t->index(['member_id', 'status']);
        });
        if (!Schema::hasTable('fellowship_status_histories')) Schema::create('fellowship_status_histories', function (Blueprint $t) {
            $t->id(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->string('from_status')->nullable(); $t->string('to_status'); $t->date('effective_date'); $t->text('reason')->nullable(); $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('fellowship_history')) Schema::create('fellowship_history', function (Blueprint $t) {
            $t->id(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->string('event_type'); $t->string('title'); $t->text('description')->nullable(); $t->date('effective_date')->nullable(); $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $t->unsignedBigInteger('related_resource_id')->nullable(); $t->string('related_resource_type')->nullable(); $t->json('metadata')->nullable(); $t->timestamps(); $t->index(['fellowship_id', 'effective_date']);
        });
        if (!Schema::hasTable('fellowship_documents')) Schema::create('fellowship_documents', function (Blueprint $t) {
            $t->id(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->foreignId('fellowship_year_id')->nullable()->constrained('fellowship_years')->nullOnDelete(); $t->string('title'); $t->string('document_type'); $t->date('document_date')->nullable(); $t->string('file_name'); $t->string('storage_path'); $t->string('verification_status')->default('unverified'); $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); $t->text('notes')->nullable(); $t->timestamp('archived_at')->nullable(); $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['fellowship_documents','fellowship_history','fellowship_status_histories','fellowship_transfers','fellowship_reports','fellowship_budget_entries','fellowship_budget_plans','fellowship_activity_participants','fellowship_activities','fellowship_action_items','fellowship_meeting_minutes','fellowship_meetings','fellowship_schedule_exceptions','fellowship_schedules','fellowship_leadership_terms','fellowship_role_assignments','fellowship_role_definitions','fellowship_annual_records','fellowship_code_counters','fellowship_years','fellowship_categories'] as $table) Schema::dropIfExists($table);
    }
};
