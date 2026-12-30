<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $replace = static function (mixed $value) use (&$replace): mixed {
            if (is_string($value)) return str_replace(['Grace Community Church', 'Grace Community'], ['Yangon Baptist Church', 'YBC'], $value);
            if (is_array($value)) return array_map($replace, $value);
            return $value;
        };

        foreach (['website_settings' => 'value', 'homepage_sections' => 'content', 'website_pages' => 'content_blocks'] as $table => $column) {
            if (!DB::getSchemaBuilder()->hasTable($table)) continue;
            foreach (DB::table($table)->select(['id', $column])->get() as $row) {
                $decoded = json_decode((string) $row->{$column}, true);
                if (json_last_error() !== JSON_ERROR_NONE) continue;
                $updated = $replace($decoded);
                if ($updated !== $decoded) DB::table($table)->where('id', $row->id)->update([$column => json_encode($updated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            }
        }

        if (DB::getSchemaBuilder()->hasTable('website_pages')) {
            DB::table('website_pages')->where('title', 'like', '%Grace Community Church%')->update(['title' => DB::raw("REPLACE(title, 'Grace Community Church', 'Yangon Baptist Church')")]);
        }
    }

    public function down(): void
    {
        // Public CMS edits are intentionally not reverted automatically.
    }
};
