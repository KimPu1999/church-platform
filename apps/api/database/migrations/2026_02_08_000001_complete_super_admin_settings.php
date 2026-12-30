<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('security_policies')) {
            Schema::create('security_policies', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->json('value');
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('mfa_challenges')) {
            Schema::create('mfa_challenges', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('token_hash', 64)->unique();
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->ipAddress('ip_address')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'expires_at']);
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'mfa_last_used_step')) {
            Schema::table('users', fn (Blueprint $table) => $table->unsignedBigInteger('mfa_last_used_step')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'mfa_last_used_step')) Schema::table('users', fn (Blueprint $table) => $table->dropColumn('mfa_last_used_step'));
        Schema::dropIfExists('mfa_challenges');
        Schema::dropIfExists('security_policies');
    }
};
