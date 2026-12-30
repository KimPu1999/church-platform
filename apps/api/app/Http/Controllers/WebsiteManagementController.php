<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class WebsiteManagementController extends Controller
{
    private array $sectionKeys = ['hero', 'welcome', 'services', 'announcements', 'events', 'ministries', 'fellowships', 'sermons', 'gallery', 'visit', 'contact'];

    private function churchId(Request $request): ?int
    {
        return $request->user()?->church_id;
    }

    private function scoped($query, ?int $churchId = null)
    {
        return $query->where(function ($q) use ($churchId) { $q->whereNull('church_id'); if ($churchId) $q->orWhere('church_id', $churchId); });
    }

    private function activity(Request $request, string $action, ?string $type = null, ?int $id = null, array $metadata = []): void
    {
        DB::table('website_activity')->insert(['church_id' => $this->churchId($request), 'user_id' => $request->user()?->id, 'action' => $action, 'entity_type' => $type, 'entity_id' => $id, 'metadata' => $metadata ? json_encode($metadata) : null, 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function dashboard(Request $request)
    {
        $count = fn (string $table, ?string $status = null) => $this->scoped(DB::table($table), $this->churchId($request))->when($status, fn ($q) => $q->where('status', $status))->count();
        $data = [
            'published_pages' => $count('website_pages', 'published'), 'draft_pages' => $count('website_pages', 'draft'),
            'published_announcements' => DB::table('announcements')->where('publication_status', 'published')->count(),
            'scheduled_announcements' => DB::table('announcements')->where('publication_status', 'scheduled')->count(),
            'upcoming_events' => DB::table('events')->where('starts_at', '>=', now())->count(),
            'gallery_albums' => DB::table('photo_albums')->count(), 'media_assets' => Schema::hasTable('media_assets') ? DB::table('media_assets')->count() : 0,
            'published_sermons' => DB::table('sermons')->where('is_public', true)->count(),
            'new_contact_messages' => DB::table('contact_messages')->where('status', 'new')->count(),
            'pending_visit_requests' => DB::table('visit_requests')->whereIn('status', ['new', 'assigned', 'in_progress'])->count(),
            'recent_activity' => DB::table('website_activity')->latest()->limit(10)->get(),
        ];
        return response()->json(['data' => $data]);
    }

    public function publicWebsite()
    {
        return response()->json(['data' => ['settings' => DB::table('website_settings')->where('status', 'published')->pluck('value', 'key')->map(fn ($value) => json_decode($value, true)), 'homepage' => DB::table('homepage_sections')->where('status', 'published')->where('is_enabled', true)->orderBy('sort_order')->get()->map(fn ($item) => tap($item, fn ($x) => $x->content = json_decode($x->content, true))), 'navigation' => DB::table('navigation_items')->where('status', 'published')->where('is_visible', true)->orderBy('menu')->orderBy('sort_order')->get(), 'services' => DB::table('worship_schedules')->where('is_public', true)->orderBy('day_of_week')->orderBy('starts_at')->get()]]);
    }

    public function publicHomepage() { return response()->json(['data' => DB::table('homepage_sections')->where('status', 'published')->where('is_enabled', true)->orderBy('sort_order')->get()->map(fn ($item) => tap($item, fn ($x) => $x->content = json_decode($x->content, true)))]); }
    public function publicNavigation(Request $request) { return response()->json(['data' => DB::table('navigation_items')->where('menu', $request->string('menu', 'header'))->where('status', 'published')->where('is_visible', true)->orderBy('sort_order')->get()]); }
    public function publicPage(string $slug) { $page = DB::table('website_pages')->where('slug', $slug)->where('visibility', 'public')->where('status', 'published')->where(fn ($q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', now()))->first(); abort_unless($page, 404, 'Public page not found.'); $page->content_blocks = json_decode($page->content_blocks, true); return response()->json(['data' => $page]); }
    public function publicMinistries() { abort_unless(Schema::hasTable('ministries'), 404); return response()->json(['data' => DB::table('ministries')->leftJoin('ministry_categories', 'ministry_categories.id', '=', 'ministries.category_id')->where('ministries.status', 'active')->orderBy('ministries.name')->get(['ministries.*', 'ministries.code as slug', 'ministry_categories.name as category_name', 'ministry_categories.name_my as category_name_my'])]); }
    public function publicMinistry(string $slug) { abort_unless(Schema::hasTable('ministries'), 404); $ministry = DB::table('ministries')->where('status', 'active')->where(fn ($query) => $query->where('code', $slug)->orWhere('id', is_numeric($slug) ? (int) $slug : 0))->first(); abort_unless($ministry, 404, 'Public ministry not found.'); $leaders = Schema::hasTable('ministry_leadership_terms') ? DB::table('ministry_leadership_terms')->join('members', 'members.id', '=', 'ministry_leadership_terms.member_id')->where('ministry_leadership_terms.ministry_id', $ministry->id)->where('ministry_leadership_terms.status', 'active')->select(['ministry_leadership_terms.role', 'members.first_name', 'members.last_name'])->get() : collect(); $events = Schema::hasTable('events') && $ministry->fellowship_id ? DB::table('events')->where('fellowship_id', $ministry->fellowship_id)->where('status', 'published')->where('is_public', true)->where('starts_at', '>=', now())->orderBy('starts_at')->limit(12)->get() : collect(); return response()->json(['data' => $ministry, 'leaders' => $leaders, 'events' => $events]); }
    public function publicMinistryEvents(string $slug) { $ministry = DB::table('ministries')->where('status', 'active')->where(fn ($q) => $q->where('code', $slug)->orWhere('id', is_numeric($slug) ? (int) $slug : 0))->firstOrFail(); $query = DB::table('events')->where('fellowship_id', $ministry->fellowship_id)->where('status', 'published')->where('is_public', true)->where('starts_at', '>=', now())->orderBy('starts_at'); return response()->json(['data' => $query->paginate(20)]); }
    public function publicMinistryLeaders(string $slug) { $ministry = DB::table('ministries')->where('status', 'active')->where(fn ($q) => $q->where('code', $slug)->orWhere('id', is_numeric($slug) ? (int) $slug : 0))->firstOrFail(); $leaders = DB::table('ministry_leadership_terms')->join('members', 'members.id', '=', 'ministry_leadership_terms.member_id')->where('ministry_id', $ministry->id)->where('ministry_leadership_terms.status', 'active')->select(['ministry_leadership_terms.role','members.first_name','members.last_name','ministry_leadership_terms.starts_on'])->get(); return response()->json(['data' => $leaders]); }
    public function publicMinistryInterest(Request $request, string $slug) { $ministry = DB::table('ministries')->where('status', 'active')->where(fn ($q) => $q->where('code', $slug)->orWhere('id', is_numeric($slug) ? (int) $slug : 0))->firstOrFail(); $data = $request->validate(['name' => 'required|string|max:160', 'email' => 'required|email|max:180', 'phone' => 'nullable|string|max:40', 'message' => 'nullable|string|max:2000']); abort_unless(Schema::hasTable('ministry_interest_requests'), 500, 'Ministry interest service is unavailable.'); DB::table('ministry_interest_requests')->insert($data + ['ministry_id' => $ministry->id, 'status' => 'new', 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]); return response()->json(['message' => 'Your ministry interest has been received.'], 201); }

    public function homepage(Request $request) { return response()->json(['data' => $this->scoped(DB::table('homepage_sections')->orderBy('sort_order'), $this->churchId($request))->get()->map(fn ($item) => tap($item, fn ($x) => $x->content = json_decode($x->content, true)))]); }

    public function updateHomepage(Request $request)
    {
        $data = $request->validate(['sections' => 'required|array|min:1', 'sections.*.section_key' => 'required|string|in:'.implode(',', $this->sectionKeys), 'sections.*.title' => 'nullable|string|max:220', 'sections.*.content' => 'nullable|array', 'sections.*.is_enabled' => 'boolean', 'sections.*.sort_order' => 'integer|min:0']);
        foreach ($data['sections'] as $position => $section) {
            $row = $this->scoped(DB::table('homepage_sections')->where('section_key', $section['section_key']), $this->churchId($request))->first();
            $values = ['title' => $section['title'] ?? null, 'content' => json_encode($section['content'] ?? []), 'is_enabled' => $section['is_enabled'] ?? true, 'sort_order' => $section['sort_order'] ?? (($position + 1) * 10), 'status' => 'draft', 'updated_by' => $request->user()->id, 'updated_at' => now()];
            if ($row) DB::table('homepage_sections')->where('id', $row->id)->update($values); else DB::table('homepage_sections')->insert($values + ['church_id' => $this->churchId($request), 'section_key' => $section['section_key'], 'created_at' => now()]);
        }
        $this->activity($request, 'homepage.updated', 'homepage');
        return $this->homepage($request);
    }

    public function publishHomepage(Request $request)
    {
        $this->scoped(DB::table('homepage_sections'), $this->churchId($request))->update(['status' => 'published', 'published_at' => now(), 'updated_at' => now()]);
        $this->activity($request, 'homepage.published', 'homepage');
        return response()->json(['message' => 'Homepage published.']);
    }

    public function settings(Request $request) { return response()->json(['data' => $this->scoped(DB::table('website_settings'), $this->churchId($request))->get()->mapWithKeys(fn ($item) => [$item->key => json_decode($item->value, true)])]); }

    public function updateSettings(Request $request)
    {
        $data = $request->validate(['settings' => 'required|array']);
        foreach ($data['settings'] as $key => $value) {
            abort_unless(is_string($key) && preg_match('/^[a-z][a-z0-9_.-]{1,80}$/', $key) && is_array($value), 422, 'Invalid website setting.');
            $row = $this->scoped(DB::table('website_settings')->where('key', $key), $this->churchId($request))->first();
            $values = ['value' => json_encode($value), 'status' => 'draft', 'updated_at' => now()];
            if ($row) {
                DB::table('website_settings')->where('id', $row->id)->update($values);
                $settingId = $row->id;
            } else {
                $settingId = DB::table('website_settings')->insertGetId($values + ['church_id' => $this->churchId($request), 'key' => $key, 'created_at' => now()]);
            }
            DB::table('website_setting_versions')->insert(['website_setting_id' => $settingId, 'value' => json_encode($value), 'version' => ((int) DB::table('website_setting_versions')->where('website_setting_id', $settingId)->max('version')) + 1, 'status' => 'draft', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->activity($request, 'website.settings.updated', 'settings');
        return $this->settings($request);
    }

    public function navigation(Request $request) { return response()->json(['data' => $this->scoped(DB::table('navigation_items')->orderBy('menu')->orderBy('sort_order'), $this->churchId($request))->get()]); }

    public function storeNavigation(Request $request)
    {
        $data = $request->validate(['menu' => 'required|string|in:header,footer,mobile', 'label' => 'required|string|max:120', 'label_my' => 'nullable|string|max:120', 'link_type' => 'required|in:internal,external', 'target_url' => 'required|string|max:500', 'parent_id' => 'nullable|exists:navigation_items,id', 'sort_order' => 'integer|min:0', 'is_visible' => 'boolean']);
        if ($data['link_type'] === 'internal') abort_unless(Str::startsWith($data['target_url'], '/'), 422, 'Internal links must start with /.');
        $id = DB::table('navigation_items')->insertGetId($data + ['church_id' => $this->churchId($request), 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        $this->activity($request, 'navigation.created', 'navigation', $id);
        return response()->json(['data' => DB::table('navigation_items')->find($id)], 201);
    }

    public function updateNavigation(Request $request, int $id)
    {
        $data = $request->validate(['label' => 'sometimes|string|max:120', 'label_my' => 'nullable|string|max:120', 'target_url' => 'sometimes|string|max:500', 'sort_order' => 'sometimes|integer|min:0', 'is_visible' => 'sometimes|boolean', 'status' => 'sometimes|in:draft,published,archived']);
        if (isset($data['target_url'])) abort_unless(!Str::startsWith($data['target_url'], 'http') || Str::startsWith($data['target_url'], '/'), 422, 'Invalid navigation URL.');
        $item = $this->scoped(DB::table('navigation_items'), $this->churchId($request))->where('id', $id)->first(); abort_unless($item, 404);
        DB::table('navigation_items')->where('id', $id)->update($data + ['updated_at' => now()]); $this->activity($request, 'navigation.updated', 'navigation', $id); return response()->json(['data' => DB::table('navigation_items')->find($id)]);
    }

    public function pages(Request $request) { return response()->json(['data' => $this->scoped(DB::table('website_pages')->latest(), $this->churchId($request))->paginate(min($request->integer('per_page', 20), 50))]); }

    public function storePage(Request $request)
    {
        $data = $request->validate(['title' => 'required|string|max:220', 'slug' => 'nullable|string|max:220', 'content_blocks' => 'required|array', 'cover_url' => 'nullable|url|max:500', 'seo_title' => 'nullable|string|max:220', 'seo_description' => 'nullable|string|max:500', 'visibility' => 'required|in:public,members_only', 'publish_at' => 'nullable|date']);
        $slug = Str::slug($data['slug'] ?? $data['title']); abort_if($this->scoped(DB::table('website_pages')->where('slug', $slug), $this->churchId($request))->exists(), 422, 'This page slug already exists.');
        $id = DB::table('website_pages')->insertGetId([...$data, 'slug' => $slug, 'content_blocks' => json_encode($data['content_blocks']), 'status' => 'draft', 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id, 'church_id' => $this->churchId($request), 'created_at' => now(), 'updated_at' => now()]);
        $this->activity($request, 'page.created', 'website_page', $id); return response()->json(['data' => DB::table('website_pages')->find($id)], 201);
    }

    public function publishPage(Request $request, int $id) { $page = $this->scoped(DB::table('website_pages'), $this->churchId($request))->where('id', $id)->first(); abort_unless($page, 404); DB::table('website_pages')->where('id', $id)->update(['status' => 'published', 'published_at' => now(), 'updated_by' => $request->user()->id, 'updated_at' => now()]); $this->activity($request, 'page.published', 'website_page', $id); return response()->json(['message' => 'Page published.']); }

    public function contactMessages(Request $request) { return response()->json(['data' => DB::table('contact_messages')->latest()->paginate(min($request->integer('per_page', 20), 50))]); }
    public function visitRequests(Request $request) { return response()->json(['data' => DB::table('visit_requests')->latest()->paginate(min($request->integer('per_page', 20), 50))]); }
    public function storeVisitRequest(Request $request) { $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'nullable|email|max:180', 'phone' => 'nullable|string|max:30', 'requested_date' => 'required|date|after_or_equal:today', 'selected_service' => 'nullable|string|max:180', 'visitor_count' => 'nullable|integer|min:1|max:50', 'first_time_visitor' => 'nullable|boolean', 'preferred_language' => 'nullable|in:en,my,bilingual', 'message' => 'nullable|string|max:2000', 'accessibility_assistance' => 'nullable|string|max:1000', 'contact_consent' => 'accepted']); DB::table('visit_requests')->insert($data + ['visitor_count' => $data['visitor_count'] ?? 1, 'first_time_visitor' => $data['first_time_visitor'] ?? true, 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]); return response()->json(['message' => 'Your visit request has been received.', 'reference' => 'YBC-VISIT-'.strtoupper(\Illuminate\Support\Str::random(8)), 'status' => 'new'], 201); }
}
