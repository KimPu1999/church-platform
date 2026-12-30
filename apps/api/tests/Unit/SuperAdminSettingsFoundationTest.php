<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class SuperAdminSettingsFoundationTest extends TestCase
{
    public function test_super_admin_settings_foundation_files_exist(): void
    {
        $root = dirname(__DIR__, 2);

        $this->assertFileExists($root.'/database/migrations/2026_02_08_000001_complete_super_admin_settings.php');
        $this->assertFileExists($root.'/app/Http/Controllers/AdminSettingsController.php');
        $this->assertFileExists($root.'/app/Http/Controllers/MfaController.php');
    }

    public function test_security_foundation_contains_policy_and_expiring_mfa_challenge_storage(): void
    {
        $migration = file_get_contents(dirname(__DIR__, 2).'/database/migrations/2026_02_08_000001_complete_super_admin_settings.php');

        $this->assertStringContainsString('security_policies', $migration);
        $this->assertStringContainsString('mfa_challenges', $migration);
        $this->assertStringContainsString('expires_at', $migration);
        $this->assertStringContainsString('mfa_last_used_step', $migration);
    }
}
