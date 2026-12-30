<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('hr_leave_balances')) Schema::create('hr_leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('church_staff')->cascadeOnDelete();
            $table->string('leave_type');
            $table->unsignedSmallInteger('year');
            $table->decimal('entitled_days', 8, 2)->default(0);
            $table->decimal('used_days', 8, 2)->default(0);
            $table->decimal('available_days', 8, 2)->default(0);
            $table->timestamps();
            $table->unique(['staff_id', 'leave_type', 'year']);
        });
        if (!Schema::hasTable('hr_timesheets')) Schema::create('hr_timesheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('church_staff')->cascadeOnDelete();
            $table->date('work_date');
            $table->decimal('hours', 6, 2);
            $table->text('notes')->nullable();
            $table->string('status')->default('submitted');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['staff_id', 'work_date', 'status']);
        });
        if (!Schema::hasTable('hr_payslips')) Schema::create('hr_payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('hr_payroll_runs')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('church_staff')->cascadeOnDelete();
            $table->string('reference')->unique();
            $table->decimal('gross_amount', 18, 2)->default(0);
            $table->decimal('deduction_amount', 18, 2)->default(0);
            $table->decimal('net_amount', 18, 2)->default(0);
            $table->string('status')->default('draft');
            $table->string('storage_path')->nullable();
            $table->timestamps();
            $table->unique(['payroll_run_id', 'staff_id']);
        });
        $permissions = ['hr.staff.create', 'hr.staff.update', 'hr.staff.archive', 'hr.attendance.correct', 'hr.leave.approve', 'hr.timesheets.approve', 'hr.documents.view', 'hr.audit.view', 'payroll.view', 'payroll.prepare', 'payroll.review', 'payroll.approve', 'payroll.post', 'payroll.payslips.release', 'payroll.export', 'finance.reconciliation.manage'];
        foreach ($permissions as $slug) DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug)), 'created_at' => now(), 'updated_at' => now()]);
        $roles = DB::table('roles')->whereIn('slug', ['super_admin', 'church_admin', 'church_secretary', 'finance_officer'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        foreach ($roles as $role) foreach ($permissionIds as $permission) DB::table('permission_role')->updateOrInsert(['role_id' => $role, 'permission_id' => $permission], []);
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_payslips');
        Schema::dropIfExists('hr_timesheets');
        Schema::dropIfExists('hr_leave_balances');
    }
};
