<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('governance_bodies')) Schema::create('governance_bodies', function (Blueprint $t) {
            $t->id(); $t->string('body_code')->unique(); $t->string('name'); $t->string('body_type')->default('committee'); $t->text('description')->nullable(); $t->foreignId('parent_body_id')->nullable()->constrained('governance_bodies')->nullOnDelete(); $t->date('established_on')->nullable(); $t->string('status')->default('active'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['body_type', 'status']);
        });
        if (!Schema::hasTable('governance_body_members')) Schema::create('governance_body_members', function (Blueprint $t) {
            $t->id(); $t->foreignId('body_id')->constrained('governance_bodies')->cascadeOnDelete(); $t->foreignId('member_id')->constrained('members')->cascadeOnDelete(); $t->string('position')->default('member'); $t->date('appointed_on')->nullable(); $t->date('term_start')->nullable(); $t->date('term_end')->nullable(); $t->string('appointment_method')->nullable(); $t->boolean('voting_eligible')->default(true); $t->string('status')->default('active'); $t->text('notes')->nullable(); $t->timestamps(); $t->index(['body_id', 'status']);
        });
        if (!Schema::hasTable('governance_terms')) Schema::create('governance_terms', function (Blueprint $t) {
            $t->id(); $t->foreignId('member_id')->constrained('members')->cascadeOnDelete(); $t->foreignId('body_id')->nullable()->constrained('governance_bodies')->nullOnDelete(); $t->string('term_type')->default('board'); $t->string('position')->default('member'); $t->date('starts_on'); $t->date('ends_on')->nullable(); $t->string('status')->default('active'); $t->text('responsibilities')->nullable(); $t->timestamps(); $t->index(['term_type', 'status', 'ends_on']);
        });
        if (!Schema::hasTable('governance_documents')) Schema::create('governance_documents', function (Blueprint $t) {
            $t->id(); $t->string('document_code')->unique(); $t->string('title'); $t->string('document_type'); $t->string('version')->default('1.0'); $t->text('summary')->nullable(); $t->string('storage_path')->nullable(); $t->string('access_classification')->default('governance_team'); $t->date('effective_on')->nullable(); $t->date('review_due_on')->nullable(); $t->string('status')->default('draft'); $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['document_type', 'status', 'review_due_on']);
        });
        if (!Schema::hasTable('governance_policy_reviews')) Schema::create('governance_policy_reviews', function (Blueprint $t) {
            $t->id(); $t->foreignId('document_id')->constrained('governance_documents')->cascadeOnDelete(); $t->date('review_date'); $t->string('decision')->default('pending'); $t->text('comments')->nullable(); $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('governance_meetings')) Schema::create('governance_meetings', function (Blueprint $t) {
            $t->id(); $t->string('meeting_code')->unique(); $t->foreignId('body_id')->nullable()->constrained('governance_bodies')->nullOnDelete(); $t->string('meeting_type')->default('board'); $t->string('title'); $t->timestamp('starts_at'); $t->timestamp('ends_at')->nullable(); $t->string('location')->nullable(); $t->string('status')->default('scheduled'); $t->unsignedInteger('quorum_required')->default(0); $t->unsignedInteger('quorum_present')->default(0); $t->boolean('quorum_met')->default(false); $t->text('confidential_notes')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['starts_at', 'status', 'meeting_type']);
        });
        if (!Schema::hasTable('governance_meeting_attendees')) Schema::create('governance_meeting_attendees', function (Blueprint $t) {
            $t->id(); $t->foreignId('meeting_id')->constrained('governance_meetings')->cascadeOnDelete(); $t->foreignId('member_id')->constrained('members')->cascadeOnDelete(); $t->string('attendance_status')->default('invited'); $t->timestamp('checked_in_at')->nullable(); $t->text('absence_reason')->nullable(); $t->timestamps(); $t->unique(['meeting_id', 'member_id']);
        });
        if (!Schema::hasTable('governance_agendas')) Schema::create('governance_agendas', function (Blueprint $t) {
            $t->id(); $t->foreignId('meeting_id')->constrained('governance_meetings')->cascadeOnDelete(); $t->unsignedInteger('sequence')->default(1); $t->string('title'); $t->text('description')->nullable(); $t->string('item_type')->default('discussion'); $t->string('status')->default('planned'); $t->timestamps(); $t->unique(['meeting_id', 'sequence']);
        });
        if (!Schema::hasTable('governance_motions')) Schema::create('governance_motions', function (Blueprint $t) {
            $t->id(); $t->string('motion_code')->unique(); $t->foreignId('meeting_id')->nullable()->constrained('governance_meetings')->nullOnDelete(); $t->foreignId('agenda_id')->nullable()->constrained('governance_agendas')->nullOnDelete(); $t->foreignId('moved_by')->nullable()->constrained('members')->nullOnDelete(); $t->foreignId('seconded_by')->nullable()->constrained('members')->nullOnDelete(); $t->text('motion_text'); $t->string('status')->default('submitted'); $t->unsignedInteger('votes_for')->default(0); $t->unsignedInteger('votes_against')->default(0); $t->unsignedInteger('abstentions')->default(0); $t->timestamps(); $t->index(['status', 'meeting_id']);
        });
        if (!Schema::hasTable('governance_resolutions')) Schema::create('governance_resolutions', function (Blueprint $t) {
            $t->id(); $t->string('resolution_code')->unique(); $t->foreignId('meeting_id')->nullable()->constrained('governance_meetings')->nullOnDelete(); $t->foreignId('motion_id')->nullable()->constrained('governance_motions')->nullOnDelete(); $t->string('title'); $t->text('resolution_text'); $t->string('status')->default('draft'); $t->date('approved_on')->nullable(); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['status', 'approved_on']);
        });
        if (!Schema::hasTable('governance_minutes')) Schema::create('governance_minutes', function (Blueprint $t) {
            $t->id(); $t->foreignId('meeting_id')->unique()->constrained('governance_meetings')->cascadeOnDelete(); $t->longText('minutes_text')->nullable(); $t->string('status')->default('draft'); $t->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('approved_at')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('governance_action_items')) Schema::create('governance_action_items', function (Blueprint $t) {
            $t->id(); $t->string('action_code')->unique(); $t->foreignId('meeting_id')->nullable()->constrained('governance_meetings')->nullOnDelete(); $t->foreignId('resolution_id')->nullable()->constrained('governance_resolutions')->nullOnDelete(); $t->string('title'); $t->text('description')->nullable(); $t->foreignId('assigned_to')->nullable()->constrained('members')->nullOnDelete(); $t->date('due_on')->nullable(); $t->string('status')->default('open'); $t->text('completion_notes')->nullable(); $t->timestamp('completed_at')->nullable(); $t->timestamps(); $t->index(['status', 'due_on']);
        });
        if (!Schema::hasTable('governance_elections')) Schema::create('governance_elections', function (Blueprint $t) {
            $t->id(); $t->string('election_code')->unique(); $t->foreignId('body_id')->nullable()->constrained('governance_bodies')->nullOnDelete(); $t->string('title'); $t->date('opens_on'); $t->date('closes_on'); $t->string('status')->default('draft'); $t->boolean('secret_ballot')->default(true); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['status', 'opens_on', 'closes_on']);
        });
        if (!Schema::hasTable('governance_nominations')) Schema::create('governance_nominations', function (Blueprint $t) {
            $t->id(); $t->foreignId('election_id')->constrained('governance_elections')->cascadeOnDelete(); $t->foreignId('candidate_id')->constrained('members')->cascadeOnDelete(); $t->string('position'); $t->string('status')->default('nominated'); $t->text('consent_notes')->nullable(); $t->timestamps(); $t->unique(['election_id', 'candidate_id', 'position']);
        });
        if (!Schema::hasTable('governance_conflicts')) Schema::create('governance_conflicts', function (Blueprint $t) {
            $t->id(); $t->foreignId('member_id')->constrained('members')->cascadeOnDelete(); $t->foreignId('meeting_id')->nullable()->constrained('governance_meetings')->nullOnDelete(); $t->foreignId('project_id')->nullable()->constrained('mission_projects')->nullOnDelete(); $t->text('declaration'); $t->string('status')->default('declared'); $t->timestamp('declared_at'); $t->timestamps();
        });
        if (!Schema::hasTable('governance_signoffs')) Schema::create('governance_signoffs', function (Blueprint $t) {
            $t->id(); $t->string('resource_type'); $t->unsignedBigInteger('resource_id'); $t->foreignId('member_id')->constrained('members')->cascadeOnDelete(); $t->string('decision')->default('pending'); $t->text('comments')->nullable(); $t->timestamp('signed_at')->nullable(); $t->timestamps(); $t->index(['resource_type', 'resource_id']);
        });
    }

    public function down(): void
    {
        foreach (['governance_signoffs','governance_conflicts','governance_nominations','governance_elections','governance_action_items','governance_minutes','governance_resolutions','governance_motions','governance_agendas','governance_meeting_attendees','governance_meetings','governance_policy_reviews','governance_documents','governance_terms','governance_body_members','governance_bodies'] as $table) Schema::dropIfExists($table);
    }
};
