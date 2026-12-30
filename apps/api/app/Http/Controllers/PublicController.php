<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PublicController extends Controller
{
    private function collection($query, Request $request) { $perPage = min(max($request->integer('per_page', 12), 1), 50); return response()->json(['data' => $query->paginate($perPage)]); }
    private function item($query) { $item = $query->first(); abort_unless($item, 404, 'Public content not found.'); return response()->json(['data' => $item]); }

    public function church() { return response()->json(['data' => Cache::remember('public:church', 60, function () { $settings = DB::table('church_settings')->pluck('value', 'key')->map(fn ($value) => json_decode($value, true)); $branding = ['church_name' => 'Yangon Baptist Church', 'short_name' => 'YBC', 'platform_name' => 'YBC Church Platform', 'admin_name' => 'YBC Admin Dashboard', 'member_name' => 'YBC Member Portal', 'primary_color' => '#C8102E', 'secondary_color' => '#A50D25', 'accent_color' => '#FFD000', 'background_color' => '#FFFFFF', 'card_color' => '#FFFFFF', 'text_color' => '#111111', 'dark_background_color' => '#111111', 'logo_url' => null, 'dark_logo_url' => null, 'favicon_url' => null, 'login_background_url' => null]; foreach ($settings as $key => $value) if (str_starts_with($key, 'branding.')) $branding[str_replace('branding.', '', $key)] = $value; return ['branding' => $branding, 'settings' => $settings]; })]); }
    public function schedules() { return app(EventManagementController::class)->publicWorshipSchedules(); }
    public function worship() {
        $schedule = DB::table('worship_schedules')->where('is_public', true)->where('status', 'active')->orderBy('id')->get();
        $services = DB::table('worship_services')->whereIn('status', ['approved', 'scheduled', 'ready', 'live', 'completed'])->where('service_date', '>=', today())->orderBy('service_date')->orderBy('starts_at')->limit(12)->get();
        return response()->json(['data' => ['schedule' => $schedule, 'services' => $services]]);
    }
    public function worshipSchedule() { return response()->json(['data' => DB::table('worship_schedules')->where('is_public', true)->where('status', 'active')->orderBy('id')->get()]); }
    public function worshipService(string $slug) {
        $service = DB::table('worship_services')->where(fn ($q) => $q->where('slug', $slug)->orWhere('service_code', $slug))->whereIn('status', ['approved', 'scheduled', 'ready', 'live', 'completed'])->first();
        abort_unless($service, 404, 'Public worship service not found.');
        return response()->json(['data' => $service, 'order' => DB::table('worship_order_items')->where('service_id', $service->id)->where('visibility', 'public')->orderBy('display_order')->get(), 'sermon' => DB::table('worship_sermon_schedules')->leftJoin('sermons', 'sermons.id', '=', 'worship_sermon_schedules.sermon_id')->where('service_id', $service->id)->select(['worship_sermon_schedules.*', 'sermons.slug as sermon_slug'])->first(), 'scripture_readings' => DB::table('worship_scripture_readings')->where('service_id', $service->id)->where('status', 'planned')->get()]);
    }
    public function announcements(Request $request) { $query = DB::table('announcements')->leftJoin('announcement_categories','announcement_categories.id','=','announcements.category_id')->whereIn('announcements.audience_type',['public'])->where(function($q){$q->where('announcements.publication_status','published')->orWhere(fn($x)=>$x->whereNull('announcements.publication_status')->where('announcements.status','published'));})->whereNotNull('announcements.published_at')->where(fn($q)=>$q->whereNull('announcements.expires_at')->orWhere('announcements.expires_at','>',now()))->select(['announcements.id','announcements.title','announcements.myanmar_title','announcements.slug','announcements.excerpt','announcements.body','announcements.cover_url','announcements.published_at','announcements.expires_at','announcement_categories.name as category','announcement_categories.slug as category_slug'])->latest('announcements.published_at'); if ($request->filled('search')) $query->where(fn($q)=>$q->where('announcements.title','ilike','%'.$request->string('search').'%')->orWhere('announcements.myanmar_title','ilike','%'.$request->string('search').'%')); if ($request->filled('category')) $query->where('announcement_categories.slug', $request->string('category')); if ($request->filled('year')) $query->whereYear('announcements.published_at', $request->integer('year')); return $this->collection($query, $request); }
    public function announcement(string $slug) { return $this->item(DB::table('announcements')->leftJoin('announcement_categories','announcement_categories.id','=','announcements.category_id')->where('announcements.slug', $slug)->where('announcements.audience_type','public')->where('announcements.publication_status','published')->where(fn($q)=>$q->whereNull('announcements.expires_at')->orWhere('announcements.expires_at','>',now()))->select(['announcements.id','announcements.title','announcements.myanmar_title','announcements.slug','announcements.excerpt','announcements.body','announcements.cover_url','announcements.published_at','announcement_categories.name as category'])); }
    public function news(Request $request) { return $this->announcements($request); }
    public function newsArticle(string $slug) { return $this->announcement($slug); }
    public function events(Request $request) { return app(EventManagementController::class)->publicEvents($request); }
    public function event(string $slug) { return app(EventManagementController::class)->publicEvent($slug); }
    public function eventCategories() { return response()->json(['data' => DB::table('event_categories')->where('status', 'active')->orderBy('display_order')->orderBy('name')->get(['id', 'name', 'myanmar_name', 'code', 'description', 'icon', 'color'])]); }
    public function eventCalendar(Request $request) { $request->validate(['start_date' => 'required|date', 'end_date' => 'required|date|after_or_equal:start_date']); $query = DB::table('events')->leftJoin('event_categories', 'event_categories.id', '=', 'events.category_id')->leftJoin('event_venues', 'event_venues.id', '=', 'events.venue_id')->whereNull('events.archived_at')->where('events.status', 'published')->where('events.visibility', 'public')->where('events.is_public', true)->where('events.starts_at', '<=', $request->date('end_date')->endOfDay())->where(fn ($q) => $q->whereNull('events.ends_at')->orWhere('events.ends_at', '>=', $request->date('start_date')->startOfDay()))->select(['events.id', 'events.slug', 'events.title', 'events.title_my', 'events.starts_at', 'events.ends_at', 'events.location', 'event_categories.name as category', 'event_categories.color as category_color', 'event_venues.name as venue'])->orderBy('events.starts_at'); return response()->json(['data' => $query->get()]); }
    public function fellowships(Request $request) { return $this->collection(DB::table('fellowships')->select(['id','name','myanmar_name','slug','description','mission','vision','meeting_day','meeting_location','cover_url','status'])->where('is_public', true)->whereIn('status', ['active'])->orderBy('name'), $request); }
    public function fellowship(string $slug) { return $this->item(DB::table('fellowships')->select(['id','name','myanmar_name','slug','description','mission','vision','meeting_day','meeting_location','cover_url','status'])->where('slug', $slug)->where('is_public', true)->where('status', 'active')); }
    public function albums(Request $request) { return app(GalleryManagementController::class)->publicAlbums($request); }
    public function album(string $slug) { return app(GalleryManagementController::class)->publicAlbum($slug); }
    public function gallery(Request $request) {
        return response()->json(['data' => [
            'featured_albums' => app(GalleryManagementController::class)->featured($request)->getData(true)['data'] ?? [],
            'latest_albums' => app(GalleryManagementController::class)->publicAlbums($request)->getData(true)['data'] ?? [],
            'categories' => DB::table('gallery_categories')->where('status', 'active')->orderBy('display_order')->get(),
        ]]);
    }
    public function galleryPhoto(int $photo) {
        $row = DB::table('gallery_album_photos')->join('photo_albums', 'photo_albums.id', '=', 'gallery_album_photos.album_id')->leftJoin('media_assets', 'media_assets.id', '=', 'gallery_album_photos.media_asset_id')->where('gallery_album_photos.id', $photo)->where('gallery_album_photos.approval_status', 'approved')->where('gallery_album_photos.visibility', 'public_approved')->whereNull('gallery_album_photos.archived_at')->where('photo_albums.publication_status', 'published')->where('photo_albums.visibility', 'public_approved')->select(['gallery_album_photos.id','gallery_album_photos.caption','gallery_album_photos.caption_my','gallery_album_photos.alt_text','gallery_album_photos.alt_text_my','photo_albums.title as album_title','photo_albums.slug as album_slug','media_assets.id as media_id'])->first();
        abort_unless($row, 404, 'Public photo not found.');
        return response()->json(['data' => $row, 'media_url' => url('/api/v1/public/gallery/media/'.$row->media_id)]);
    }
    public function galleryVideos(Request $request) {
        $query = DB::table('sermons')->where('sermons.is_public', true)->where('sermons.status', 'published')->where(function ($q) { $q->whereNotNull('sermons.video_url')->orWhereExists(fn ($x) => $x->select(DB::raw(1))->from('sermon_media')->whereColumn('sermon_media.sermon_id', 'sermons.id')->where('sermon_media.media_type', 'video')->where('sermon_media.visibility', 'public')); })->select(['sermons.id','sermons.slug','sermons.title','sermons.title_my','sermons.description','sermons.thumbnail_url','sermons.video_url','sermons.preached_on','sermons.published_at'])->latest('sermons.published_at');
        if ($request->filled('search')) $query->where('sermons.title', 'ilike', '%'.$request->string('search').'%');
        return $this->collection($query, $request);
    }
    public function galleryVideo(string $slug) {
        $row = DB::table('sermons')->where('slug', $slug)->where('is_public', true)->where('status', 'published')->where(function ($q) { $q->whereNotNull('video_url')->orWhereExists(fn ($x) => $x->select(DB::raw(1))->from('sermon_media')->whereColumn('sermon_media.sermon_id', 'sermons.id')->where('sermon_media.media_type', 'video')->where('sermon_media.visibility', 'public')); })->first();
        abort_unless($row, 404, 'Public video not found.');
        return response()->json(['data' => $row, 'media' => DB::table('sermon_media')->where('sermon_id', $row->id)->where('media_type', 'video')->where('visibility', 'public')->get()]);
    }
    public function newsCategories() { return response()->json(['data' => DB::table('announcement_categories')->where('status', 'active')->orderBy('display_order')->get(['id','name','myanmar_name','slug','description','color'])]); }
    public function sermons(Request $request) { return app(SermonManagementController::class)->publicSermons($request); }
    public function sermon(string $slug) { return app(SermonManagementController::class)->publicSermon($slug); }
    public function bulletins(Request $request) { $query = DB::table('church_bulletins')->where('status', 'published')->whereNotNull('published_at')->when($request->filled('search'), fn ($q) => $q->where('title', 'ilike', '%'.$request->string('search').'%'))->orderByDesc('service_date')->select(['id', 'reference', 'title', 'service_date', 'published_at', 'content']); return $this->collection($query, $request); }
    public function bulletin(string $reference) { $row = DB::table('church_bulletins')->where('reference', $reference)->where('status', 'published')->whereNotNull('published_at')->select(['id', 'reference', 'title', 'service_date', 'published_at', 'content'])->first(); abort_unless($row, 404, 'Public bulletin not found.'); $row->content = $row->content ? json_decode($row->content, true) : null; return response()->json(['data' => $row]); }
    public function newsletters(Request $request) { $query = DB::table('church_newsletters')->where('status', 'published')->whereNotNull('published_at')->when($request->filled('search'), fn ($q) => $q->where('title', 'ilike', '%'.$request->string('search').'%'))->orderByDesc('publication_date')->select(['id', 'reference', 'title', 'issue_number', 'publication_date', 'language', 'published_at', 'content']); return $this->collection($query, $request); }
    public function newsletter(string $reference) { $row = DB::table('church_newsletters')->where('reference', $reference)->where('status', 'published')->whereNotNull('published_at')->select(['id', 'reference', 'title', 'issue_number', 'publication_date', 'language', 'published_at', 'content'])->first(); abort_unless($row, 404, 'Public newsletter not found.'); $row->content = $row->content ? json_decode($row->content, true) : null; return response()->json(['data' => $row]); }
    public function leaders() { return response()->json(['data' => DB::table('leaders')->where('is_public', true)->orderBy('sort_order')->get()]); }
    public function contact(Request $request) { $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email:rfc|max:180', 'phone' => 'nullable|string|max:40', 'subject' => 'required|string|max:180', 'category' => 'nullable|string|max:80', 'message' => 'required|string|max:5000', 'contact_consent' => 'accepted']); DB::table('contact_messages')->insert([...$data, 'status' => 'new', 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]); return response()->json(['message' => 'Your message has been received.'], 201); }
    public function prayerRequest(Request $request) { return app(PrayerRequestManagementController::class)->publicStore($request); }
}
