<?php

namespace Tests\Feature;

use Tests\TestCase;

class CrmEventOperationsTest extends TestCase
{
    public function test_crm_admin_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/admin/crm/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/admin/crm/visitors')->assertUnauthorized();
        $this->getJson('/api/v1/admin/crm/journeys')->assertUnauthorized();
    }

    public function test_event_operations_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/admin/events-operations/dashboard')->assertUnauthorized();
        $this->postJson('/api/v1/admin/events-operations/checkin')->assertUnauthorized();
        $this->getJson('/api/v1/member/events/registered')->assertUnauthorized();
        $this->postJson('/api/v1/member/events/1/feedback')->assertUnauthorized();
    }

    public function test_public_visitor_intake_requires_explicit_contact_consent(): void
    {
        $this->postJson('/api/v1/public/crm/visitors', ['full_name' => 'Visitor'])->assertUnprocessable();
    }
}
