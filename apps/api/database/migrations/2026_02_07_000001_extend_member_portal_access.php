<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('member_invitations')) {
            Schema::create('member_invitations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
                $table->string('email');
                $table->string('token_hash', 64)->unique();
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status')->default('pending');
                $table->timestamps();
                $table->index(['member_id', 'status']);
                $table->index(['email', 'status']);
            });
        }

        if (!Schema::hasTable('support_requests')) {
            Schema::create('support_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('subject', 180);
                $table->string('category', 80)->default('general');
                $table->text('message');
                $table->string('status')->default('open');
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->text('response')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'status']);
            });
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('permission_role')) {
            DB::table('permissions')->insertOrIgnore(['name' => 'Members Manage Portal', 'slug' => 'members.manage_portal', 'created_at' => now(), 'updated_at' => now()]);
            $permission = DB::table('permissions')->where('slug', 'members.manage_portal')->value('id');
            $roles = DB::table('roles')->whereIn('slug', ['super_admin', 'church_admin', 'church_secretary'])->pluck('id');
            foreach ($roles as $role) DB::table('permission_role')->insertOrIgnore(['permission_id' => $permission, 'role_id' => $role]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('support_requests');
        Schema::dropIfExists('member_invitations');
    }
};
