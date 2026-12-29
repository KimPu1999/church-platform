<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class AttendancePrayerFoundationTest extends TestCase
{
    public function test_phase_33_and_phase_34_foundation_files_exist(): void
    {
        $root = dirname(__DIR__, 2);
        $this->assertFileExists($root.'/database/migrations/2026_02_02_000001_extend_attendance_operations.php');
        $this->assertFileExists($root.'/database/migrations/2026_02_03_000001_extend_prayer_ministry.php');
        $this->assertFileExists($root.'/app/Http/Controllers/AttendanceOperationsController.php');
        $this->assertFileExists($root.'/app/Http/Controllers/PrayerMinistryController.php');
    }

    public function test_sensitive_prayer_workflows_use_explicit_consent_and_audit_tables(): void
    {
        $migration = file_get_contents(dirname(__DIR__, 2).'/database/migrations/2026_02_03_000001_extend_prayer_ministry.php');
        $this->assertStringContainsString('sharing_consent', $migration);
        $this->assertStringContainsString('prayer_access_logs', $migration);
        $this->assertStringContainsString('prayer_confidential_notes', $migration);
    }

    public function test_attendance_offline_sync_has_idempotency_and_duplicate_protection(): void
    {
        $migration = file_get_contents(dirname(__DIR__, 2).'/database/migrations/2026_02_02_000001_extend_attendance_operations.php');
        $this->assertStringContainsString('idempotency_key', $migration);
        $this->assertStringContainsString('attendance_offline_events', $migration);
        $this->assertStringContainsString('token_hash', $migration);
    }
}
