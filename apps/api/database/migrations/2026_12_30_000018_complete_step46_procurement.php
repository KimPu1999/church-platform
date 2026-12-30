<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('procurement_requests')) Schema::create('procurement_requests', function (Blueprint $table) {
            $table->id(); $table->string('reference')->unique(); $table->string('title'); $table->text('description')->nullable(); $table->string('requested_for')->nullable(); $table->date('needed_by')->nullable(); $table->decimal('estimated_amount', 18, 2)->nullable(); $table->char('currency', 3)->default('MMK'); $table->string('status')->default('pending'); $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete(); $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps(); $table->index(['status', 'needed_by']);
        });
        if (!Schema::hasTable('purchase_orders')) Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id(); $table->string('reference')->unique(); $table->foreignId('procurement_request_id')->nullable()->constrained('procurement_requests')->nullOnDelete(); $table->string('vendor_name'); $table->date('order_date'); $table->date('expected_on')->nullable(); $table->decimal('total_amount', 18, 2); $table->char('currency', 3)->default('MMK'); $table->string('status')->default('draft'); $table->text('notes')->nullable(); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps(); $table->index(['status', 'order_date']);
        });
        if (!Schema::hasTable('goods_receipts')) Schema::create('goods_receipts', function (Blueprint $table) {
            $table->id(); $table->string('reference')->unique(); $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete(); $table->date('received_on'); $table->string('status')->default('received'); $table->text('notes')->nullable(); $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
        });
        $permissions = ['procurement.view', 'procurement.create', 'procurement.receive'];
        foreach ($permissions as $slug) DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug)), 'created_at' => now(), 'updated_at' => now()]);
        $roles = DB::table('roles')->whereIn('slug', ['super_admin', 'church_admin', 'church_secretary', 'finance_officer'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        foreach ($roles as $role) foreach ($permissionIds as $permission) DB::table('permission_role')->updateOrInsert(['role_id' => $role, 'permission_id' => $permission], []);
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipts'); Schema::dropIfExists('purchase_orders'); Schema::dropIfExists('procurement_requests');
    }
};
