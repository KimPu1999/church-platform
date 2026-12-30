<?php

namespace Tests\Feature;

use Tests\TestCase;

class SafeguardingWelfareTest extends TestCase
{
    public function test_confidential_admin_workspaces_require_authentication(): void
    {
        $this->getJson('/api/v1/admin/safeguarding/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/admin/safeguarding/incidents')->assertUnauthorized();
        $this->getJson('/api/v1/admin/welfare/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/member/welfare/requests')->assertUnauthorized();
    }

    public function test_asset_dashboard_remains_protected(): void
    {
        $this->getJson('/api/v1/admin/assets/overview')->assertUnauthorized();
    }
}
