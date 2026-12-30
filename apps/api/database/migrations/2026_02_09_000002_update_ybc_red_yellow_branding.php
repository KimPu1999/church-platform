<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        foreach ([
            'branding.primary_color' => '#C8102E',
            'branding.secondary_color' => '#A50D25',
            'branding.accent_color' => '#FFD000',
            'branding.background_color' => '#FFFFFF',
            'branding.card_color' => '#FFFFFF',
            'branding.text_color' => '#111111',
            'branding.dark_background_color' => '#111111',
        ] as $key => $value) {
            DB::table('church_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => json_encode($value), 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function down(): void
    {
        foreach ([
            'branding.primary_color' => '#58152D',
            'branding.secondary_color' => '#350D20',
            'branding.accent_color' => '#C99A45',
            'branding.background_color' => '#FAF7F2',
            'branding.card_color' => '#FFFFFF',
            'branding.text_color' => '#222127',
            'branding.dark_background_color' => '#21131B',
        ] as $key => $value) {
            DB::table('church_settings')->where('key', $key)->update(['value' => json_encode($value), 'updated_at' => now()]);
        }
    }
};
