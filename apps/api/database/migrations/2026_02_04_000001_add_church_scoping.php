<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('churches')) {
            Schema::create('churches', function (Blueprint $t) {
                $t->id();
                $t->string('code')->unique();
                $t->string('name');
                $t->string('name_my')->nullable();
                $t->string('timezone', 60)->default('Asia/Yangon');
                $t->string('status')->default('active');
                $t->json('settings')->nullable();
                $t->timestamps();
            });
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'church_id')) {
            Schema::table('users', function (Blueprint $t) {
                $t->foreignId('church_id')->nullable()->after('id')->constrained('churches')->nullOnDelete();
                $t->index(['church_id', 'account_status']);
            });
        }
        if (Schema::hasTable('members') && !Schema::hasColumn('members', 'church_id')) {
            Schema::table('members', function (Blueprint $t) {
                $t->foreignId('church_id')->nullable()->after('id')->constrained('churches')->nullOnDelete();
                $t->index(['church_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('members') && Schema::hasColumn('members', 'church_id')) Schema::table('members', function (Blueprint $t) { $t->dropForeign(['church_id']); $t->dropColumn('church_id'); });
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'church_id')) Schema::table('users', function (Blueprint $t) { $t->dropForeign(['church_id']); $t->dropColumn('church_id'); });
        Schema::dropIfExists('churches');
    }
};
