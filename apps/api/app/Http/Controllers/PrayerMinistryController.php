<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PrayerMinistryController extends Controller
{
    public function dashboard(Request $request)
    {
        $this->permission($request, 'prayer.view_aggregate_reports');
        $q = DB::table('prayer_requests')->whereNull('archived_at');
        return response()->json(['data' => [
            'total_requests' => (clone $q)->count(),
            'new_today' => (clone $q)->whereDate('created_at', now()->toDateString())->count(),
            'pending_review' => (clone $q)->whereIn('status', ['submitted', 'under_review'])->count(),
            'active_requests' => (clone $q)->whereIn('status', ['approved', 'assigned', 'active', 'in_prayer', 'follow-up'])->count(),
            'answered_reports' => DB::table('prayer_answered_records')->whereIn('status', ['approved', 'published'])->count(),
            'active_teams' => DB::table('prayer_teams')->where('status', 'active')->count(),
            'upcoming_meetings' => DB::table('prayer_meetings')->where('starts_at', '>=', now())->where('status', 'scheduled')->count(),
            'open_chain_slots' => DB::table('prayer_chain_slots')->where('status', 'open')->where('starts_at', '>=', now())->count(),
            'follow_ups_due' => DB::table('prayer_follow_ups')->whereDate('follow_up_date', '<=', now()->addDays(7))->whereNull('next_follow_up_date')->count(),
            'recent_requests' => (clone $q)->select('id', 'request_number', 'title', 'status', 'visibility_level', 'created_at')->latest()->limit(10)->get(),
            'upcoming_meetings_list' => DB::table('prayer_meetings')->select('id', 'title', 'starts_at', 'location', 'status')->where('starts_at', '>=', now())->orderBy('starts_at')->limit(6)->get(),
        ]]);
    }

    public function categories(Request $request)
    {
        return response()->json(['data' => DB::table('prayer_request_categories')->where('status', 'active')->orderBy('display_order')->orderBy('name')->get()]);
    }

    public function storeCategory(Request $request)
    {
        $this->permission($request, 'prayer.manage_settings');
        $data = $request->validate(['name' => 'required|string|max:150', 'myanmar_name' => 'nullable|string|max:150', 'code' => 'required|string|max:60|unique:prayer_request_categories,code', 'description' => 'nullable|string|max:2000', 'parent_category_id' => 'nullable|exists:prayer_request_categories,id', 'display_order' => 'nullable|integer|min:0']);
        $id = DB::table('prayer_request_categories')->insertGetId([...$data, 'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('prayer_request_categories')->find($id)], 201);
    }

    public function updateCategory(Request $request, int $category)
    {
        $this->permission($request, 'prayer.manage_settings');
        $row = DB::table('prayer_request_categories')->where('id', $category)->firstOrFail();
        $data = $request->validate([
            'name' => 'sometimes|string|max:150',
            'myanmar_name' => 'nullable|string|max:150',
            'description' => 'nullable|string|max:2000',
            'parent_category_id' => 'nullable|integer',
            'display_order' => 'nullable|integer|min:0',
            'status' => 'nullable|in:active,archived',
        ]);
        if (isset($data['parent_category_id'])) {
            abort_if((int) $data['parent_category_id'] === $category, 422, 'A category cannot be its own parent.');
            abort_unless(DB::table('prayer_request_categories')->where('id', $data['parent_category_id'])->exists(), 422, 'Parent category not found.');
            $parent = (int) $data['parent_category_id'];
            $visited = [$category];
            while ($parent > 0) {
                abort_if(in_array($parent, $visited, true), 422, 'Circular category relationships are not allowed.');
                $visited[] = $parent;
                $parent = (int) (DB::table('prayer_request_categories')->where('id', $parent)->value('parent_category_id') ?? 0);
            }
        }
        DB::table('prayer_request_categories')->where('id', $row->id)->update([...$data, 'updated_at' => now()]);
        return response()->json(['data' => DB::table('prayer_request_categories')->find($category)]);
    }

    public function settings(Request $request)
    {
        $this->permission($request, 'prayer.manage_settings');
        return response()->json(['data' => DB::table('prayer_settings')->get()->mapWithKeys(fn ($row) => [$row->key => json_decode($row->value, true)])]);
    }

    public function updateSettings(Request $request)
    {
        $this->permission($request, 'prayer.manage_settings');
        $data = $request->validate(['settings' => 'required|array']);
        foreach ($data['settings'] as $key => $value) DB::table('prayer_settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value), 'updated_by' => $request->user()->id, 'updated_at' => now(), 'created_at' => now()]);
        return response()->json(['message' => 'Prayer ministry settings updated.']);
    }

    public function reviewRequest(Request $request, int $prayerRequest)
    {
        $this->permission($request, 'prayer.review');
        $row = DB::table('prayer_requests')->where('id', $prayerRequest)->firstOrFail();
        abort_if((int) $row->submitted_by === (int) $request->user()->id, 403, 'A requester cannot approve their own request.');
        $data = $request->validate(['decision' => 'required|in:approved,rejected,changes_requested', 'decision_reason' => 'nullable|string|max:2000']);
        $status = $data['decision'] === 'approved' ? 'approved' : ($data['decision'] === 'changes_requested' ? 'draft' : 'withdrawn');
        DB::transaction(function () use ($request, $row, $data, $status) {
            DB::table('prayer_approvals')->insert(['prayer_request_id' => $row->id, 'review_type' => 'request', 'submitted_by' => $row->submitted_by, 'reviewer_id' => $request->user()->id, 'decision' => $data['decision'], 'decision_reason' => $data['decision_reason'] ?? null, 'reviewed_version' => json_encode(['status' => $row->status]), 'decided_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('prayer_requests')->where('id', $row->id)->update(['status' => $status, 'review_status' => $data['decision'], 'updated_at' => now()]);
            DB::table('prayer_request_status_histories')->insert(['prayer_request_id' => $row->id, 'changed_by' => $request->user()->id, 'previous_status' => $row->status, 'new_status' => $status, 'reason_code' => $data['decision'], 'created_at' => now(), 'updated_at' => now()]);
        });
        return response()->json(['message' => 'Prayer request review recorded.', 'status' => $status]);
    }

    public function publishSummary(Request $request, int $prayerRequest)
    {
        $this->permission($request, 'prayer.review');
        $row = DB::table('prayer_requests')->where('id', $prayerRequest)->firstOrFail();
        abort_unless((bool) $row->sharing_consent, 422, 'Explicit sharing consent is required.');
        $data = $request->validate(['public_summary' => 'required|string|max:3000']);
        DB::table('prayer_requests')->where('id', $row->id)->update(['public_summary' => $data['public_summary'], 'public_summary_status' => 'published', 'public_published_at' => now(), 'public_withdrawn_at' => null, 'updated_at' => now()]);
        DB::table('prayer_approvals')->insert(['prayer_request_id' => $row->id, 'review_type' => 'public_sharing', 'submitted_by' => $row->submitted_by, 'reviewer_id' => $request->user()->id, 'decision' => 'approved', 'reviewed_version' => json_encode(['public_summary' => $data['public_summary']]), 'decided_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Approved public prayer summary published.']);
    }

    public function withdrawSummary(Request $request, int $prayerRequest)
    {
        $this->permission($request, 'prayer.review');
        DB::table('prayer_requests')->where('id', $prayerRequest)->update(['public_summary_status' => 'withdrawn', 'public_withdrawn_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Public prayer summary withdrawn.']);
    }

    public function publicRequests()
    {
        return response()->json(['data' => DB::table('prayer_requests')->where('public_summary_status', 'published')->whereNull('public_withdrawn_at')->whereNotNull('public_published_at')->select('request_number', 'title', 'public_summary', 'created_at', 'public_published_at')->latest('public_published_at')->paginate(20)]);
    }

    public function chains(Request $request)
    {
        $this->permission($request, 'prayer.manage_teams');
        return response()->json(['data' => DB::table('prayer_chain_schedules')->latest()->paginate(30)]);
    }

    public function storeChain(Request $request)
    {
        $this->permission($request, 'prayer.manage_teams');
        $data = $request->validate(['name' => 'required|string|max:180', 'description' => 'nullable|string|max:3000', 'chain_type' => 'required|in:daily,weekly,monthly,special_event,mission', 'starts_on' => 'required|date', 'ends_on' => 'nullable|date|after_or_equal:starts_on', 'timezone' => 'nullable|string|max:60']);
        $id = DB::table('prayer_chain_schedules')->insertGetId([...$data, 'chain_code' => 'PRC-'.strtoupper(Str::random(8)), 'created_by' => $request->user()->id, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('prayer_chain_schedules')->find($id)], 201);
    }

    public function generateSlots(Request $request, int $chain)
    {
        $this->permission($request, 'prayer.manage_teams');
        $data = $request->validate(['slot_minutes' => 'required|integer|min:15|max:1440']);
        $row = DB::table('prayer_chain_schedules')->where('id', $chain)->firstOrFail();
        $start = \Carbon\Carbon::parse($row->starts_on, $row->timezone)->startOfDay();
        $end = \Carbon\Carbon::parse($row->ends_on ?: $row->starts_on, $row->timezone)->endOfDay();
        $created = 0;
        while ($start < $end) {
            $slotEnd = (clone $start)->addMinutes($data['slot_minutes']);
            if ($slotEnd > $end) $slotEnd = $end;
            $created += DB::table('prayer_chain_slots')->insertOrIgnore(['chain_id' => $chain, 'starts_at' => $start, 'ends_at' => $slotEnd, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
            $start = $slotEnd;
        }
        return response()->json(['message' => 'Prayer chain slots generated.', 'created' => $created]);
    }

    public function confirmSlot(Request $request, int $slot)
    {
        $this->permission($request, 'prayer.view_assigned');
        $row = DB::table('prayer_chain_slots')->where('id', $slot)->firstOrFail();
        abort_unless($row->status === 'open', 422, 'This prayer slot is no longer available.');
        DB::table('prayer_chain_slots')->where('id', $slot)->update(['volunteer_id' => $request->user()->id, 'status' => 'confirmed', 'confirmed_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Prayer chain slot confirmed.']);
    }

    public function meetings(Request $request)
    {
        $this->permission($request, 'prayer.view_assigned');
        return response()->json(['data' => DB::table('prayer_meetings')->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->paginate(30)]);
    }

    public function storeMeeting(Request $request)
    {
        $this->permission($request, 'prayer.manage_teams');
        $data = $request->validate(['title' => 'required|string|max:180', 'description' => 'nullable|string|max:3000', 'starts_at' => 'required|date', 'ends_at' => 'nullable|date|after:starts_at', 'location' => 'nullable|string|max:180', 'visibility' => 'required|in:private,church_members']);
        $id = DB::table('prayer_meetings')->insertGetId([...$data, 'leader_id' => $request->user()->id, 'status' => 'scheduled', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('prayer_meetings')->find($id)], 201);
    }

    public function confidentialNote(Request $request, int $prayerRequest)
    {
        $this->permission($request, 'prayer.view_confidential');
        $request->validate(['note' => 'required|string|max:10000', 'visibility_scope' => 'required|in:pastoral,assigned_team']);
        $id = DB::table('prayer_confidential_notes')->insertGetId(['prayer_request_id' => $prayerRequest, 'author_id' => $request->user()->id, 'note_ciphertext' => Crypt::encryptString($request->string('note')->toString()), 'visibility_scope' => $request->string('visibility_scope')->toString(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('prayer_access_logs')->insert(['prayer_request_id' => $prayerRequest, 'user_id' => $request->user()->id, 'action' => 'confidential_note_created', 'access_scope' => $request->string('visibility_scope')->toString(), 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => ['id' => $id]], 201);
    }

    public function updateOwnRequest(Request $request, int $prayerRequest)
    {
        $row = DB::table('prayer_requests')->where('id', $prayerRequest)->where('submitted_by', $request->user()->id)->firstOrFail();
        abort_if(in_array($row->status, ['completed', 'withdrawn', 'archived'], true), 422, 'This prayer request can no longer be changed.');
        $data = $request->validate(['sharing_consent' => 'required|boolean', 'follow_up_consent' => 'required|boolean', 'visibility_level' => 'required|in:private_requester,pastor_only,assigned_team,approved_members,public_explicit']);
        if (!$data['sharing_consent'] && $row->public_summary_status === 'published') $data = [...$data, 'public_summary_status' => 'withdrawn', 'public_withdrawn_at' => now()];
        DB::table('prayer_requests')->where('id', $row->id)->update([...$data, 'updated_at' => now()]);
        return response()->json(['message' => 'Prayer request privacy preferences updated.']);
    }

    private function permission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission to manage prayer ministry.');
    }
}
