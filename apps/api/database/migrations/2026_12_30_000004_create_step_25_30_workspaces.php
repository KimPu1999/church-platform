<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('church_staff')) Schema::create('church_staff', function (Blueprint $t) {
            $t->id(); $t->string('employee_no')->unique(); $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $t->string('full_name'); $t->string('role_title'); $t->string('employment_status')->default('active');
            $t->date('started_on')->nullable(); $t->date('ended_on')->nullable(); $t->string('supervisor_name')->nullable(); $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['employment_status', 'role_title']);
        });
        if (!Schema::hasTable('crm_visitors')) Schema::create('crm_visitors', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('full_name'); $t->string('phone')->nullable(); $t->string('email')->nullable();
            $t->date('visited_on')->nullable(); $t->string('source')->nullable(); $t->string('consent_status')->default('pending'); $t->string('status')->default('new');
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->text('notes')->nullable(); $t->timestamps(); $t->index(['status', 'visited_on']);
        });
        if (!Schema::hasTable('crm_follow_ups')) Schema::create('crm_follow_ups', function (Blueprint $t) {
            $t->id(); $t->foreignId('visitor_id')->constrained('crm_visitors')->cascadeOnDelete(); $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->string('follow_up_type')->default('call'); $t->date('due_on')->nullable(); $t->string('status')->default('open'); $t->text('notes')->nullable(); $t->timestamp('completed_at')->nullable(); $t->timestamps(); $t->index(['status', 'due_on']);
        });
        if (!Schema::hasTable('church_documents')) Schema::create('church_documents', function (Blueprint $t) {
            $t->id(); $t->string('document_code')->unique(); $t->string('title'); $t->string('category')->default('general'); $t->string('document_type')->default('record');
            $t->unsignedSmallInteger('record_year')->nullable(); $t->string('status')->default('draft'); $t->string('access_classification')->default('staff'); $t->string('storage_path')->nullable(); $t->text('summary')->nullable();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['category', 'status', 'record_year']);
        });
        if (!Schema::hasTable('worship_services')) Schema::create('worship_services', function (Blueprint $t) {
            $t->id(); $t->string('service_code')->unique(); $t->string('title'); $t->date('service_date'); $t->time('starts_at')->nullable(); $t->time('ends_at')->nullable();
            $t->string('location')->nullable(); $t->string('service_type')->default('sunday'); $t->string('status')->default('draft'); $t->string('preacher_name')->nullable(); $t->string('theme')->nullable(); $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['service_date', 'status']);
        });
        if (!Schema::hasTable('worship_sermon_plans')) Schema::create('worship_sermon_plans', function (Blueprint $t) {
            $t->id(); $t->foreignId('service_id')->constrained('worship_services')->cascadeOnDelete(); $t->string('title'); $t->string('scripture_reference')->nullable(); $t->text('outline')->nullable(); $t->string('status')->default('draft'); $t->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->unique('service_id');
        });
    }

    public function down(): void
    {
        foreach (['worship_sermon_plans', 'worship_services', 'church_documents', 'crm_follow_ups', 'crm_visitors', 'church_staff'] as $table) Schema::dropIfExists($table);
    }
};
