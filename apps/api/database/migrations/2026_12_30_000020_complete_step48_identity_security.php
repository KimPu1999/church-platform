<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('user_invitations')) {
            Schema::create('user_invitations', function (Blueprint $table) {
                $table->id();
                $table->string('reference')->unique();
                $table->string('email');
                $table->string('role_slug');
                $table->string('portal')->nullable();
                $table->string('token_hash', 64)->unique();
                $table->foreignId('invited_by')->constrained('users')->cascadeOnDelete();
                $table->timestamp('expires_at');
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->string('status')->default('pending');
                $table->timestamps();
                $table->index(['email', 'status']);
                $table->index(['expires_at', 'status']);
            });
        }

        if (!Schema::hasTable('recognized_devices')) {
            Schema::create('recognized_devices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('fingerprint_hash', 64);
                $table->string('label')->nullable();
                $table->text('user_agent')->nullable();
                $table->ipAddress('last_ip')->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'fingerprint_hash']);
                $table->index(['user_id', 'revoked_at']);
            });
        }

        if (!Schema::hasTable('service_accounts')) {
            Schema::create('service_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('reference')->unique();
                $table->string('name');
                $table->string('client_id')->unique();
                $table->string('secret_hash', 64)->unique();
                $table->json('scopes')->nullable();
                $table->string('status')->default('active');
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
                $table->index(['status', 'expires_at']);
            });
        }

        $permissions = [
            'security.overview.view', 'security.accounts.view', 'security.accounts.invite',
            'security.accounts.suspend', 'security.accounts.recover', 'security.roles.view',
            'security.roles.manage', 'security.permissions.view', 'security.portal_access.manage',
            'security.sessions.view', 'security.sessions.revoke', 'security.mfa.policy.manage',
            'security.alerts.view', 'security.alerts.manage', 'security.audit.view',
            'security.api_clients.manage', 'security.service_accounts.manage', 'security.privacy.review',
            'security.backups.view', 'security.backups.request', 'security.restore.review',
            'security.health.view', 'security.settings.manage',
        ];
        foreach ($permissions as $slug) {
            DB::table('permissions')->updateOrInsert(['slug' => $slug], [
                'name' => ucwords(str_replace('.', ' ', $slug)), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $roles = DB::table('roles')->whereIn('slug', ['super_admin', 'church_admin'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        foreach ($roles as $roleId) foreach ($permissionIds as $permissionId) {
            DB::table('permission_role')->updateOrInsert(['role_id' => $roleId, 'permission_id' => $permissionId], []);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_accounts');
        Schema::dropIfExists('recognized_devices');
        Schema::dropIfExists('user_invitations');
    }
};
