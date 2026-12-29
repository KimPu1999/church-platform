<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('mission_locations')) Schema::create('mission_locations', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('region')->nullable(); $t->string('country')->default('Myanmar'); $t->text('general_description')->nullable(); $t->string('status')->default('active'); $t->timestamps();
            $t->index(['country', 'status']);
        });
        if (!Schema::hasTable('mission_partners')) Schema::create('mission_partners', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('partner_type')->default('church'); $t->text('description')->nullable(); $t->string('contact_reference')->nullable(); $t->string('status')->default('active'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('missionaries')) Schema::create('missionaries', function (Blueprint $t) {
            $t->id(); $t->string('missionary_number')->unique(); $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete(); $t->string('display_name'); $t->string('mission_role')->default('missionary'); $t->string('sending_church')->nullable(); $t->foreignId('mission_location_id')->nullable()->constrained('mission_locations')->nullOnDelete(); $t->date('starts_on')->nullable(); $t->date('ends_on')->nullable(); $t->string('assignment_status')->default('pending_review'); $t->string('preferred_language')->nullable(); $t->text('private_contact_reference')->nullable(); $t->boolean('public_profile_allowed')->default(false); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
            $t->index(['assignment_status', 'mission_location_id']);
        });
        if (!Schema::hasTable('mission_projects')) Schema::create('mission_projects', function (Blueprint $t) {
            $t->id(); $t->string('project_code')->unique(); $t->string('name'); $t->string('slug')->unique(); $t->text('description')->nullable(); $t->text('objectives')->nullable(); $t->string('project_type'); $t->foreignId('mission_location_id')->nullable()->constrained('mission_locations')->nullOnDelete(); $t->foreignId('project_leader_id')->nullable()->constrained('members')->nullOnDelete(); $t->foreignId('finance_year_id')->nullable()->constrained('finance_years')->nullOnDelete(); $t->foreignId('fund_id')->nullable()->constrained('finance_funds')->nullOnDelete(); $t->decimal('planned_budget', 18, 2)->default(0); $t->decimal('approved_budget', 18, 2)->nullable(); $t->date('starts_on')->nullable(); $t->date('ends_on')->nullable(); $t->string('status')->default('draft'); $t->boolean('public_allowed')->default(false); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
            $t->index(['status', 'project_type', 'mission_location_id']);
        });
        if (!Schema::hasTable('mission_project_missionaries')) Schema::create('mission_project_missionaries', function (Blueprint $t) {
            $t->id(); $t->foreignId('project_id')->constrained('mission_projects')->cascadeOnDelete(); $t->foreignId('missionary_id')->constrained('missionaries')->cascadeOnDelete(); $t->string('assignment_role')->nullable(); $t->date('assigned_on')->nullable(); $t->date('ended_on')->nullable(); $t->string('status')->default('active'); $t->timestamps(); $t->unique(['project_id', 'missionary_id']);
        });
        if (!Schema::hasTable('mission_outreach_programs')) Schema::create('mission_outreach_programs', function (Blueprint $t) {
            $t->id(); $t->string('program_code')->unique(); $t->string('name'); $t->text('description')->nullable(); $t->string('program_type')->default('evangelism'); $t->foreignId('project_id')->nullable()->constrained('mission_projects')->nullOnDelete(); $t->foreignId('mission_location_id')->nullable()->constrained('mission_locations')->nullOnDelete(); $t->date('starts_on')->nullable(); $t->date('ends_on')->nullable(); $t->string('status')->default('draft'); $t->boolean('public_allowed')->default(false); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('mission_outreach_activities')) Schema::create('mission_outreach_activities', function (Blueprint $t) {
            $t->id(); $t->string('activity_reference')->unique(); $t->foreignId('program_id')->nullable()->constrained('mission_outreach_programs')->nullOnDelete(); $t->foreignId('project_id')->nullable()->constrained('mission_projects')->nullOnDelete(); $t->date('activity_date'); $t->string('activity_type'); $t->unsignedInteger('participant_count')->default(0); $t->unsignedInteger('aggregate_reach')->default(0); $t->text('planned_outputs')->nullable(); $t->text('actual_outputs')->nullable(); $t->text('challenges')->nullable(); $t->text('next_actions')->nullable(); $t->string('review_status')->default('draft'); $t->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
            $t->index(['activity_date', 'review_status']);
        });
        if (!Schema::hasTable('mission_trips')) Schema::create('mission_trips', function (Blueprint $t) {
            $t->id(); $t->string('trip_code')->unique(); $t->string('name'); $t->foreignId('project_id')->nullable()->constrained('mission_projects')->nullOnDelete(); $t->foreignId('mission_location_id')->nullable()->constrained('mission_locations')->nullOnDelete(); $t->foreignId('leader_id')->nullable()->constrained('members')->nullOnDelete(); $t->date('departure_date'); $t->date('return_date')->nullable(); $t->unsignedInteger('team_size')->default(0); $t->decimal('approved_budget', 18, 2)->default(0); $t->string('status')->default('draft'); $t->text('safety_notes')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
            $t->index(['departure_date', 'status']);
        });
        if (!Schema::hasTable('mission_trip_members')) Schema::create('mission_trip_members', function (Blueprint $t) {
            $t->id(); $t->foreignId('trip_id')->constrained('mission_trips')->cascadeOnDelete(); $t->foreignId('member_id')->constrained('members')->cascadeOnDelete(); $t->string('role')->default('participant'); $t->string('confirmation_status')->default('pending'); $t->string('status')->default('active'); $t->timestamps(); $t->unique(['trip_id', 'member_id']);
        });
        if (!Schema::hasTable('mission_trip_itineraries')) Schema::create('mission_trip_itineraries', function (Blueprint $t) {
            $t->id(); $t->foreignId('trip_id')->constrained('mission_trips')->cascadeOnDelete(); $t->unsignedInteger('sequence')->default(1); $t->date('itinerary_date'); $t->string('title'); $t->text('description')->nullable(); $t->string('general_location')->nullable(); $t->timestamps(); $t->unique(['trip_id', 'sequence']);
        });
        if (!Schema::hasTable('mission_charity_programs')) Schema::create('mission_charity_programs', function (Blueprint $t) {
            $t->id(); $t->string('program_code')->unique(); $t->string('name'); $t->text('description')->nullable(); $t->foreignId('project_id')->nullable()->constrained('mission_projects')->nullOnDelete(); $t->string('assistance_type'); $t->string('status')->default('draft'); $t->unsignedInteger('target_households')->default(0); $t->unsignedInteger('served_households')->default(0); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('mission_assistance_requests')) Schema::create('mission_assistance_requests', function (Blueprint $t) {
            $t->id(); $t->string('request_reference')->unique(); $t->foreignId('charity_program_id')->nullable()->constrained('mission_charity_programs')->nullOnDelete(); $t->string('beneficiary_reference'); $t->string('assistance_type'); $t->string('urgency')->default('normal'); $t->text('need_summary')->nullable(); $t->string('status')->default('submitted'); $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('reviewed_at')->nullable(); $t->timestamps(); $t->index(['status', 'urgency']);
        });
        if (!Schema::hasTable('mission_relief_inventory_items')) Schema::create('mission_relief_inventory_items', function (Blueprint $t) {
            $t->id(); $t->string('item_code')->unique(); $t->string('name'); $t->string('unit')->default('item'); $t->decimal('quantity_on_hand', 18, 2)->default(0); $t->decimal('reorder_level', 18, 2)->default(0); $t->string('status')->default('active'); $t->timestamps(); $t->index(['status', 'quantity_on_hand']);
        });
        if (!Schema::hasTable('mission_relief_distributions')) Schema::create('mission_relief_distributions', function (Blueprint $t) {
            $t->id(); $t->string('distribution_reference')->unique(); $t->foreignId('project_id')->nullable()->constrained('mission_projects')->nullOnDelete(); $t->foreignId('charity_program_id')->nullable()->constrained('mission_charity_programs')->nullOnDelete(); $t->foreignId('inventory_item_id')->nullable()->constrained('mission_relief_inventory_items')->nullOnDelete(); $t->date('distribution_date'); $t->string('general_location')->nullable(); $t->decimal('quantity', 18, 2)->default(0); $t->unsignedInteger('households_reached')->default(0); $t->string('status')->default('planned'); $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('mission_activity_reports')) Schema::create('mission_activity_reports', function (Blueprint $t) {
            $t->id(); $t->string('activity_reference')->unique(); $t->foreignId('project_id')->nullable()->constrained('mission_projects')->nullOnDelete(); $t->foreignId('trip_id')->nullable()->constrained('mission_trips')->nullOnDelete(); $t->date('activity_date'); $t->string('activity_type'); $t->text('planned_outputs')->nullable(); $t->text('actual_outputs')->nullable(); $t->text('resources_used')->nullable(); $t->text('challenges')->nullable(); $t->text('next_actions')->nullable(); $t->string('review_status')->default('draft'); $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('mission_milestones')) Schema::create('mission_milestones', function (Blueprint $t) {
            $t->id(); $t->foreignId('project_id')->constrained('mission_projects')->cascadeOnDelete(); $t->string('title'); $t->text('description')->nullable(); $t->date('target_date')->nullable(); $t->foreignId('responsible_member_id')->nullable()->constrained('members')->nullOnDelete(); $t->text('completion_criteria')->nullable(); $t->string('status')->default('pending'); $t->timestamp('completed_at')->nullable(); $t->timestamps(); $t->index(['project_id', 'status']);
        });
        if (!Schema::hasTable('mission_follow_ups')) Schema::create('mission_follow_ups', function (Blueprint $t) {
            $t->id(); $t->string('follow_up_reference')->unique(); $t->foreignId('activity_id')->nullable()->constrained('mission_outreach_activities')->nullOnDelete(); $t->string('contact_reference'); $t->string('consent_status')->default('pending'); $t->string('consent_purpose')->nullable(); $t->string('preferred_contact_method')->nullable(); $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->date('next_contact_date')->nullable(); $t->string('status')->default('open'); $t->timestamp('consent_withdrawn_at')->nullable(); $t->timestamps();
            $t->index(['consent_status', 'status', 'next_contact_date']);
        });
        if (!Schema::hasTable('mission_documents')) Schema::create('mission_documents', function (Blueprint $t) {
            $t->id(); $t->string('document_reference')->unique(); $t->string('related_type'); $t->unsignedBigInteger('related_id'); $t->string('document_type'); $t->string('file_name'); $t->string('mime_type'); $t->unsignedBigInteger('file_size'); $t->string('storage_path'); $t->string('access_classification')->default('mission_team'); $t->string('review_status')->default('pending'); $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['related_type', 'related_id']);
        });
    }

    public function down(): void
    {
        foreach (['mission_documents','mission_follow_ups','mission_milestones','mission_activity_reports','mission_relief_distributions','mission_relief_inventory_items','mission_assistance_requests','mission_charity_programs','mission_trip_itineraries','mission_trip_members','mission_trips','mission_outreach_activities','mission_outreach_programs','mission_project_missionaries','mission_projects','missionaries','mission_partners','mission_locations'] as $table) Schema::dropIfExists($table);
    }
};
