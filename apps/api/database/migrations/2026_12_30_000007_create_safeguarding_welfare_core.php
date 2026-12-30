<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('safeguarding_guardian_authorizations')) Schema::create('safeguarding_guardian_authorizations', function (Blueprint $t) {
            $t->id(); $t->foreignId('child_member_id')->constrained('members')->cascadeOnDelete(); $t->foreignId('guardian_member_id')->nullable()->constrained('members')->nullOnDelete(); $t->string('guardian_name'); $t->string('guardian_phone')->nullable(); $t->string('authorization_type')->default('pickup'); $t->dateTime('starts_at')->nullable(); $t->dateTime('ends_at')->nullable(); $t->string('status')->default('pending'); $t->text('notes')->nullable(); $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('verified_at')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['child_member_id', 'status', 'ends_at']);
        });
        if (!Schema::hasTable('safeguarding_incident_reports')) Schema::create('safeguarding_incident_reports', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('child_member_id')->nullable()->constrained('members')->nullOnDelete(); $t->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete(); $t->string('category'); $t->string('severity')->default('medium'); $t->text('summary'); $t->timestamp('occurred_at')->nullable(); $t->string('status')->default('submitted'); $t->timestamps(); $t->index(['status', 'severity', 'created_at']);
        });
        if (!Schema::hasTable('safeguarding_cases')) Schema::create('safeguarding_cases', function (Blueprint $t) {
            $t->id(); $t->string('case_number')->unique(); $t->foreignId('incident_id')->nullable()->constrained('safeguarding_incident_reports')->nullOnDelete(); $t->string('sensitivity')->default('restricted'); $t->string('status')->default('open'); $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('closed_at')->nullable(); $t->timestamps(); $t->index(['status', 'assigned_to']);
        });
        if (!Schema::hasTable('safeguarding_training_records')) Schema::create('safeguarding_training_records', function (Blueprint $t) {
            $t->id(); $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete(); $t->string('person_name')->nullable(); $t->string('training_type'); $t->date('completed_on')->nullable(); $t->date('expires_on')->nullable(); $t->string('status')->default('pending'); $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['status', 'expires_on']);
        });
        if (!Schema::hasTable('safeguarding_screening_reviews')) Schema::create('safeguarding_screening_reviews', function (Blueprint $t) {
            $t->id(); $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete(); $t->string('person_name')->nullable(); $t->string('review_type'); $t->string('status')->default('pending'); $t->date('reviewed_on')->nullable(); $t->date('next_review_on')->nullable(); $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $t->text('private_notes')->nullable(); $t->timestamps(); $t->index(['status', 'next_review_on']);
        });
        if (!Schema::hasTable('safety_inspections')) Schema::create('safety_inspections', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('facility_id')->nullable()->constrained('facilities')->nullOnDelete(); $t->string('title'); $t->date('inspected_on'); $t->string('status')->default('open'); $t->text('findings')->nullable(); $t->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['status', 'inspected_on']);
        });
        if (!Schema::hasTable('welfare_requests')) Schema::create('welfare_requests', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('requester_member_id')->nullable()->constrained('members')->nullOnDelete(); $t->foreignId('family_id')->nullable()->constrained('families')->nullOnDelete(); $t->string('category'); $t->string('urgency')->default('normal'); $t->text('summary'); $t->decimal('requested_amount', 18, 2)->nullable(); $t->char('currency', 3)->default('MMK'); $t->boolean('consent_given')->default(false); $t->string('status')->default('submitted'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['status', 'urgency', 'category']);
        });
        if (!Schema::hasTable('welfare_cases')) Schema::create('welfare_cases', function (Blueprint $t) {
            $t->id(); $t->string('case_number')->unique(); $t->foreignId('request_id')->constrained('welfare_requests')->cascadeOnDelete(); $t->string('status')->default('open'); $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('closed_at')->nullable(); $t->timestamps(); $t->index(['status', 'assigned_to']);
        });
        if (!Schema::hasTable('welfare_case_notes')) Schema::create('welfare_case_notes', function (Blueprint $t) {
            $t->id(); $t->foreignId('case_id')->constrained('welfare_cases')->cascadeOnDelete(); $t->text('note'); $t->string('visibility')->default('case_team'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('welfare_approval_requests')) Schema::create('welfare_approval_requests', function (Blueprint $t) {
            $t->id(); $t->foreignId('request_id')->constrained('welfare_requests')->cascadeOnDelete(); $t->string('decision')->default('pending'); $t->text('comments')->nullable(); $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('reviewed_at')->nullable(); $t->timestamps(); $t->index(['request_id', 'decision']);
        });
        if (!Schema::hasTable('welfare_fulfillments')) Schema::create('welfare_fulfillments', function (Blueprint $t) {
            $t->id(); $t->foreignId('request_id')->constrained('welfare_requests')->cascadeOnDelete(); $t->string('fulfillment_type'); $t->decimal('amount', 18, 2)->nullable(); $t->char('currency', 3)->default('MMK'); $t->foreignId('inventory_item_id')->nullable()->constrained('inventory_items')->nullOnDelete(); $t->string('status')->default('pending'); $t->foreignId('fulfilled_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('fulfilled_at')->nullable(); $t->string('reference')->unique(); $t->timestamps();
        });
        if (!Schema::hasTable('welfare_visit_schedules')) Schema::create('welfare_visit_schedules', function (Blueprint $t) {
            $t->id(); $t->foreignId('request_id')->constrained('welfare_requests')->cascadeOnDelete(); $t->timestamp('scheduled_for'); $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->string('status')->default('scheduled'); $t->text('notes')->nullable(); $t->timestamps(); $t->index(['scheduled_for', 'status']);
        });
        if (!Schema::hasTable('welfare_follow_up_tasks')) Schema::create('welfare_follow_up_tasks', function (Blueprint $t) {
            $t->id(); $t->foreignId('request_id')->constrained('welfare_requests')->cascadeOnDelete(); $t->string('title'); $t->date('due_on')->nullable(); $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->string('status')->default('open'); $t->text('notes')->nullable(); $t->timestamps(); $t->index(['status', 'due_on']);
        });

        $permissions = [
            'safeguarding.dashboard.view', 'safeguarding.manage', 'safeguarding.incidents.view', 'safeguarding.incidents.create', 'safeguarding.cases.view', 'safeguarding.cases.manage', 'safeguarding.pickup.manage', 'safeguarding.training.manage', 'safeguarding.safety.manage',
            'welfare.dashboard.view', 'welfare.requests.view', 'welfare.requests.create', 'welfare.cases.view', 'welfare.cases.manage', 'welfare.approve', 'welfare.fulfill', 'welfare.reports.view', 'welfare.settings.manage',
        ];
        foreach ($permissions as $slug) {
            DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug)), 'created_at' => now(), 'updated_at' => now()]);
        }
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        $adminRoleIds = DB::table('roles')->whereIn('slug', ['super_admin', 'church_admin', 'pastor', 'church_secretary'])->pluck('id');
        foreach ($adminRoleIds as $roleId) foreach ($permissionIds as $permissionId) DB::table('permission_role')->updateOrInsert(['permission_id' => $permissionId, 'role_id' => $roleId]);
    }

    public function down(): void
    {
        foreach (['welfare_follow_up_tasks', 'welfare_visit_schedules', 'welfare_fulfillments', 'welfare_approval_requests', 'welfare_case_notes', 'welfare_cases', 'welfare_requests', 'safety_inspections', 'safeguarding_screening_reviews', 'safeguarding_training_records', 'safeguarding_cases', 'safeguarding_incident_reports', 'safeguarding_guardian_authorizations'] as $table) Schema::dropIfExists($table);
    }
};
