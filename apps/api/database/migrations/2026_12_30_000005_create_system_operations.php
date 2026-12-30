<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('system_health_checks')) Schema::create('system_health_checks', function (Blueprint $t) {
            $t->id(); $t->string('service'); $t->string('status'); $t->json('details')->nullable(); $t->timestamp('checked_at'); $t->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['service', 'checked_at']);
        });
        if (!Schema::hasTable('backup_schedules')) Schema::create('backup_schedules', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('backup_type')->default('postgres'); $t->string('frequency')->default('daily'); $t->string('destination_class')->default('private'); $t->unsignedInteger('retention_days')->default(30); $t->boolean('active')->default(true); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('backup_runs')) Schema::create('backup_runs', function (Blueprint $t) {
            $t->id(); $t->string('backup_type')->default('postgres'); $t->string('status')->default('queued'); $t->string('storage_class')->default('private'); $t->string('relative_path')->nullable(); $t->unsignedBigInteger('size_bytes')->nullable(); $t->string('sha256')->nullable(); $t->timestamp('started_at')->nullable(); $t->timestamp('completed_at')->nullable(); $t->text('error_message')->nullable(); $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['backup_type', 'status', 'created_at']);
        });
        if (!Schema::hasTable('backup_verifications')) Schema::create('backup_verifications', function (Blueprint $t) {
            $t->id(); $t->foreignId('backup_run_id')->constrained('backup_runs')->cascadeOnDelete(); $t->string('status'); $t->json('details')->nullable(); $t->timestamp('verified_at'); $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('security_alerts')) Schema::create('security_alerts', function (Blueprint $t) {
            $t->id(); $t->string('alert_code')->unique(); $t->string('title'); $t->string('severity')->default('medium'); $t->string('status')->default('open'); $t->text('description')->nullable(); $t->timestamp('resolved_at')->nullable(); $t->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['status', 'severity']);
        });
        if (!Schema::hasTable('security_incidents')) Schema::create('security_incidents', function (Blueprint $t) {
            $t->id(); $t->string('incident_reference')->unique(); $t->string('title'); $t->string('severity')->default('medium'); $t->string('status')->default('open'); $t->text('description'); $t->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('closed_at')->nullable(); $t->timestamps(); $t->index(['status', 'severity']);
        });
        if (!Schema::hasTable('deployment_runs')) Schema::create('deployment_runs', function (Blueprint $t) {
            $t->id(); $t->string('release_version'); $t->string('environment')->default('production'); $t->string('status')->default('planned'); $t->string('commit_sha')->nullable(); $t->timestamp('started_at')->nullable(); $t->timestamp('completed_at')->nullable(); $t->text('notes')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['environment', 'status', 'created_at']);
        });
        if (!Schema::hasTable('system_settings')) Schema::create('system_settings', function (Blueprint $t) {
            $t->id(); $t->string('key')->unique(); $t->json('value')->nullable(); $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['system_settings', 'deployment_runs', 'security_incidents', 'security_alerts', 'backup_verifications', 'backup_runs', 'backup_schedules', 'system_health_checks'] as $table) Schema::dropIfExists($table);
    }
};
