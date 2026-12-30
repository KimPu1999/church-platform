<?php

namespace Tests\Feature;

use Tests\TestCase;

class ArchiveKnowledgeAcademyTest extends TestCase
{
    public function test_archive_knowledge_academy_admin_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/admin/archive/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/admin/knowledge/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/admin/academy/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/admin/website/cms-overview')->assertUnauthorized();
    }

    public function test_member_library_and_academy_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/member/archive')->assertUnauthorized();
        $this->getJson('/api/v1/member/academy')->assertUnauthorized();
        $this->postJson('/api/v1/member/academy/courses/1/enroll')->assertUnauthorized();
    }
}
