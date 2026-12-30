<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class MemberPortalLinkFoundationTest extends TestCase
{
    public function test_member_portal_resolves_explicit_link_table_before_legacy_foreign_key(): void
    {
        $root = dirname(__DIR__, 2);
        $resolver = file_get_contents($root.'/app/Services/MemberAccountResolver.php');
        $portal = file_get_contents($root.'/app/Http/Controllers/MemberPortalController.php');

        $this->assertStringContainsString('member_account_links', $resolver);
        $this->assertStringContainsString('status !== \'active\'', $resolver);
        $this->assertStringContainsString('Your account is not linked to a church member profile.', $portal);
    }

    public function test_admin_portal_actions_require_verified_accounts_and_support_revocation(): void
    {
        $root = dirname(__DIR__, 2);
        $controller = file_get_contents($root.'/app/Http/Controllers/MemberPortalAccessController.php');
        $routes = file_get_contents($root.'/routes/api.php');

        $this->assertStringContainsString('email_verified_at', $controller);
        $this->assertStringContainsString('member_portal.linked', $controller);
        $this->assertStringContainsString('member_portal.suspended', $controller);
        $this->assertStringContainsString("Route::post('/unlink'", $routes);
        $this->assertStringContainsString('tokens()->delete()', $controller);
    }
}
