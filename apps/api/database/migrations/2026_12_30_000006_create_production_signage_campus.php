<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('production_services')) Schema::create('production_services', function (Blueprint $t) {
            $t->id(); $t->string('service_code')->unique(); $t->string('title'); $t->dateTime('starts_at')->nullable(); $t->dateTime('ends_at')->nullable(); $t->string('status')->default('planned'); $t->string('obs_status')->default('not_configured'); $t->foreignId('livestream_id')->nullable()->constrained('media_livestreams')->nullOnDelete(); $t->json('readiness')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['starts_at', 'status']);
        });
        if (!Schema::hasTable('production_devices')) Schema::create('production_devices', function (Blueprint $t) {
            $t->id(); $t->string('device_code')->unique(); $t->string('name'); $t->string('device_type')->default('obs'); $t->string('endpoint_url')->nullable(); $t->string('pairing_token_hash')->nullable(); $t->string('status')->default('unpaired'); $t->timestamp('last_seen_at')->nullable(); $t->json('metadata')->nullable(); $t->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['device_type', 'status']);
        });
        if (!Schema::hasTable('production_commands')) Schema::create('production_commands', function (Blueprint $t) {
            $t->id(); $t->foreignId('device_id')->constrained('production_devices')->cascadeOnDelete(); $t->string('action'); $t->string('status')->default('queued'); $t->json('payload')->nullable(); $t->json('result')->nullable(); $t->text('error_message')->nullable(); $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['device_id', 'status', 'created_at']);
        });
        if (!Schema::hasTable('production_checklists')) Schema::create('production_checklists', function (Blueprint $t) {
            $t->id(); $t->foreignId('service_id')->constrained('production_services')->cascadeOnDelete(); $t->string('title'); $t->string('status')->default('open'); $t->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('completed_at')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('production_checklist_items')) Schema::create('production_checklist_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('checklist_id')->constrained('production_checklists')->cascadeOnDelete(); $t->string('label'); $t->boolean('is_complete')->default(false); $t->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('completed_at')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('signage_screens')) Schema::create('signage_screens', function (Blueprint $t) {
            $t->id(); $t->string('screen_code')->unique(); $t->string('name'); $t->string('location')->nullable(); $t->string('screen_type')->default('church_display'); $t->string('status')->default('unpaired'); $t->string('device_token_hash')->nullable(); $t->timestamp('last_heartbeat_at')->nullable(); $t->foreignId('current_playlist_id')->nullable(); $t->json('settings')->nullable(); $t->timestamps(); $t->index(['status', 'screen_type']);
        });
        if (!Schema::hasTable('signage_playlists')) Schema::create('signage_playlists', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('status')->default('draft'); $t->boolean('public_allowed')->default(false); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('signage_playlist_items')) Schema::create('signage_playlist_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('playlist_id')->constrained('signage_playlists')->cascadeOnDelete(); $t->string('content_type')->default('text'); $t->string('title')->nullable(); $t->text('body')->nullable(); $t->string('media_url')->nullable(); $t->unsignedInteger('display_order')->default(0); $t->unsignedInteger('duration_seconds')->default(10); $t->boolean('approved')->default(false); $t->timestamps(); $t->index(['playlist_id', 'display_order']);
        });
        if (!Schema::hasTable('signage_schedules')) Schema::create('signage_schedules', function (Blueprint $t) {
            $t->id(); $t->foreignId('screen_id')->constrained('signage_screens')->cascadeOnDelete(); $t->foreignId('playlist_id')->constrained('signage_playlists')->cascadeOnDelete(); $t->dateTime('starts_at')->nullable(); $t->dateTime('ends_at')->nullable(); $t->string('status')->default('scheduled'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['screen_id', 'starts_at', 'status']);
        });
        if (!Schema::hasTable('campus_visitors')) Schema::create('campus_visitors', function (Blueprint $t) {
            $t->id(); $t->string('visitor_reference')->unique(); $t->string('display_name'); $t->string('phone')->nullable(); $t->string('visit_purpose')->nullable(); $t->string('status')->default('registered'); $t->boolean('consent_given')->default(false); $t->timestamp('checked_in_at')->nullable(); $t->timestamp('checked_out_at')->nullable(); $t->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['status', 'checked_in_at']);
        });
        if (!Schema::hasTable('room_display_assignments')) Schema::create('room_display_assignments', function (Blueprint $t) {
            $t->id(); $t->foreignId('screen_id')->constrained('signage_screens')->cascadeOnDelete(); $t->foreignId('facility_id')->constrained('facilities')->cascadeOnDelete(); $t->boolean('hide_private_titles')->default(true); $t->string('status')->default('active'); $t->timestamps(); $t->unique(['screen_id', 'facility_id']);
        });
    }

    public function down(): void
    {
        foreach (['room_display_assignments', 'campus_visitors', 'signage_schedules', 'signage_playlist_items', 'signage_playlists', 'signage_screens', 'production_checklist_items', 'production_checklists', 'production_commands', 'production_devices', 'production_services'] as $table) Schema::dropIfExists($table);
    }
};
