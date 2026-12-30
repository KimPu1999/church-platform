<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach ([
            'applicant_phone' => fn (Blueprint $table) => $table->string('applicant_phone')->nullable(),
            'preferred_language' => fn (Blueprint $table) => $table->string('preferred_language', 20)->nullable(),
            'application_pathway' => fn (Blueprint $table) => $table->string('application_pathway', 80)->nullable(),
            'idempotency_key' => fn (Blueprint $table) => $table->string('idempotency_key', 120)->nullable()->unique(),
            'source_ip' => fn (Blueprint $table) => $table->string('source_ip', 45)->nullable(),
        ] as $column => $definition) {
            if (!Schema::hasColumn('membership_applications', $column)) {
                Schema::table('membership_applications', $definition);
            }
        }

        if (!Schema::hasTable('membership_profile_corrections')) {
            Schema::create('membership_profile_corrections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('requested_fields');
                $table->text('reason')->nullable();
                $table->string('status')->default('pending');
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamps();
                $table->index(['member_id', 'status']);
            });
        }

        $permissions = [
            'membership.candidates.view',
            'membership.candidates.manage',
            'membership.pastor.review',
            'membership.profile_corrections.manage',
        ];

        foreach ($permissions as $slug) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $slug],
                ['name' => ucwords(str_replace('.', ' ', $slug)), 'updated_at' => now(), 'created_at' => now()]
            );
        }

        $roleIds = DB::table('roles')->whereIn('slug', ['super_admin', 'church_admin', 'pastor', 'church_secretary'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        foreach ($roleIds as $roleId) {
            foreach ($permissionIds as $permissionId) {
                DB::table('permission_role')->updateOrInsert(['role_id' => $roleId, 'permission_id' => $permissionId], []);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_profile_corrections');
        foreach (['applicant_phone', 'preferred_language', 'application_pathway', 'idempotency_key', 'source_ip'] as $column) {
            if (Schema::hasColumn('membership_applications', $column)) {
                Schema::table('membership_applications', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
