<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('worship_services')) {
            Schema::table('worship_services', function (Blueprint $table) {
                if (!Schema::hasColumn('worship_services', 'slug')) $table->string('slug')->nullable()->unique();
                if (!Schema::hasColumn('worship_services', 'visibility')) $table->string('visibility')->default('private');
                if (!Schema::hasColumn('worship_services', 'published_at')) $table->timestamp('published_at')->nullable();
            });
            DB::table('worship_services')->whereNull('slug')->update(['slug' => DB::raw('service_code')]);
        }
        if (!Schema::hasTable('worship_order_items')) Schema::create('worship_order_items', function (Blueprint $table) {
            $table->id(); $table->foreignId('service_id')->constrained('worship_services')->cascadeOnDelete();
            $table->unsignedInteger('display_order')->default(0); $table->string('item_type', 60); $table->string('title', 220);
            $table->string('title_my', 220)->nullable(); $table->text('description')->nullable(); $table->string('responsible_name')->nullable();
            $table->string('visibility')->default('private'); $table->timestamps(); $table->index(['service_id', 'display_order']);
        });
        if (!Schema::hasTable('worship_song_references')) Schema::create('worship_song_references', function (Blueprint $table) {
            $table->id(); $table->string('title', 220); $table->string('title_my', 220)->nullable(); $table->string('reference_code')->nullable();
            $table->string('source_url')->nullable(); $table->string('language', 20)->default('en'); $table->string('status')->default('active'); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
        });
        if (Schema::hasTable('education_departments')) Schema::table('education_departments', function (Blueprint $table) {
            if (!Schema::hasColumn('education_departments', 'slug')) $table->string('slug')->nullable()->unique();
            if (!Schema::hasColumn('education_departments', 'public_visible')) $table->boolean('public_visible')->default(true);
            if (!Schema::hasColumn('education_departments', 'cover_url')) $table->string('cover_url')->nullable();
        });
        if (Schema::hasTable('education_courses')) Schema::table('education_courses', function (Blueprint $table) {
            if (!Schema::hasColumn('education_courses', 'slug')) $table->string('slug')->nullable()->unique();
            if (!Schema::hasColumn('education_courses', 'title_my')) $table->string('title_my')->nullable();
            if (!Schema::hasColumn('education_courses', 'public_visible')) $table->boolean('public_visible')->default(false);
        });
        DB::table('education_departments')->whereNull('slug')->update(['slug' => DB::raw('lower(department_code)')]);
        DB::table('education_courses')->whereNull('slug')->update(['slug' => DB::raw('lower(course_code)')]);
    }

    public function down(): void
    {
        Schema::dropIfExists('worship_song_references');
        Schema::dropIfExists('worship_order_items');
    }
};
