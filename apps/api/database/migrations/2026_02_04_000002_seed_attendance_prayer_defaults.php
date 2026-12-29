<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $attendanceTypes = [
            ['Sunday Morning Worship', 'SUNDAY_MORNING', 'worship'],
            ['Sunday Evening Worship', 'SUNDAY_EVENING', 'worship'],
            ['Youth Service', 'YOUTH_SERVICE', 'fellowship'],
            ['Women Fellowship', 'WOMEN_FELLOWSHIP', 'fellowship'],
            ['Men Fellowship', 'MEN_FELLOWSHIP', 'fellowship'],
            ['Christmas Service', 'CHRISTMAS_SERVICE', 'event'],
            ['Easter Service', 'EASTER_SERVICE', 'event'],
            ['Thanksgiving Service', 'THANKSGIVING_SERVICE', 'event'],
        ];
        foreach ($attendanceTypes as $index => [$name, $code, $category]) {
            DB::table('attendance_types')->insertOrIgnore([
                'name' => $name,
                'code' => $code,
                'category' => $category,
                'status' => 'active',
                'display_order' => 20 + $index,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $categories = [
            ['Thanksgiving', 'THANKSGIVING'],
            ['Health and Healing', 'HEALTH_HEALING'],
            ['Spiritual Guidance', 'SPIRITUAL_GUIDANCE'],
            ['Financial Difficulties', 'FINANCIAL_DIFFICULTIES'],
            ['Mission Work', 'MISSION_WORK'],
            ['Church Ministry', 'CHURCH_MINISTRY'],
            ['Grief and Bereavement', 'GRIEF_BEREAVEMENT'],
        ];
        foreach ($categories as $index => [$name, $code]) {
            if (DB::table('prayer_request_categories')->where('code', $code)->exists()) continue;
            DB::table('prayer_request_categories')->insert([
                'name' => $name,
                'code' => $code,
                'slug' => strtolower(str_replace('_', '-', $code)),
                'display_order' => 20 + $index,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Seeded records are intentionally retained so an application rollback
        // never deletes an attendance type or prayer category selected by staff.
    }
};
