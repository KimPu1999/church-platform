<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class YbcBrandingFoundationTest extends TestCase
{
    public function test_ybc_branding_defaults_and_authorized_api_are_present(): void
    {
        $root = dirname(__DIR__, 2);
        $migration = file_get_contents($root.'/database/migrations/2026_02_09_000001_seed_ybc_branding_defaults.php');
        $controller = file_get_contents($root.'/app/Http/Controllers/BrandingController.php');
        $routes = file_get_contents($root.'/routes/api.php');

        $this->assertStringContainsString("'branding.church_name' => 'Yangon Baptist Church'", $migration);
        $this->assertStringContainsString("'branding.primary_color' => '#58152D'", $migration);
        $this->assertStringContainsString("hasPermission('settings.manage')", $controller);
        $this->assertStringContainsString("mimes:jpg,jpeg,png,webp|max:5120", $controller);
        $this->assertStringContainsString("Route::post('/upload'", $routes);
    }
}
