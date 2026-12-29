<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChurchSettingsController extends Controller
{
    public function show(Request $request)
    {
        $this->permission($request);
        return response()->json(['data' => DB::table('church_settings')->select('key', 'value', 'updated_at')->orderBy('key')->get()->mapWithKeys(fn ($row) => [$row->key => ['value' => json_decode($row->value, true), 'updated_at' => $row->updated_at]])]);
    }

    public function update(Request $request)
    {
        $this->permission($request);
        $data = $request->validate(['settings' => 'required|array|max:50']);
        foreach ($data['settings'] as $key => $value) {
            abort_if(!preg_match('/^[a-z][a-z0-9_.-]{1,80}$/', (string) $key), 422, 'Invalid setting key.');
            DB::table('church_settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value), 'updated_at' => now(), 'created_at' => now()]);
        }
        return $this->show($request);
    }

    private function permission(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('settings.manage'), 403, 'You do not have permission to manage church settings.');
    }
}
