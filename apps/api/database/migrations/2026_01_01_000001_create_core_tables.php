<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable(); $table->string('password');
            $table->enum('role', ['super_admin', 'admin', 'editor', 'viewer'])->default('viewer');
            $table->rememberToken(); $table->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id(); $table->morphs('tokenable'); $table->string('name');
            $table->string('token', 64)->unique(); $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable(); $table->timestamp('expires_at')->nullable(); $table->timestamps();
        });
        Schema::create('families', function (Blueprint $table) { $table->id(); $table->string('name'); $table->string('address')->nullable(); $table->string('phone')->nullable(); $table->timestamps(); });
        Schema::create('fellowships', function (Blueprint $table) { $table->id(); $table->string('name'); $table->text('description')->nullable(); $table->string('meeting_day')->nullable(); $table->timestamps(); });
        Schema::create('members', function (Blueprint $table) { $table->id(); $table->string('member_no')->unique(); $table->string('first_name'); $table->string('last_name'); $table->string('phone')->nullable(); $table->string('email')->nullable(); $table->enum('status', ['active', 'inactive'])->default('active'); $table->foreignId('family_id')->nullable()->constrained()->nullOnDelete(); $table->date('joined_at')->nullable(); $table->timestamps(); });
        Schema::create('fellowship_records', function (Blueprint $table) { $table->id(); $table->foreignId('fellowship_id')->constrained()->cascadeOnDelete(); $table->unsignedSmallInteger('year'); $table->unsignedInteger('member_count')->default(0); $table->string('leader_name')->nullable(); $table->text('notes')->nullable(); $table->timestamps(); $table->unique(['fellowship_id', 'year']); });
        Schema::create('announcements', function (Blueprint $table) { $table->id(); $table->string('title'); $table->text('body'); $table->timestamp('published_at')->nullable(); $table->boolean('is_published')->default(false); $table->timestamps(); });
        Schema::create('photo_albums', function (Blueprint $table) { $table->id(); $table->string('title'); $table->text('description')->nullable(); $table->date('event_date')->nullable(); $table->string('cover_url')->nullable(); $table->timestamps(); });
        Schema::create('events', function (Blueprint $table) { $table->id(); $table->string('title'); $table->text('description')->nullable(); $table->timestamp('starts_at'); $table->timestamp('ends_at')->nullable(); $table->string('location')->nullable(); $table->boolean('is_public')->default(true); $table->timestamps(); });
        Schema::create('attendance', function (Blueprint $table) { $table->id(); $table->foreignId('member_id')->constrained()->cascadeOnDelete(); $table->foreignId('event_id')->constrained()->cascadeOnDelete(); $table->enum('status', ['present', 'absent', 'excused'])->default('present'); $table->timestamps(); $table->unique(['member_id', 'event_id']); });
        Schema::create('audit_logs', function (Blueprint $table) { $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $table->string('action'); $table->nullableMorphs('auditable'); $table->json('old_values')->nullable(); $table->json('new_values')->nullable(); $table->ipAddress('ip_address')->nullable(); $table->timestamp('created_at')->useCurrent(); });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'attendance', 'events', 'photo_albums', 'announcements', 'fellowship_records', 'members', 'fellowships', 'families', 'personal_access_tokens', 'users'] as $table) Schema::dropIfExists($table);
    }
};
