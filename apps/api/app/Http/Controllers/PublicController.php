<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PublicController extends Controller
{
    private function collection($query, Request $request) { $perPage = min(max($request->integer('per_page', 12), 1), 50); return response()->json(['data' => $query->paginate($perPage)]); }
    private function item($query) { $item = $query->first(); abort_unless($item, 404, 'Public content not found.'); return response()->json(['data' => $item]); }

    public function church() { return response()->json(['data' => Cache::remember('public:church', 60, function () { $settings = DB::table('church_settings')->pluck('value', 'key')->map(fn ($value) => json_decode($value, true)); $branding = ['church_name' => 'Yangon Baptist Church', 'short_name' => 'YBC', 'platform_name' => 'YBC Church Platform', 'admin_name' => 'YBC Admin Dashboard', 'member_name' => 'YBC Member Portal', 'primary_color' => '#C8102E', 'secondary_color' => '#A50D25', 'accent_color' => '#FFD000', 'background_color' => '#FFFFFF', 'card_color' => '#FFFFFF', 'text_color' => '#111111', 'dark_background_color' => '#111111', 'logo_url' => null, 'dark_logo_url' => null, 'favicon_url' => null, 'login_background_url' => null]; foreach ($settings as $key => $value) if (str_starts_with($key, 'branding.')) $branding[str_replace('branding.', '', $key)] = $value; return ['branding' => $branding, 'settings' => $settings]; })]); }
    public function schedules() { return app(EventManagementController::class)->publicWorshipSchedules(); }
    public function announcements(Request $request) { $query = DB::table('announcements')->leftJoin('announcement_categories','announcement_categories.id','=','announcements.category_id')->whereIn('announcements.audience_type',['public'])->where(function($q){$q->where('announcements.publication_status','published')->orWhere(fn($x)=>$x->whereNull('announcements.publication_status')->where('announcements.status','published'));})->whereNotNull('announcements.published_at')->where(fn($q)=>$q->whereNull('announcements.expires_at')->orWhere('announcements.expires_at','>',now()))->select(['announcements.id','announcements.title','announcements.myanmar_title','announcements.slug','announcements.excerpt','announcements.body','announcements.cover_url','announcements.published_at','announcements.expires_at','announcement_categories.name as category'])->latest('announcements.published_at'); if ($request->filled('search')) $query->where(fn($q)=>$q->where('announcements.title','ilike','%'.$request->string('search').'%')->orWhere('announcements.myanmar_title','ilike','%'.$request->string('search').'%')); if ($request->filled('category')) $query->where('announcement_categories.slug', $request->string('category')); return $this->collection($query, $request); }
    public function announcement(string $slug) { return $this->item(DB::table('announcements')->leftJoin('announcement_categories','announcement_categories.id','=','announcements.category_id')->where('announcements.slug', $slug)->where('announcements.audience_type','public')->where('announcements.publication_status','published')->where(fn($q)=>$q->whereNull('announcements.expires_at')->orWhere('announcements.expires_at','>',now()))->select(['announcements.id','announcements.title','announcements.myanmar_title','announcements.slug','announcements.excerpt','announcements.body','announcements.cover_url','announcements.published_at','announcement_categories.name as category'])); }
    public function news(Request $request) { return $this->announcements($request); }
    public function newsArticle(string $slug) { return $this->announcement($slug); }
    public function events(Request $request) { return app(EventManagementController::class)->publicEvents($request); }
    public function event(string $slug) { return app(EventManagementController::class)->publicEvent($slug); }
    public function fellowships(Request $request) { return $this->collection(DB::table('fellowships')->select(['id','name','myanmar_name','slug','description','mission','vision','meeting_day','meeting_location','cover_url','status'])->where('is_public', true)->whereIn('status', ['active'])->orderBy('name'), $request); }
    public function fellowship(string $slug) { return $this->item(DB::table('fellowships')->select(['id','name','myanmar_name','slug','description','mission','vision','meeting_day','meeting_location','cover_url','status'])->where('slug', $slug)->where('is_public', true)->where('status', 'active')); }
    public function albums(Request $request) { return app(GalleryManagementController::class)->publicAlbums($request); }
    public function album(string $slug) { return app(GalleryManagementController::class)->publicAlbum($slug); }
    public function sermons(Request $request) { return app(SermonManagementController::class)->publicSermons($request); }
    public function sermon(string $slug) { return app(SermonManagementController::class)->publicSermon($slug); }
    public function leaders() { return response()->json(['data' => DB::table('leaders')->where('is_public', true)->orderBy('sort_order')->get()]); }
    public function contact(Request $request) { $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email:rfc|max:180', 'subject' => 'required|string|max:180', 'message' => 'required|string|max:5000', 'contact_consent' => 'accepted']); DB::table('contact_messages')->insert([...$data, 'status' => 'new', 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]); return response()->json(['message' => 'Your message has been received.'], 201); }
    public function prayerRequest(Request $request) { return app(PrayerRequestManagementController::class)->publicStore($request); }
}
