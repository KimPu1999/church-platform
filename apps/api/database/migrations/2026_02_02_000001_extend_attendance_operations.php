<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('attendance_service_recurrences')) {
            Schema::create('attendance_service_recurrences', function (Blueprint $t) {
                $t->id();
                $t->foreignId('attendance_type_id')->constrained('attendance_types')->restrictOnDelete();
                $t->string('name');
                $t->unsignedTinyInteger('day_of_week');
                $t->time('starts_at');
                $t->time('ends_at')->nullable();
                $t->date('starts_on');
                $t->date('ends_on')->nullable();
                $t->string('timezone', 60)->default('Asia/Yangon');
                $t->string('status')->default('active');
                $t->json('exceptions')->nullable();
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->index(['day_of_week', 'status']);
            });
        }

        if (Schema::hasTable('attendance_sessions')) {
            Schema::table('attendance_sessions', function (Blueprint $t) {
                if (!Schema::hasColumn('attendance_sessions', 'recurrence_id')) $t->foreignId('recurrence_id')->nullable()->constrained('attendance_service_recurrences')->nullOnDelete();
                if (!Schema::hasColumn('attendance_sessions', 'coordinator_id')) $t->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete();
                if (!Schema::hasColumn('attendance_sessions', 'location_reference')) $t->string('location_reference')->nullable();
                if (!Schema::hasColumn('attendance_sessions', 'check_in_opened_at')) $t->timestamp('check_in_opened_at')->nullable();
                if (!Schema::hasColumn('attendance_sessions', 'check_in_closed_at')) $t->timestamp('check_in_closed_at')->nullable();
            });
        }

        if (Schema::hasTable('attendance_records')) {
            Schema::table('attendance_records', function (Blueprint $t) {
                if (!Schema::hasColumn('attendance_records', 'idempotency_key')) $t->string('idempotency_key')->nullable()->unique();
                if (!Schema::hasColumn('attendance_records', 'source_device_reference')) $t->string('source_device_reference')->nullable();
                if (!Schema::hasColumn('attendance_records', 'offline_event_reference')) $t->string('offline_event_reference')->nullable();
            });
        }

        if (!Schema::hasTable('attendance_digital_ids')) {
            Schema::create('attendance_digital_ids', function (Blueprint $t) {
                $t->id();
                $t->foreignId('member_id')->constrained('members')->cascadeOnDelete();
                $t->string('token_reference', 120)->unique();
                $t->string('token_hash', 64)->unique();
                $t->timestamp('issued_at');
                $t->timestamp('expires_at')->nullable();
                $t->string('status')->default('active');
                $t->timestamp('revoked_at')->nullable();
                $t->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->index(['member_id', 'status']);
            });
        }

        if (!Schema::hasTable('attendance_check_in_stations')) {
            Schema::create('attendance_check_in_stations', function (Blueprint $t) {
                $t->id();
                $t->string('station_code')->unique();
                $t->string('name');
                $t->string('station_type')->default('main_entrance');
                $t->foreignId('building_id')->nullable()->constrained('church_buildings')->nullOnDelete();
                $t->foreignId('facility_id')->nullable()->constrained('facilities')->nullOnDelete();
                $t->foreignId('assigned_operator_id')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('active_session_id')->nullable()->constrained('attendance_sessions')->nullOnDelete();
                $t->string('status')->default('offline');
                $t->timestamp('last_activity_at')->nullable();
                $t->timestamps();
                $t->index(['status', 'active_session_id']);
            });
        }

        if (!Schema::hasTable('attendance_offline_events')) {
            Schema::create('attendance_offline_events', function (Blueprint $t) {
                $t->id();
                $t->string('event_reference')->unique();
                $t->string('idempotency_key')->unique();
                $t->foreignId('attendance_session_id')->constrained('attendance_sessions')->cascadeOnDelete();
                $t->foreignId('member_id')->constrained('members')->cascadeOnDelete();
                $t->foreignId('station_id')->nullable()->constrained('attendance_check_in_stations')->nullOnDelete();
                $t->string('source_device_reference')->nullable();
                $t->timestamp('captured_at');
                $t->timestamp('synced_at')->nullable();
                $t->string('status')->default('pending');
                $t->text('rejection_reason')->nullable();
                $t->foreignId('synced_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->index(['status', 'attendance_session_id']);
            });
        }

        if (!Schema::hasTable('attendance_follow_ups')) {
            Schema::create('attendance_follow_ups', function (Blueprint $t) {
                $t->id();
                $t->foreignId('member_id')->constrained('members')->cascadeOnDelete();
                $t->foreignId('attendance_session_id')->nullable()->constrained('attendance_sessions')->nullOnDelete();
                $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $t->date('due_date');
                $t->string('reason')->default('attendance_pattern');
                $t->text('restricted_notes')->nullable();
                $t->string('status')->default('open');
                $t->timestamp('completed_at')->nullable();
                $t->timestamps();
                $t->index(['due_date', 'status']);
            });
        }

        if (Schema::hasTable('attendance_settings')) {
            $defaults = [
                'church_timezone' => 'Asia/Yangon',
                'qr_token_validity_minutes' => 1440,
                'duplicate_detection_policy' => 'reject',
                'offline_check_in_enabled' => false,
                'visitor_registration_requires_consent' => true,
            ];
            foreach ($defaults as $key => $value) {
                DB::table('attendance_settings')->insertOrIgnore([
                    'key' => $key,
                    'value' => json_encode($value),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (['attendance_follow_ups', 'attendance_offline_events', 'attendance_check_in_stations', 'attendance_digital_ids', 'attendance_service_recurrences'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
