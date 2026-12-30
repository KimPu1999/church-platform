<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class BrandingController extends Controller
{
    private const KEYS = ['church_name', 'short_name', 'platform_name', 'admin_name', 'member_name', 'primary_color', 'secondary_color', 'accent_color', 'background_color', 'card_color', 'text_color', 'dark_background_color', 'logo_url', 'dark_logo_url', 'favicon_url', 'login_background_url'];

    public function show(Request $request)
    {
        $this->authorize($request);
        return response()->json(['data' => $this->values()]);
    }

    public function update(Request $request)
    {
        $this->authorize($request);
        $data = $request->validate(['branding' => 'required|array']);
        foreach ($data['branding'] as $key => $value) {
            abort_unless(in_array($key, self::KEYS, true), 422, "Unsupported branding setting: {$key}");
            if (str_ends_with($key, '_color')) abort_unless(is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value), 422, "Invalid color for {$key}.");
            if (in_array($key, ['church_name', 'short_name', 'platform_name', 'admin_name', 'member_name'], true)) abort_unless(is_string($value) && trim($value) !== '' && mb_strlen($value) <= 180, 422, "Invalid value for {$key}.");
            if (str_ends_with($key, '_url') && $value !== null) abort_unless(is_string($value) && (str_starts_with($value, '/storage/') || filter_var($value, FILTER_VALIDATE_URL)), 422, "Invalid asset URL for {$key}.");
            DB::table('church_settings')->updateOrInsert(['key' => 'branding.'.$key], ['value' => json_encode($value), 'created_at' => now(), 'updated_at' => now()]);
        }
        Cache::forget('public:church');
        return response()->json(['data' => $this->values()]);
    }

    public function upload(Request $request)
    {
        $this->authorize($request);
        $data = $request->validate(['asset' => 'required|in:logo,dark_logo,favicon,login_background', 'file' => 'required|file|mimes:jpg,jpeg,png,webp|max:5120']);
        $path = $request->file('file')->store('branding', 'public');
        $url = Storage::disk('public')->url($path);
        DB::table('church_settings')->updateOrInsert(['key' => 'branding.'.$data['asset'].'_url'], ['value' => json_encode($url), 'created_at' => now(), 'updated_at' => now()]);
        Cache::forget('public:church');
        return response()->json(['data' => ['asset' => $data['asset'], 'url' => $url], 'message' => 'Brand asset uploaded.']);
    }

    private function values(): array
    {
        $stored = DB::table('church_settings')->whereIn('key', collect(self::KEYS)->map(fn ($key) => 'branding.'.$key)->all())->pluck('value', 'key')->map(fn ($value) => json_decode($value, true))->all();
        $defaults = ['church_name' => 'Yangon Baptist Church', 'short_name' => 'YBC', 'platform_name' => 'YBC Church Platform', 'admin_name' => 'YBC Admin Dashboard', 'member_name' => 'YBC Member Portal', 'primary_color' => '#C8102E', 'secondary_color' => '#A50D25', 'accent_color' => '#FFD000', 'background_color' => '#FFFFFF', 'card_color' => '#FFFFFF', 'text_color' => '#111111', 'dark_background_color' => '#111111', 'logo_url' => null, 'dark_logo_url' => null, 'favicon_url' => null, 'login_background_url' => null];
        foreach ($stored as $key => $value) $defaults[str_replace('branding.', '', $key)] = $value;
        return $defaults;
    }

    private function authorize(Request $request): void { abort_unless($request->user()?->hasPermission('settings.manage'), 403, 'You do not have permission to manage branding.'); }
}
