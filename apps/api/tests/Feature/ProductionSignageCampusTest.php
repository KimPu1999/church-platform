<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductionSignageCampusTest extends TestCase
{
    public function test_production_signage_and_campus_workspaces_require_authentication(): void
    {
        $this->getJson('/api/v1/admin/production/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/admin/signage/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/admin/campus/dashboard')->assertUnauthorized();
    }

    public function test_unknown_public_signage_code_does_not_expose_a_manifest(): void
    {
        $this->getJson('/api/v1/public/signage/unknown-screen/manifest?token=invalid')
            ->assertNotFound();
    }
}
