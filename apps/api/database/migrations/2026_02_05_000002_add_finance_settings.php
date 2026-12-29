<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('finance_settings')) Schema::create('finance_settings', function (Blueprint $t) {
            $t->id(); $t->string('key')->unique(); $t->json('value')->nullable(); $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        foreach (['default_currency' => 'MMK', 'currency_precision' => 2, 'church_timezone' => 'Asia/Yangon', 'accounting_basis' => 'accrual', 'financial_year_start' => '01-01', 'receipt_number_prefix' => 'GCC-RCPT'] as $key => $value) {
            DB::table('finance_settings')->insertOrIgnore(['key' => $key, 'value' => json_encode($value), 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Keep settings on rollback so configuration is never accidentally lost.
    }
};
