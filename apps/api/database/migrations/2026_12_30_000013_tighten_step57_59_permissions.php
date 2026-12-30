<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $financeOfficer = DB::table('roles')->where('slug', 'finance_officer')->value('id');
        if (!$financeOfficer) return;
        $restricted = DB::table('permissions')->where(function ($q) { $q->where('slug', 'like', 'worship.%')->orWhere('slug', 'like', 'pastoral.%'); })->pluck('id');
        if ($restricted->isNotEmpty()) DB::table('permission_role')->where('role_id', $financeOfficer)->whereIn('permission_id', $restricted)->delete();
    }

    public function down(): void {}
};
