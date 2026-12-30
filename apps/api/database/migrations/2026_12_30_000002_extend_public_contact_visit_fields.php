<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contact_messages')) Schema::table('contact_messages', function (Blueprint $table) {
            if (!Schema::hasColumn('contact_messages', 'category')) $table->string('category')->nullable();
            if (!Schema::hasColumn('contact_messages', 'phone')) $table->string('phone')->nullable();
        });

        if (Schema::hasTable('visit_requests')) Schema::table('visit_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('visit_requests', 'selected_service')) $table->string('selected_service')->nullable();
            if (!Schema::hasColumn('visit_requests', 'visitor_count')) $table->unsignedSmallInteger('visitor_count')->default(1);
            if (!Schema::hasColumn('visit_requests', 'first_time_visitor')) $table->boolean('first_time_visitor')->default(true);
            if (!Schema::hasColumn('visit_requests', 'preferred_language')) $table->string('preferred_language')->nullable();
            if (!Schema::hasColumn('visit_requests', 'accessibility_assistance')) $table->text('accessibility_assistance')->nullable();
        });
    }

    public function down(): void
    {
        // Preserve public submissions during rollback.
    }
};
