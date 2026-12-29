<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('members', function (Blueprint $t) {
            $t->string('myanmar_name')->nullable(); $t->string('preferred_name')->nullable(); $t->string('profile_photo_path')->nullable();
            $t->string('membership_type')->default('full_member'); $t->date('membership_started_at')->nullable(); $t->string('previous_church')->nullable(); $t->date('transfer_date')->nullable();
            $t->date('date_of_birth')->nullable(); $t->string('gender')->nullable(); $t->string('address_line')->nullable(); $t->string('city_or_township')->nullable(); $t->string('state_or_region')->nullable(); $t->string('country')->default('Myanmar');
            $t->string('baptism_status')->default('unknown'); $t->date('baptism_date')->nullable(); $t->string('baptism_church')->nullable(); $t->string('baptism_location')->nullable(); $t->string('officiating_pastor')->nullable(); $t->string('baptism_verification_status')->default('unverified');
            $t->text('restricted_notes')->nullable(); $t->timestamp('archived_at')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->index(['status', 'archived_at']); $t->index('membership_started_at'); $t->index('baptism_status');
        });
        Schema::create('member_status_histories', function (Blueprint $t) { $t->id(); $t->foreignId('member_id')->constrained()->cascadeOnDelete(); $t->string('from_status')->nullable(); $t->string('to_status'); $t->date('effective_date'); $t->text('reason')->nullable(); $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); });
        Schema::create('member_fellowship_memberships', function (Blueprint $t) { $t->id(); $t->foreignId('member_id')->constrained()->cascadeOnDelete(); $t->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $t->unsignedSmallInteger('year'); $t->string('role')->default('member'); $t->date('starts_on'); $t->date('ends_on')->nullable(); $t->string('status')->default('active'); $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete(); $t->text('notes')->nullable(); $t->timestamps(); $t->index(['fellowship_id', 'year', 'status']); });
        Schema::create('member_baptism_records', function (Blueprint $t) { $t->id(); $t->foreignId('member_id')->constrained()->cascadeOnDelete(); $t->date('baptism_date')->nullable(); $t->string('baptism_church')->nullable(); $t->string('baptism_location')->nullable(); $t->string('officiating_pastor')->nullable(); $t->string('status')->default('unverified'); $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('verified_at')->nullable(); $t->text('restricted_notes')->nullable(); $t->timestamps(); });
        Schema::create('member_documents', function (Blueprint $t) { $t->id(); $t->foreignId('member_id')->constrained()->cascadeOnDelete(); $t->string('document_type'); $t->string('file_name'); $t->string('storage_path'); $t->date('document_date')->nullable(); $t->string('verification_status')->default('unverified'); $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); $t->text('notes')->nullable(); $t->timestamps(); });
        Schema::create('member_history', function (Blueprint $t) { $t->id(); $t->foreignId('member_id')->constrained()->cascadeOnDelete(); $t->string('event_type'); $t->string('title'); $t->text('description')->nullable(); $t->date('effective_date')->nullable(); $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $t->json('metadata')->nullable(); $t->timestamps(); $t->index(['member_id', 'effective_date']); });
        Schema::create('member_account_links', function (Blueprint $t) { $t->id(); $t->foreignId('member_id')->constrained()->cascadeOnDelete(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->string('status')->default('pending'); $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('reviewed_at')->nullable(); $t->text('reason')->nullable(); $t->timestamps(); $t->unique(['member_id', 'user_id']); $t->unique('user_id'); });
        Schema::create('member_id_counters', function (Blueprint $t) { $t->id(); $t->string('prefix')->unique(); $t->unsignedInteger('next_number')->default(1); $t->unsignedTinyInteger('padding')->default(6); $t->timestamps(); });
        DB::table('member_id_counters')->insert(['prefix' => 'YBC-', 'next_number' => 1, 'padding' => 6, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        foreach (['member_id_counters', 'member_account_links', 'member_history', 'member_documents', 'member_baptism_records', 'member_fellowship_memberships', 'member_status_histories'] as $table) Schema::dropIfExists($table);
        Schema::table('members', function (Blueprint $t) { foreach (['created_by', 'updated_by'] as $column) $t->dropForeign([$column]); $t->dropColumn(['myanmar_name','preferred_name','profile_photo_path','membership_type','membership_started_at','previous_church','transfer_date','date_of_birth','gender','address_line','city_or_township','state_or_region','country','baptism_status','baptism_date','baptism_church','baptism_location','officiating_pastor','baptism_verification_status','restricted_notes','archived_at','created_by','updated_by']); });
    }
};
