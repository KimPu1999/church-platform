<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('membership_applications')) Schema::create('membership_applications', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique();
            $t->foreignId('applicant_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('applicant_member_id')->nullable()->constrained('members')->nullOnDelete();
            $t->string('applicant_name'); $t->string('applicant_email')->nullable();
            $t->string('membership_category')->default('new_member'); $t->string('previous_church')->nullable();
            $t->string('fellowship_preference')->nullable(); $t->string('orientation_status')->default('not_scheduled');
            $t->boolean('required_consent')->default(false); $t->string('status')->default('draft');
            $t->foreignId('assigned_reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('restricted_notes')->nullable(); $t->timestamp('submitted_at')->nullable();
            $t->timestamp('decision_at')->nullable(); $t->text('decision_reason')->nullable();
            $t->foreignId('approved_member_id')->nullable()->constrained('members')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
            $t->index(['status', 'membership_category']);
        });
        if (!Schema::hasTable('membership_application_reviews')) Schema::create('membership_application_reviews', function (Blueprint $t) {
            $t->id(); $t->foreignId('application_id')->constrained('membership_applications')->cascadeOnDelete();
            $t->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete(); $t->string('decision');
            $t->unsignedInteger('application_version')->default(1); $t->text('restricted_notes')->nullable();
            $t->timestamp('decided_at')->nullable(); $t->timestamps(); $t->index(['application_id', 'decision']);
        });
        if (!Schema::hasTable('membership_status_events')) Schema::create('membership_status_events', function (Blueprint $t) {
            $t->id(); $t->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $t->foreignId('application_id')->nullable()->constrained('membership_applications')->nullOnDelete();
            $t->string('reference')->unique(); $t->string('previous_status')->nullable(); $t->string('new_status');
            $t->date('effective_date'); $t->text('authorized_reason')->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $t->string('supporting_reference')->nullable(); $t->timestamps();
            $t->index(['member_id', 'effective_date']);
        });
        if (!Schema::hasTable('membership_transfers')) Schema::create('membership_transfers', function (Blueprint $t) {
            $t->id(); $t->foreignId('member_id')->constrained('members')->cascadeOnDelete(); $t->string('reference')->unique();
            $t->string('transfer_type'); $t->string('previous_church')->nullable(); $t->string('destination')->nullable();
            $t->string('consent_status')->default('pending'); $t->string('review_status')->default('pending'); $t->string('status')->default('draft');
            $t->date('requested_on')->nullable(); $t->date('effective_date')->nullable(); $t->text('restricted_notes')->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
            $t->index(['member_id', 'status']);
        });
        if (!Schema::hasTable('ceremony_requests')) Schema::create('ceremony_requests', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('ceremony_type');
            $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete(); $t->string('applicant_name')->nullable();
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('pastor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status')->default('submitted'); $t->date('requested_date')->nullable(); $t->timestamp('scheduled_at')->nullable();
            $t->string('location')->nullable(); $t->string('consent_status')->default('pending'); $t->text('restricted_notes')->nullable();
            $t->json('details')->nullable(); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('completed_at')->nullable(); $t->timestamps(); $t->index(['ceremony_type', 'status', 'scheduled_at']);
        });
        if (!Schema::hasTable('ceremony_checklists')) Schema::create('ceremony_checklists', function (Blueprint $t) {
            $t->id(); $t->foreignId('ceremony_request_id')->constrained('ceremony_requests')->cascadeOnDelete(); $t->string('label');
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->string('status')->default('pending');
            $t->timestamp('due_at')->nullable(); $t->timestamp('completed_at')->nullable(); $t->timestamps(); $t->index(['ceremony_request_id', 'status']);
        });
        if (!Schema::hasTable('church_certificates')) Schema::create('church_certificates', function (Blueprint $t) {
            $t->id(); $t->string('certificate_number')->unique(); $t->foreignId('ceremony_request_id')->nullable()->constrained('ceremony_requests')->nullOnDelete();
            $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete(); $t->string('certificate_type'); $t->string('status')->default('issued');
            $t->timestamp('issued_at')->nullable(); $t->timestamp('revoked_at')->nullable(); $t->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('verification_hash')->nullable()->unique(); $t->string('storage_path')->nullable(); $t->timestamps(); $t->index(['certificate_type', 'status']);
        });

        $permissions = ['membership.dashboard.view','membership.members.view','membership.members.manage','membership.applications.view','membership.applications.create','membership.applications.review','membership.approve','membership.lifecycle.manage','membership.transfers.manage','membership.ceremonies.view','membership.ceremonies.manage','membership.certificates.manage','membership.reports.view','membership.settings.manage'];
        foreach ($permissions as $slug) DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug)), 'updated_at' => now(), 'created_at' => now()]);
        $roleIds = DB::table('roles')->whereIn('slug', ['super_admin', 'church_admin', 'pastor', 'church_secretary'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        foreach ($roleIds as $roleId) foreach ($permissionIds as $permissionId) DB::table('permission_role')->updateOrInsert(['role_id' => $roleId, 'permission_id' => $permissionId], []);
    }

    public function down(): void
    {
        foreach (['church_certificates','ceremony_checklists','ceremony_requests','membership_transfers','membership_status_events','membership_application_reviews','membership_applications'] as $table) Schema::dropIfExists($table);
    }
};
