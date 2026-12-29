<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('auth_role')->default('church_member')->after('role');
            $t->enum('account_status', ['pending', 'active', 'suspended', 'rejected', 'archived'])->default('active')->after('auth_role');
            $t->string('myanmar_name')->nullable(); $t->string('phone')->nullable(); $t->date('date_of_birth')->nullable();
            $t->string('gender')->nullable(); $t->text('address')->nullable(); $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $t->timestamp('last_login_at')->nullable(); $t->timestamp('suspended_at')->nullable(); $t->text('suspension_reason')->nullable();
            $t->text('mfa_secret')->nullable(); $t->json('mfa_recovery_codes')->nullable(); $t->timestamp('mfa_confirmed_at')->nullable();
        });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('slug')->unique(); $t->text('description')->nullable(); $t->timestamps(); });
        Schema::create('permissions', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('slug')->unique(); $t->timestamps(); });
        Schema::create('role_user', function (Blueprint $t) { $t->foreignId('role_id')->constrained()->cascadeOnDelete(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->timestamps(); $t->primary(['role_id', 'user_id']); });
        Schema::create('permission_role', function (Blueprint $t) { $t->foreignId('permission_id')->constrained()->cascadeOnDelete(); $t->foreignId('role_id')->constrained()->cascadeOnDelete(); $t->primary(['permission_id', 'role_id']); });
        Schema::create('fellowship_leaderships', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->enum('assignment_role', ['leader', 'assistant'])->default('leader'); $t->date('starts_on'); $t->date('ends_on')->nullable(); $t->boolean('is_active')->default(true); $t->timestamps(); $t->unique(['user_id', 'fellowship_id', 'starts_on']); });
        Schema::create('user_member_links', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->foreignId('member_id')->constrained()->cascadeOnDelete(); $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('verified_at')->nullable(); $t->timestamps(); $t->unique('user_id'); });
        Schema::create('account_approvals', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete(); $t->enum('decision', ['pending', 'approved', 'rejected'])->default('pending'); $t->text('reason')->nullable(); $t->timestamp('reviewed_at')->nullable(); $t->timestamps(); });
        Schema::create('security_events', function (Blueprint $t) { $t->id(); $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('event'); $t->ipAddress('ip_address')->nullable(); $t->text('user_agent')->nullable(); $t->json('metadata')->nullable(); $t->timestamp('created_at')->useCurrent(); });
        Schema::create('auth_sessions', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->string('session_hash')->unique(); $t->string('device_name')->nullable(); $t->ipAddress('ip_address')->nullable(); $t->text('user_agent')->nullable(); $t->timestamp('last_activity_at')->nullable(); $t->timestamp('revoked_at')->nullable(); $t->timestamps(); });
        if (!Schema::hasTable('password_reset_tokens')) Schema::create('password_reset_tokens', function (Blueprint $t) { $t->string('email')->primary(); $t->string('token'); $t->timestamp('created_at')->nullable(); });
    }

    public function down(): void
    {
        foreach (['password_reset_tokens', 'auth_sessions', 'security_events', 'account_approvals', 'user_member_links', 'fellowship_leaderships', 'permission_role', 'role_user', 'permissions', 'roles'] as $table) Schema::dropIfExists($table);
        Schema::table('users', function (Blueprint $t) { $t->dropForeign(['member_id']); $t->dropColumn(['auth_role', 'account_status', 'myanmar_name', 'phone', 'date_of_birth', 'gender', 'address', 'member_id', 'last_login_at', 'suspended_at', 'suspension_reason', 'mfa_secret', 'mfa_recovery_codes', 'mfa_confirmed_at']); });
    }
};
