<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('document_categories')) Schema::create('document_categories', function (Blueprint $t) {
            $t->id(); $t->string('code')->unique(); $t->string('name'); $t->string('name_my')->nullable(); $t->string('default_classification')->default('staff'); $t->string('status')->default('active');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('document_versions')) Schema::create('document_versions', function (Blueprint $t) {
            $t->id(); $t->foreignId('document_id')->constrained('church_documents')->cascadeOnDelete(); $t->unsignedInteger('version_number');
            $t->string('storage_disk')->default('local'); $t->string('storage_path')->nullable(); $t->string('original_filename')->nullable(); $t->string('mime_type')->nullable(); $t->unsignedBigInteger('size_bytes')->nullable(); $t->string('content_hash', 64)->nullable();
            $t->string('status')->default('draft'); $t->text('change_summary')->nullable(); $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('approved_at')->nullable(); $t->timestamps();
            $t->unique(['document_id', 'version_number']); $t->index(['document_id', 'status']);
        });
        if (!Schema::hasTable('document_review_requests')) Schema::create('document_review_requests', function (Blueprint $t) {
            $t->id(); $t->foreignId('document_id')->constrained('church_documents')->cascadeOnDelete(); $t->foreignId('version_id')->constrained('document_versions')->cascadeOnDelete(); $t->string('status')->default('pending');
            $t->foreignId('submitted_by')->constrained('users')->cascadeOnDelete(); $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete(); $t->text('comments')->nullable(); $t->timestamp('reviewed_at')->nullable(); $t->timestamps(); $t->index(['status', 'version_id']);
        });
        if (!Schema::hasTable('document_approval_decisions')) Schema::create('document_approval_decisions', function (Blueprint $t) {
            $t->id(); $t->foreignId('review_request_id')->constrained('document_review_requests')->cascadeOnDelete(); $t->foreignId('document_id')->constrained('church_documents')->cascadeOnDelete(); $t->foreignId('version_id')->constrained('document_versions')->cascadeOnDelete();
            $t->string('decision'); $t->text('comments')->nullable(); $t->foreignId('decided_by')->constrained('users')->cascadeOnDelete(); $t->timestamp('decided_at')->useCurrent(); $t->timestamps(); $t->index(['document_id', 'decision']);
        });
        if (!Schema::hasTable('document_collections')) Schema::create('document_collections', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('name'); $t->string('name_my')->nullable(); $t->text('description')->nullable(); $t->string('classification')->default('staff'); $t->string('status')->default('active'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('document_collection_links')) Schema::create('document_collection_links', function (Blueprint $t) {
            $t->id(); $t->foreignId('collection_id')->constrained('document_collections')->cascadeOnDelete(); $t->foreignId('document_id')->constrained('church_documents')->cascadeOnDelete(); $t->timestamps(); $t->unique(['collection_id', 'document_id']);
        });
        if (!Schema::hasTable('document_access_grants')) Schema::create('document_access_grants', function (Blueprint $t) {
            $t->id(); $t->foreignId('document_id')->constrained('church_documents')->cascadeOnDelete(); $t->string('grantee_type'); $t->unsignedBigInteger('grantee_id'); $t->string('access_level')->default('view'); $t->timestamp('expires_at')->nullable(); $t->timestamp('revoked_at')->nullable(); $t->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['grantee_type', 'grantee_id']);
        });
        if (!Schema::hasTable('document_access_requests')) Schema::create('document_access_requests', function (Blueprint $t) {
            $t->id(); $t->foreignId('document_id')->constrained('church_documents')->cascadeOnDelete(); $t->foreignId('requested_by')->constrained('users')->cascadeOnDelete(); $t->string('status')->default('pending'); $t->text('reason')->nullable(); $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('reviewed_at')->nullable(); $t->timestamps(); $t->index(['document_id', 'status']);
        });
        if (!Schema::hasTable('document_retention_policies')) Schema::create('document_retention_policies', function (Blueprint $t) {
            $t->id(); $t->string('code')->unique(); $t->string('name'); $t->string('document_type')->nullable(); $t->unsignedInteger('retention_days')->nullable(); $t->string('action')->default('review'); $t->boolean('active')->default(true); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('document_retention_holds')) Schema::create('document_retention_holds', function (Blueprint $t) {
            $t->id(); $t->foreignId('document_id')->constrained('church_documents')->cascadeOnDelete(); $t->string('reason'); $t->string('status')->default('active'); $t->foreignId('placed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('released_at')->nullable(); $t->timestamps(); $t->index(['document_id', 'status']);
        });
        if (!Schema::hasTable('document_archive_records')) Schema::create('document_archive_records', function (Blueprint $t) {
            $t->id(); $t->foreignId('document_id')->constrained('church_documents')->cascadeOnDelete(); $t->string('archive_reference')->unique(); $t->string('status')->default('archived'); $t->timestamp('archived_at')->useCurrent(); $t->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete(); $t->text('notes')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('document_integrity_checks')) Schema::create('document_integrity_checks', function (Blueprint $t) {
            $t->id(); $t->foreignId('document_id')->constrained('church_documents')->cascadeOnDelete(); $t->foreignId('version_id')->constrained('document_versions')->cascadeOnDelete(); $t->string('expected_hash', 64)->nullable(); $t->string('actual_hash', 64)->nullable(); $t->string('result')->default('pending'); $t->text('failure_reason')->nullable(); $t->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('checked_at')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('document_audit_logs')) Schema::create('document_audit_logs', function (Blueprint $t) {
            $t->id(); $t->string('event_reference')->unique(); $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('document_id')->nullable()->constrained('church_documents')->nullOnDelete(); $t->foreignId('version_id')->nullable()->constrained('document_versions')->nullOnDelete(); $t->string('action'); $t->string('result')->default('success'); $t->text('redacted_summary')->nullable(); $t->ipAddress('ip_address')->nullable(); $t->timestamps(); $t->index(['document_id', 'action']);
        });
        if (!Schema::hasTable('document_templates')) Schema::create('document_templates', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('name'); $t->string('document_type'); $t->string('status')->default('active'); $t->text('body_template')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('document_template_versions')) Schema::create('document_template_versions', function (Blueprint $t) {
            $t->id(); $t->foreignId('template_id')->constrained('document_templates')->cascadeOnDelete(); $t->unsignedInteger('version_number'); $t->text('body_template'); $t->json('allowed_variables')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->unique(['template_id', 'version_number']);
        });
        if (!Schema::hasTable('document_signature_requests')) Schema::create('document_signature_requests', function (Blueprint $t) {
            $t->id(); $t->foreignId('document_id')->constrained('church_documents')->cascadeOnDelete(); $t->foreignId('version_id')->constrained('document_versions')->cascadeOnDelete(); $t->foreignId('signatory_id')->constrained('users')->cascadeOnDelete(); $t->string('status')->default('pending'); $t->timestamp('expires_at')->nullable(); $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['signatory_id', 'status']);
        });
        if (!Schema::hasTable('document_signatures')) Schema::create('document_signatures', function (Blueprint $t) {
            $t->id(); $t->foreignId('signature_request_id')->constrained('document_signature_requests')->cascadeOnDelete(); $t->foreignId('document_id')->constrained('church_documents')->cascadeOnDelete(); $t->foreignId('version_id')->constrained('document_versions')->cascadeOnDelete(); $t->foreignId('signer_id')->constrained('users')->cascadeOnDelete(); $t->string('content_hash', 64); $t->string('signature_reference')->unique(); $t->timestamp('signed_at')->useCurrent(); $t->timestamps();
        });
        if (!Schema::hasTable('official_letters')) Schema::create('official_letters', function (Blueprint $t) {
            $t->id(); $t->foreignId('document_id')->nullable()->constrained('church_documents')->nullOnDelete(); $t->string('reference')->unique(); $t->string('recipient'); $t->string('subject'); $t->text('body'); $t->string('status')->default('draft'); $t->foreignId('signatory_id')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('meeting_minutes')) Schema::create('meeting_minutes', function (Blueprint $t) {
            $t->id(); $t->foreignId('document_id')->nullable()->constrained('church_documents')->nullOnDelete(); $t->string('reference')->unique(); $t->string('meeting_title'); $t->date('meeting_date'); $t->text('agenda')->nullable(); $t->text('discussion_summary')->nullable(); $t->text('decisions')->nullable(); $t->string('status')->default('draft'); $t->foreignId('chairperson_id')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('meeting_action_items')) Schema::create('meeting_action_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('minutes_id')->constrained('meeting_minutes')->cascadeOnDelete(); $t->string('description'); $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->date('due_date')->nullable(); $t->string('status')->default('open'); $t->timestamps();
        });
        if (!Schema::hasTable('committee_resolutions')) Schema::create('committee_resolutions', function (Blueprint $t) {
            $t->id(); $t->foreignId('document_id')->nullable()->constrained('church_documents')->nullOnDelete(); $t->string('reference')->unique(); $t->string('committee_name'); $t->date('resolution_date'); $t->text('resolution_text'); $t->string('status')->default('draft'); $t->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });

        foreach ([
            ['code'=>'policy','name'=>'Church Policies'], ['code'=>'procedure','name'=>'Church Procedures'], ['code'=>'minutes','name'=>'Meeting Minutes'], ['code'=>'resolution','name'=>'Committee Resolutions'], ['code'=>'letter','name'=>'Official Letters'], ['code'=>'correspondence','name'=>'Correspondence'], ['code'=>'finance','name'=>'Finance Documents'], ['code'=>'hr','name'=>'HR Documents'], ['code'=>'membership','name'=>'Membership Documents'], ['code'=>'ministry','name'=>'Ministry Documents'], ['code'=>'education','name'=>'Education Documents'], ['code'=>'asset','name'=>'Asset & Facility Documents'],
        ] as $category) DB::table('document_categories')->updateOrInsert(['code'=>$category['code']], [...$category, 'updated_at'=>now(), 'created_at'=>now()]);
        $permissions = ['documents.view','documents.create','documents.update','documents.upload','documents.download','documents.versions.manage','documents.review','documents.approve','documents.sign','documents.access.manage','documents.access.review','documents.templates.manage','documents.archive','documents.retention.manage','documents.retention.approve','documents.reports.view','documents.export','documents.audit.view','documents.integrity.check'];
        foreach ($permissions as $slug) DB::table('permissions')->updateOrInsert(['slug'=>$slug], ['name'=>ucwords(str_replace('.', ' ', $slug)), 'updated_at'=>now(), 'created_at'=>now()]);
        $roleIds = DB::table('roles')->whereIn('slug', ['super_admin','church_admin','church_secretary','pastor','records_officer','document_reviewer'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        foreach ($roleIds as $roleId) foreach ($permissionIds as $permissionId) DB::table('permission_role')->updateOrInsert(['role_id'=>$roleId, 'permission_id'=>$permissionId], []);
        $columns = [
            'description' => fn (Blueprint $t) => $t->text('description')->nullable(), 'owner_id' => fn (Blueprint $t) => $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete(),
            'source_module' => fn (Blueprint $t) => $t->string('source_module')->nullable(), 'source_record_id' => fn (Blueprint $t) => $t->unsignedBigInteger('source_record_id')->nullable(),
            'review_due_at' => fn (Blueprint $t) => $t->timestamp('review_due_at')->nullable(), 'expires_at' => fn (Blueprint $t) => $t->timestamp('expires_at')->nullable(), 'approved_by' => fn (Blueprint $t) => $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(), 'approved_at' => fn (Blueprint $t) => $t->timestamp('approved_at')->nullable(), 'archived_at' => fn (Blueprint $t) => $t->timestamp('archived_at')->nullable(), 'retention_policy_id' => fn (Blueprint $t) => $t->foreignId('retention_policy_id')->nullable()->constrained('document_retention_policies')->nullOnDelete(),
        ];
        foreach ($columns as $name => $definition) if (!Schema::hasColumn('church_documents', $name)) Schema::table('church_documents', $definition);
        Schema::table('church_documents', function (Blueprint $t) { $t->index(['status', 'access_classification', 'expires_at']); $t->index(['source_module', 'source_record_id']); });
    }

    public function down(): void
    {
        foreach (['committee_resolutions','meeting_action_items','meeting_minutes','official_letters','document_signatures','document_signature_requests','document_template_versions','document_templates','document_audit_logs','document_integrity_checks','document_archive_records','document_retention_holds','document_retention_policies','document_access_requests','document_access_grants','document_collection_links','document_collections','document_approval_decisions','document_review_requests','document_versions','document_categories'] as $table) Schema::dropIfExists($table);
    }
};
