<?php

namespace Tests\Feature;

use Tests\TestCase;

class GivingWorshipPastoralTest extends TestCase
{
    public function test_giving_admin_and_member_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/admin/giving/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/admin/giving/campaigns')->assertUnauthorized();
        $this->getJson('/api/v1/member/giving/dashboard')->assertUnauthorized();
    }

    public function test_worship_planning_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/admin/worship-planning/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/admin/worship-planning/plans')->assertUnauthorized();
        $this->postJson('/api/v1/admin/worship-planning/rehearsals')->assertUnauthorized();
    }

    public function test_pastoral_routes_require_authentication_and_public_intent_is_validation_protected(): void
    {
        $this->getJson('/api/v1/admin/pastoral-care/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/member/pastoral-care/requests')->assertUnauthorized();
        $this->postJson('/api/v1/member/pastoral-care/requests')->assertUnauthorized();
        $this->postJson('/api/v1/public/giving/intents')->assertUnprocessable();
    }
}
