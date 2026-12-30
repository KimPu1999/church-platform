<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Event;
use App\Models\Member;
use App\Models\Sermon;
use App\Services\MemberAccountResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MemberPortalController extends Controller
{
    public function dashboard(Request $request)
    {
        $member = $this->member($request);
        $user = $request->user();
        $ministries = Schema::hasTable('ministry_members')
            ? DB::table('ministry_members')->where('member_id', $member->id)->where('status', 'active')->count()
            : 0;
        $academy = Schema::hasTable('academy_enrollments')
            ? DB::table('academy_enrollments')->where('user_id', $user->id)->whereIn('status', ['active', 'completed'])->get(['status'])
            : collect();
        $giving = Schema::hasTable('finance_donations')
            ? DB::table('finance_donations')->where('member_id', $member->id)->where('anonymous', false)->whereIn('status', ['verified', 'posted'])->sum('amount')
            : 0;
        $volunteerShifts = collect();
        if (Schema::hasTable('event_volunteer_assignments') && Schema::hasTable('event_volunteer_shifts') && Schema::hasTable('events')) {
            $volunteerShifts = DB::table('event_volunteer_assignments as a')
                ->join('event_volunteer_shifts as s', 's.id', '=', 'a.shift_id')
                ->join('events as e', 'e.id', '=', 's.event_id')
                ->where('a.member_id', $member->id)
                ->whereIn('a.status', ['assigned', 'confirmed'])
                ->where('s.starts_at', '>=', now())
                ->select(['s.id', 's.name', 's.starts_at', 's.ends_at', 's.location', 'e.title as event_title'])
                ->orderBy('s.starts_at')->limit(5)->get();
        }
        return response()->json(['data' => [
            'member' => $member, 'family' => $member->family,
            'membership_summary' => ['reference' => $member->member_no, 'status' => $member->status, 'joined_at' => $member->joined_at],
            'fellowships' => $member->fellowships()->with('fellowship')->get(),
            'ministry_assignments_count' => $ministries,
            'learning_summary' => ['active_courses' => $academy->where('status', 'active')->count(), 'completed_courses' => $academy->where('status', 'completed')->count()],
            'giving_summary' => ['confirmed_total' => $giving, 'currency' => 'MMK'],
            'upcoming_volunteer_shifts' => $volunteerShifts,
            'upcoming_events' => Event::where('starts_at', '>=', now())->whereIn('visibility', ['public', 'church_members'])->whereIn('status', ['published', 'approved'])->orderBy('starts_at')->limit(5)->get(),
            'recent_announcements' => Announcement::whereNull('archived_at')->where('publication_status', 'published')->whereIn('audience_type', ['public', 'church_members'])->latest('published_at')->limit(5)->get(),
            'recent_sermons' => Sermon::whereIn('visibility', ['public', 'church_members'])->whereIn('status', ['published', 'approved'])->latest('preached_on')->limit(5)->get(),
            'attendance_summary' => $this->attendanceSummary($member),
            'prayer_requests_count' => Schema::hasTable('prayer_requests') ? DB::table('prayer_requests')->where('submitted_by', $request->user()->id)->whereNull('archived_at')->count() : 0,
            'unread_notifications' => DB::table('notifications')->where('user_id', $request->user()->id)->whereNull('read_at')->count(),
        ]]);
    }

    public function profile(Request $request)
    {
        $member = $this->member($request)->load(['family', 'fellowships.fellowship']);
        return response()->json(['data' => ['member' => $member, 'user' => $request->user()->only(['id', 'name', 'email', 'phone', 'account_status', 'auth_role'])]]);
    }

    public function updateProfile(Request $request)
    {
        $member = $this->member($request);
        $data = $request->validate(['preferred_name' => 'nullable|string|max:120', 'myanmar_name' => 'nullable|string|max:120', 'phone' => 'nullable|string|max:30', 'address' => 'nullable|string|max:500']);
        $member->update($data);
        if (array_key_exists('phone', $data)) $request->user()->update(['phone' => $data['phone']]);
        return $this->profile($request);
    }

    public function digitalId(Request $request)
    {
        $member = $this->member($request);
        return response()->json(['data' => ['member_no' => $member->member_no, 'name' => trim($member->first_name.' '.$member->last_name), 'status' => $member->status, 'verification_code' => hash_hmac('sha256', (string) $member->id, config('app.key'))]]);
    }

    public function family(Request $request) { return response()->json(['data' => $this->member($request)->family?->load('members')]); }
    public function fellowships(Request $request) { return response()->json(['data' => $this->member($request)->fellowships()->with('fellowship')->get()]); }

    public function ministries(Request $request)
    {
        $member = $this->member($request);
        abort_unless(Schema::hasTable('ministry_members'), 404, 'Ministry records are not available.');
        return response()->json(['data' => DB::table('ministry_members')->join('ministries', 'ministries.id', '=', 'ministry_members.ministry_id')->where('ministry_members.member_id', $member->id)->where('ministry_members.status', 'active')->select('ministries.id', 'ministries.name', 'ministries.name_my', 'ministries.description', 'ministry_members.role', 'ministry_members.joined_on')->orderBy('ministries.name')->get()]);
    }

    public function giving(Request $request)
    {
        $member = $this->member($request);
        abort_unless(Schema::hasTable('finance_donations'), 404, 'Giving records are not available.');
        $rows = DB::table('finance_donations')->where('member_id', $member->id)->where('anonymous', false)->whereIn('status', ['submitted', 'approved', 'verified', 'posted', 'rejected'])->select(['id', 'reference', 'donation_date', 'amount', 'currency', 'donation_type', 'status', 'created_at'])->latest('donation_date')->paginate(25);
        $confirmed = DB::table('finance_donations')->where('member_id', $member->id)->where('anonymous', false)->whereIn('status', ['verified', 'posted'])->sum('amount');
        return response()->json(['data' => ['summary' => ['confirmed_total' => $confirmed, 'currency' => $rows->first()?->currency ?? 'MMK'], 'records' => $rows]]);
    }

    public function privacy(Request $request)
    {
        $member = $this->member($request);
        abort_unless(Schema::hasTable('member_privacy_preferences'), 404, 'Privacy preferences are not available.');
        $row = DB::table('member_privacy_preferences')->where('member_id', $member->id)->first();
        return response()->json(['data' => $row ?? ['directory_visible' => false, 'show_contact' => false, 'show_photo' => false]]);
    }

    public function updatePrivacy(Request $request)
    {
        $member = $this->member($request);
        $data = $request->validate(['directory_visible' => 'boolean', 'show_contact' => 'boolean', 'show_photo' => 'boolean']);
        DB::table('member_privacy_preferences')->updateOrInsert(['member_id' => $member->id], [...$data, 'updated_at' => now(), 'created_at' => now()]);
        return $this->privacy($request);
    }

    public function requestFamilyChange(Request $request)
    {
        $member = $this->member($request);
        $data = $request->validate(['request_type' => 'required|in:add_member,correction,remove_member', 'details' => 'required|string|max:3000']);
        abort_unless(Schema::hasTable('member_update_requests'), 404, 'Family requests are not available.');
        $id = DB::table('member_update_requests')->insertGetId(['member_id' => $member->id, 'requested_by' => $request->user()->id, 'requested_changes' => json_encode(['request_type' => $data['request_type'], 'details' => $data['details']]), 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('member_update_requests')->find($id)], 201);
    }

    public function attendance(Request $request)
    {
        $member = $this->member($request);
        if (Schema::hasTable('attendance_records') && Schema::hasTable('attendance_sessions')) {
            $query = DB::table('attendance_records')->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')->leftJoin('attendance_types', 'attendance_types.id', '=', 'attendance_sessions.attendance_type_id')->where('attendance_records.member_id', $member->id)->select('attendance_records.id', 'attendance_records.status', 'attendance_records.check_in_at', 'attendance_sessions.session_date as date', 'attendance_sessions.session_name as activity', 'attendance_types.name as activity_type')->latest('attendance_sessions.session_date');
            if ($request->filled('from')) $query->whereDate('attendance_sessions.session_date', '>=', $request->date('from'));
            if ($request->filled('to')) $query->whereDate('attendance_sessions.session_date', '<=', $request->date('to'));
            return response()->json(['data' => $query->paginate(min($request->integer('per_page', 25), 100))]);
        }
        return response()->json(['data' => DB::table('attendance')->where('member_id', $member->id)->latest()->paginate(25)]);
    }

    public function announcements(Request $request)
    {
        $query = Announcement::whereNull('archived_at')->where('publication_status', 'published')->whereIn('audience_type', ['public', 'church_members'])->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->latest('published_at');
        return response()->json(['data' => $query->paginate(min($request->integer('per_page', 20), 50))]);
    }

    public function events(Request $request)
    {
        $events = Event::where('starts_at', '>=', now())->whereIn('visibility', ['public', 'church_members'])->whereIn('status', ['published', 'approved'])->orderBy('starts_at')->paginate(min($request->integer('per_page', 20), 50));
        return response()->json(['data' => $events]);
    }

    public function registerEvent(Request $request, int $event)
    {
        $data = $request->validate(['participant_count' => 'nullable|integer|min:1|max:10', 'consent_status' => 'required|string|max:40']);
        $member = $this->member($request);
        $registration = DB::transaction(function () use ($request, $event, $member, $data) {
            $row = Event::whereKey($event)->whereIn('visibility', ['public', 'church_members'])->whereIn('status', ['published', 'approved'])->lockForUpdate()->firstOrFail();
            abort_if(DB::table('event_registrations')->where('event_id', $row->id)->where('user_id', $request->user()->id)->whereNotIn('status', ['cancelled', 'rejected'])->exists(), 422, 'You are already registered for this event.');
            $count = $data['participant_count'] ?? 1;
            $confirmed = DB::table('event_registrations')->where('event_id', $row->id)->whereIn('status', ['confirmed', 'attended'])->sum('participant_count');
            $full = $row->capacity && $confirmed + $count > $row->capacity;
            abort_if($full && !$row->waitlist_enabled, 422, 'This event is full and the waitlist is disabled.');
            $id = DB::table('event_registrations')->insertGetId(['registration_reference' => 'YBC-REG-'.strtoupper(Str::random(8)), 'event_id' => $row->id, 'member_id' => $member->id, 'user_id' => $request->user()->id, 'participant_count' => $count, 'status' => $full ? 'waitlisted' : 'confirmed', 'consent_status' => $data['consent_status'], 'created_at' => now(), 'updated_at' => now()]);
            return DB::table('event_registrations')->find($id);
        });
        return response()->json(['data' => $registration], 201);
    }

    public function sermons(Request $request)
    {
        return response()->json(['data' => Sermon::whereIn('visibility', ['public', 'church_members'])->whereIn('status', ['published', 'approved'])->latest('preached_on')->paginate(min($request->integer('per_page', 20), 50))]);
    }

    public function search(Request $request)
    {
        $term = trim($request->validate(['q' => 'required|string|min:2|max:80'])['q']);
        $like = '%'.$term.'%';

        return response()->json(['data' => [
            'announcements' => Announcement::whereNull('archived_at')->where('publication_status', 'published')
                ->whereIn('audience_type', ['public', 'church_members'])
                ->where(fn ($query) => $query->where('title', 'ilike', $like)->orWhere('excerpt', 'ilike', $like))
                ->latest('published_at')->limit(5)->get(['id', 'title', 'excerpt', 'published_at']),
            'events' => Event::where('starts_at', '>=', now())->whereIn('visibility', ['public', 'church_members'])
                ->whereIn('status', ['published', 'approved'])
                ->where(fn ($query) => $query->where('title', 'ilike', $like)->orWhere('description', 'ilike', $like)->orWhere('location', 'ilike', $like))
                ->orderBy('starts_at')->limit(5)->get(['id', 'title', 'starts_at', 'location']),
            'sermons' => Sermon::whereIn('visibility', ['public', 'church_members'])->whereIn('status', ['published', 'approved'])
                ->where(fn ($query) => $query->where('title', 'ilike', $like)->orWhere('speaker', 'ilike', $like)->orWhere('scripture_reference', 'ilike', $like))
                ->latest('preached_on')->limit(5)->get(['id', 'title', 'speaker', 'preached_on']),
        ]]);
    }

    public function support(Request $request) { return response()->json(['data' => DB::table('support_requests')->where('user_id', $request->user()->id)->latest()->paginate(20)]); }

    public function storeSupport(Request $request)
    {
        $data = $request->validate(['subject' => 'required|string|max:180', 'category' => 'nullable|string|max:80', 'message' => 'required|string|max:5000']);
        $id = DB::table('support_requests')->insertGetId([...$data, 'user_id' => $request->user()->id, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('support_requests')->find($id)], 201);
    }

    public function settings(Request $request)
    {
        $row = DB::table('member_portal_preferences')->where('user_id', $request->user()->id)->first();
        return response()->json(['data' => $row ?? ['language' => 'en', 'theme' => 'system', 'sidebar_collapsed' => false]]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate(['language' => 'nullable|in:en,my', 'theme' => 'nullable|in:light,dark,system', 'sidebar_collapsed' => 'nullable|boolean']);
        DB::table('member_portal_preferences')->updateOrInsert(['user_id' => $request->user()->id], [...$data, 'updated_at' => now(), 'created_at' => now()]);
        return $this->settings($request);
    }

    private function member(Request $request): Member
    {
        $user = $request->user();
        abort_unless($user && $user->account_status === 'active' && ($user->hasRole('church_member') || $user->hasRole('fellowship_leader')), 403, 'Active member portal access is required.');
        $member = app(MemberAccountResolver::class)->resolve($user);
        abort_unless($member, 404, 'Your account is not linked to a church member profile. Please contact the church office.');
        return $member;
    }

    private function attendanceSummary(Member $member): array
    {
        if (Schema::hasTable('attendance_records') && Schema::hasTable('attendance_sessions')) {
            $query = DB::table('attendance_records')->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')->where('attendance_records.member_id', $member->id);
            $series = (clone $query)->where('attendance_sessions.session_date', '>=', now()->subMonths(5)->startOfMonth())->selectRaw("DATE_TRUNC('month', attendance_sessions.session_date) as month, COUNT(*) as total, COUNT(*) FILTER (WHERE attendance_records.status IN ('present', 'checked_in')) as present")->groupByRaw("DATE_TRUNC('month', attendance_sessions.session_date)")->orderBy('month')->get();
            return ['total' => (clone $query)->count(), 'present' => (clone $query)->whereIn('attendance_records.status', ['present', 'checked_in'])->count(), 'recent' => (clone $query)->select('attendance_records.*')->latest('attendance_sessions.session_date')->limit(5)->get(), 'series' => $series];
        }
        $query = DB::table('attendance')->where('member_id', $member->id);
        $series = Schema::hasTable('events') ? DB::table('attendance')->join('events', 'events.id', '=', 'attendance.event_id')->where('attendance.member_id', $member->id)->where('events.starts_at', '>=', now()->subMonths(5)->startOfMonth())->selectRaw("DATE_TRUNC('month', events.starts_at) as month, COUNT(*) as total, COUNT(*) FILTER (WHERE attendance.status IN ('present', 'checked_in')) as present")->groupByRaw("DATE_TRUNC('month', events.starts_at)")->orderBy('month')->get() : collect();
        return ['total' => (clone $query)->count(), 'present' => (clone $query)->whereIn('status', ['present', 'checked_in'])->count(), 'recent' => (clone $query)->latest()->limit(5)->get(), 'series' => $series];
    }
}
