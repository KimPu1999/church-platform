<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('announcements', 'slug')) Schema::table('announcements', function (Blueprint $t) { $t->string('slug')->nullable()->unique(); $t->string('category')->nullable(); $t->string('cover_url')->nullable(); $t->enum('status', ['draft', 'published', 'scheduled', 'archived'])->default('draft'); });
        if (!Schema::hasColumn('fellowships', 'slug')) Schema::table('fellowships', function (Blueprint $t) { $t->string('slug')->nullable()->unique(); $t->string('cover_url')->nullable(); $t->string('meeting_location')->nullable(); $t->boolean('is_public')->default(true); });
        if (!Schema::hasColumn('photo_albums', 'slug')) Schema::table('photo_albums', function (Blueprint $t) { $t->string('slug')->nullable()->unique(); $t->unsignedSmallInteger('year')->nullable(); $t->foreignId('fellowship_id')->nullable()->constrained()->nullOnDelete(); $t->boolean('is_public')->default(false); });
        if (!Schema::hasColumn('events', 'slug')) Schema::table('events', function (Blueprint $t) { $t->string('slug')->nullable()->unique(); $t->string('category')->nullable(); $t->string('cover_url')->nullable(); $t->string('organizer')->nullable(); });
        Schema::create('church_settings', function (Blueprint $t) { $t->id(); $t->string('key')->unique(); $t->json('value'); $t->timestamps(); });
        Schema::create('worship_schedules', function (Blueprint $t) { $t->id(); $t->string('title'); $t->string('title_my')->nullable(); $t->string('day_of_week'); $t->time('starts_at'); $t->string('location')->nullable(); $t->boolean('is_public')->default(true); $t->timestamps(); });
        Schema::create('leaders', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('name_my')->nullable(); $t->string('position'); $t->text('biography')->nullable(); $t->string('photo_url')->nullable(); $t->boolean('is_public')->default(false); $t->unsignedInteger('sort_order')->default(0); $t->timestamps(); });
        Schema::create('photos', function (Blueprint $t) { $t->id(); $t->foreignId('photo_album_id')->constrained('photo_albums')->cascadeOnDelete(); $t->string('url'); $t->string('caption')->nullable(); $t->boolean('is_public')->default(false); $t->timestamps(); });
        Schema::create('sermons', function (Blueprint $t) { $t->id(); $t->string('slug')->unique(); $t->string('title'); $t->string('title_my')->nullable(); $t->string('speaker')->nullable(); $t->string('scripture_reference')->nullable(); $t->date('preached_on')->nullable(); $t->string('thumbnail_url')->nullable(); $t->string('video_url')->nullable(); $t->string('audio_url')->nullable(); $t->boolean('is_public')->default(false); $t->timestamps(); });
        Schema::create('contact_messages', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('email'); $t->string('subject'); $t->text('message'); $t->ipAddress('ip_address')->nullable(); $t->timestamps(); });
        Schema::create('prayer_requests', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('email')->nullable(); $t->string('phone')->nullable(); $t->text('request'); $t->boolean('keep_private')->default(true); $t->ipAddress('ip_address')->nullable(); $t->timestamps(); });
    }

    public function down(): void
    {
        foreach (['prayer_requests', 'contact_messages', 'sermons', 'photos', 'leaders', 'worship_schedules', 'church_settings'] as $table) Schema::dropIfExists($table);
        if (Schema::hasColumn('photo_albums', 'fellowship_id')) Schema::table('photo_albums', function (Blueprint $t) { $t->dropForeign(['fellowship_id']); });
        foreach (['announcements' => ['slug', 'category', 'cover_url', 'status'], 'fellowships' => ['slug', 'cover_url', 'meeting_location', 'is_public'], 'photo_albums' => ['slug', 'year', 'fellowship_id', 'is_public'], 'events' => ['slug', 'category', 'cover_url', 'organizer']] as $table => $columns) if (Schema::hasTable($table)) Schema::table($table, function (Blueprint $t) use ($columns) { foreach ($columns as $column) if (Schema::hasColumn($t->getTable(), $column)) $t->dropColumn($column); });
    }
};
