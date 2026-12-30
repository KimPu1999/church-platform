<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('ministry_interest_requests')) {
            Schema::create('ministry_interest_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ministry_id')->constrained('ministries')->cascadeOnDelete();
                $table->string('name', 160);
                $table->string('email', 180);
                $table->string('phone', 40)->nullable();
                $table->text('message')->nullable();
                $table->string('status')->default('new');
                $table->ipAddress('ip_address')->nullable();
                $table->timestamps();
                $table->index(['ministry_id', 'status']);
            });
        }

        if (Schema::hasTable('ministries')) {
            Schema::table('ministries', function (Blueprint $table) {
                if (!Schema::hasColumn('ministries', 'cover_url')) $table->string('cover_url')->nullable();
                if (!Schema::hasColumn('ministries', 'display_order')) $table->unsignedInteger('display_order')->default(0);
            });
        }
        if (Schema::hasTable('photo_albums')) {
            Schema::table('photo_albums', function (Blueprint $table) {
                if (!Schema::hasColumn('photo_albums', 'published_at')) $table->timestamp('published_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ministry_interest_requests');
    }
};
