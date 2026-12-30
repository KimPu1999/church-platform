<?php

namespace Tests\Feature;

use Tests\TestCase;

class MembershipCommunicationsTest extends TestCase
{
    public function test_membership_and_ceremony_admin_workspaces_require_authentication(): void
    {
        $this->getJson('/api/v1/admin/membership/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/admin/membership/applications')->assertUnauthorized();
        $this->getJson('/api/v1/admin/ceremonies')->assertUnauthorized();
        $this->getJson('/api/v1/certificates/YBC-CERT-UNKNOWN/verify')->assertNotFound();
    }

    public function test_communication_center_admin_and_member_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/admin/communications/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/admin/communications/campaigns')->assertUnauthorized();
        $this->getJson('/api/v1/member/membership')->assertUnauthorized();
        $this->getJson('/api/v1/member/inbox')->assertUnauthorized();
        $this->getJson('/api/v1/member/communication-preferences')->assertUnauthorized();
    }
}
