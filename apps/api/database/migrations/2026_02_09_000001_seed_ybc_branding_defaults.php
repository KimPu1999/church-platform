<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $defaults = [
            'branding.church_name' => 'Yangon Baptist Church',
            'branding.short_name' => 'YBC',
            'branding.platform_name' => 'YBC Church Platform',
            'branding.admin_name' => 'YBC Admin Dashboard',
            'branding.member_name' => 'YBC Member Portal',
            'branding.primary_color' => '#58152D',
            'branding.secondary_color' => '#350D20',
            'branding.accent_color' => '#C99A45',
            'branding.background_color' => '#FAF7F2',
            'branding.card_color' => '#FFFFFF',
            'branding.text_color' => '#222127',
            'branding.dark_background_color' => '#21131B',
            'branding.logo_url' => null,
            'branding.dark_logo_url' => null,
            'branding.favicon_url' => null,
            'branding.login_background_url' => null,
        ];

        foreach ($defaults as $key => $value) {
            DB::table('church_settings')->updateOrInsert(['key' => $key], [
                'value' => json_encode($value), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('church_settings')->whereIn('key', [
            'branding.church_name', 'branding.short_name', 'branding.platform_name', 'branding.admin_name', 'branding.member_name',
            'branding.primary_color', 'branding.secondary_color', 'branding.accent_color', 'branding.background_color',
            'branding.card_color', 'branding.text_color', 'branding.dark_background_color', 'branding.logo_url',
            'branding.dark_logo_url', 'branding.favicon_url', 'branding.login_background_url',
        ])->delete();
    }
};
