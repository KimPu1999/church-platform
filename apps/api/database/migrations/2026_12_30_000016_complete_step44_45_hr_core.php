<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('hr_departments')) Schema::create('hr_departments', function (Blueprint $table) { $table->id(); $table->string('code')->unique(); $table->string('name'); $table->string('name_my')->nullable(); $table->string('status')->default('active'); $table->timestamps(); });
        if (!Schema::hasTable('hr_positions')) Schema::create('hr_positions', function (Blueprint $table) { $table->id(); $table->foreignId('department_id')->nullable()->constrained('hr_departments')->nullOnDelete(); $table->string('code')->unique(); $table->string('title'); $table->string('status')->default('active'); $table->timestamps(); });
        if (!Schema::hasTable('hr_contracts')) Schema::create('hr_contracts', function (Blueprint $table) { $table->id(); $table->foreignId('staff_id')->constrained('church_staff')->cascadeOnDelete(); $table->string('contract_number')->unique(); $table->string('contract_type')->default('employment'); $table->date('starts_on'); $table->date('ends_on')->nullable(); $table->decimal('salary_amount', 18, 2)->nullable(); $table->char('currency', 3)->default('MMK'); $table->string('status')->default('draft'); $table->timestamps(); $table->index(['staff_id', 'status']); });
        if (!Schema::hasTable('hr_attendance')) Schema::create('hr_attendance', function (Blueprint $table) { $table->id(); $table->foreignId('staff_id')->constrained('church_staff')->cascadeOnDelete(); $table->date('attendance_date'); $table->string('status')->default('present'); $table->time('check_in')->nullable(); $table->time('check_out')->nullable(); $table->text('notes')->nullable(); $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps(); $table->unique(['staff_id', 'attendance_date']); });
        if (!Schema::hasTable('hr_leave_requests')) Schema::create('hr_leave_requests', function (Blueprint $table) { $table->id(); $table->foreignId('staff_id')->constrained('church_staff')->cascadeOnDelete(); $table->string('leave_type')->default('annual'); $table->date('starts_on'); $table->date('ends_on'); $table->text('reason')->nullable(); $table->string('status')->default('pending'); $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('reviewed_at')->nullable(); $table->timestamps(); $table->index(['status', 'starts_on', 'ends_on']); });
        if (!Schema::hasTable('hr_payroll_runs')) Schema::create('hr_payroll_runs', function (Blueprint $table) { $table->id(); $table->string('reference')->unique(); $table->date('period_start'); $table->date('period_end'); $table->char('currency', 3)->default('MMK'); $table->decimal('total_gross', 18, 2)->default(0); $table->decimal('total_net', 18, 2)->default(0); $table->string('status')->default('draft'); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps(); $table->index(['period_start', 'period_end', 'status']); });
        if (!Schema::hasTable('hr_payroll_items')) Schema::create('hr_payroll_items', function (Blueprint $table) { $table->id(); $table->foreignId('payroll_run_id')->constrained('hr_payroll_runs')->cascadeOnDelete(); $table->foreignId('staff_id')->constrained('church_staff')->cascadeOnDelete(); $table->decimal('gross_amount', 18, 2)->default(0); $table->decimal('deduction_amount', 18, 2)->default(0); $table->decimal('net_amount', 18, 2)->default(0); $table->string('status')->default('draft'); $table->timestamps(); $table->unique(['payroll_run_id', 'staff_id']); });
        if (!Schema::hasTable('hr_documents')) Schema::create('hr_documents', function (Blueprint $table) { $table->id(); $table->foreignId('staff_id')->constrained('church_staff')->cascadeOnDelete(); $table->string('document_type'); $table->string('file_name'); $table->string('storage_path'); $table->string('visibility')->default('hr_only'); $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps(); });
        if (Schema::hasTable('church_staff')) Schema::table('church_staff', function (Blueprint $table) { if (!Schema::hasColumn('church_staff', 'department_id')) $table->foreignId('department_id')->nullable()->constrained('hr_departments')->nullOnDelete(); if (!Schema::hasColumn('church_staff', 'position_id')) $table->foreignId('position_id')->nullable()->constrained('hr_positions')->nullOnDelete(); if (!Schema::hasColumn('church_staff', 'user_id')) $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); });
        $permissions = ['hr.view','hr.manage','hr.departments.manage','hr.attendance.manage','hr.leave.manage','hr.payroll.view','hr.payroll.manage','hr.payroll.approve','finance.journals.view','finance.journals.create','finance.journals.post','finance.journals.reverse'];
        foreach ($permissions as $slug) DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug)), 'created_at' => now(), 'updated_at' => now()]);
        $roles = DB::table('roles')->whereIn('slug', ['super_admin', 'church_admin', 'church_secretary', 'finance_officer'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        foreach ($roles as $role) foreach ($permissionIds as $permission) DB::table('permission_role')->updateOrInsert(['role_id' => $role, 'permission_id' => $permission], []);
    }

    public function down(): void
    {
        foreach (['hr_documents','hr_payroll_items','hr_payroll_runs','hr_leave_requests','hr_attendance','hr_contracts','hr_positions','hr_departments'] as $table) Schema::dropIfExists($table);
    }
};
