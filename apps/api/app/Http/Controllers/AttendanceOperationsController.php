<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\MemberAccountResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttendanceOperationsController extends Controller
{
    public function dashboard(Request $request)
    {
        $this->permission($request, 'attendance.view');
        $today = now()->toDateString();
        $sessionIds = DB::table('attendance_sessions')->whereDate('session_date', $today)->pluck('id');
        $records = DB::table('attendance_records')->whereIn('attendance_session_id', $sessionIds);
        return response()->json(['data' => [
            'today' => (clone $records)->whereIn('status', ['present', 'late'])->count(),
            'unique_members_today' => (clone $records)->whereIn('status', ['present', 'late'])->distinct('member_id')->count('member_id'),
            'first_time_visitors_today' => DB::table('attendance_visitor_visits')->whereIn('attendance_session_id', $sessionIds)->where('first_visit', true)->sum(DB::raw('1 + anonymous_count')),
            'family_groups_today' => DB::table('members')->whereIn('id', (clone $records)->whereIn('status', ['present', 'late'])->pluck('member_id'))->whereNotNull('family_id')->distinct('family_id')->count('family_id'),
            'pending_corrections' => DB::table('attendance_correction_requests')->whereIn('status', ['submitted', 'under_review'])->count(),
            'offline_pending_sync' => DB::table('attendance_offline_events')->where('status', 'pending')->count(),
            'active_members' => DB::table('members')->where('status', 'active')->whereNull('archived_at')->count(),
            'open_sessions' => DB::table('attendance_sessions')->whereIn('status', ['open', 'in_progress'])->count(),
            'stations' => DB::table('attendance_check_in_stations')->select('status', DB::raw('count(*) as total'))->groupBy('status')->get(),
            'recent_sessions' => DB::table('attendance_sessions')->leftJoin('attendance_types', 'attendance_types.id', '=', 'attendance_sessions.attendance_type_id')->select('attendance_sessions.id', 'attendance_sessions.session_code', 'attendance_sessions.session_name', 'attendance_sessions.session_date', 'attendance_sessions.status', 'attendance_types.name as service_type')->orderByDesc('attendance_sessions.session_date')->limit(8)->get(),
        ]]);
    }

    public function recurrences(Request $request)
    {
        $this->permission($request, 'attendance.view');
        return response()->json(['data' => DB::table('attendance_service_recurrences')->latest()->paginate(50)]);
    }

    public function storeRecurrence(Request $request)
    {
        $this->permission($request, 'attendance.create_session');
        $data = $request->validate([
            'attendance_type_id' => 'required|exists:attendance_types,id',
            'name' => 'required|string|max:180',
            'day_of_week' => 'required|integer|min:0|max:6',
            'starts_at' => 'required|date_format:H:i',
            'ends_at' => 'nullable|date_format:H:i|after:starts_at',
            'starts_on' => 'required|date',
            'ends_on' => 'nullable|date|after_or_equal:starts_on',
            'timezone' => 'nullable|string|max:60',
            'exceptions' => 'nullable|array',
        ]);
        $id = DB::table('attendance_service_recurrences')->insertGetId([...$data, 'created_by' => $request->user()->id, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('attendance_service_recurrences')->find($id)], 201);
    }

    public function generateRecurrenceSessions(Request $request, int $recurrence)
    {
        $this->permission($request, 'attendance.manage_recurrences');
        $rule = DB::table('attendance_service_recurrences')->where('id', $recurrence)->firstOrFail();
        $date = \Carbon\Carbon::parse($rule->starts_on, $rule->timezone)->startOfDay();
        $end = \Carbon\Carbon::parse($rule->ends_on ?: $rule->starts_on, $rule->timezone)->startOfDay();
        $exceptions = array_map('strval', json_decode($rule->exceptions ?: '[]', true) ?: []);
        $created = 0;
        while ($date <= $end) {
            if ((int) $date->dayOfWeek === (int) $rule->day_of_week && !in_array($date->toDateString(), $exceptions, true)) {
                $exists = DB::table('attendance_sessions')->where('recurrence_id', $rule->id)->whereDate('session_date', $date->toDateString())->exists();
                if (!$exists) {
                    $code = $this->nextSessionCode();
                    DB::table('attendance_sessions')->insert(['session_code' => $code, 'attendance_type_id' => $rule->attendance_type_id, 'recurrence_id' => $rule->id, 'session_name' => $rule->name, 'session_date' => $date->toDateString(), 'starts_at' => $rule->starts_at, 'ends_at' => $rule->ends_at, 'timezone' => $rule->timezone, 'status' => 'scheduled', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
                    $created++;
                }
            }
            $date->addDay();
        }
        return response()->json(['message' => 'Recurring attendance sessions generated.', 'created' => $created]);
    }

    public function stations(Request $request)
    {
        $this->permission($request, 'attendance.view');
        return response()->json(['data' => DB::table('attendance_check_in_stations')->latest()->paginate(50)]);
    }

    public function storeStation(Request $request)
    {
        $this->permission($request, 'attendance.manage_settings');
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'station_type' => 'required|in:main_entrance,side_entrance,reception,youth_entrance,children_desk',
            'building_id' => 'nullable|exists:church_buildings,id',
            'facility_id' => 'nullable|exists:facilities,id',
            'assigned_operator_id' => 'nullable|exists:users,id',
        ]);
        $id = DB::table('attendance_check_in_stations')->insertGetId([...$data, 'station_code' => 'STA-'.strtoupper(Str::random(8)), 'status' => 'offline', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('attendance_check_in_stations')->find($id)], 201);
    }

    public function digitalId(Request $request)
    {
        $member = app(MemberAccountResolver::class)->resolve($request->user());
        abort_unless($member, 404, 'No linked member profile.');
        $row = DB::table('attendance_digital_ids')->where('member_id', $member->id)->where('status', 'active')->where(function ($q) { $q->whereNull('expires_at')->orWhere('expires_at', '>', now()); })->latest()->first();
        if (!$row) {
            $token = Str::random(48);
            $id = DB::table('attendance_digital_ids')->insertGetId(['member_id' => $member->id, 'token_reference' => $token, 'token_hash' => hash('sha256', $token), 'issued_at' => now(), 'expires_at' => now()->addDays(365), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            $row = DB::table('attendance_digital_ids')->find($id);
        }
        return response()->json(['data' => ['member_no' => $member->member_no, 'name' => trim($member->first_name.' '.$member->last_name), 'status' => $member->status, 'token' => $row->token_reference, 'issued_at' => $row->issued_at, 'expires_at' => $row->expires_at]]);
    }

    public function rotateDigitalId(Request $request)
    {
        $member = app(MemberAccountResolver::class)->resolve($request->user());
        abort_unless($member, 404, 'No linked member profile.');
        DB::table('attendance_digital_ids')->where('member_id', $member->id)->where('status', 'active')->update(['status' => 'revoked', 'revoked_at' => now(), 'updated_at' => now()]);
        return $this->digitalId($request);
    }

    public function tokenCheckIn(Request $request)
    {
        $this->permission($request, 'attendance.qr_checkin');
        $data = $request->validate(['session_id' => 'required|exists:attendance_sessions,id', 'token' => 'required|string|max:160', 'idempotency_key' => 'nullable|string|max:120', 'source_device_reference' => 'nullable|string|max:120']);
        $digital = DB::table('attendance_digital_ids')->where('token_hash', hash('sha256', $data['token']))->where('token_reference', $data['token'])->where('status', 'active')->where(function ($q) { $q->whereNull('expires_at')->orWhere('expires_at', '>', now()); })->first();
        abort_unless($digital, 422, 'Invalid, expired or revoked digital ID.');
        $session = DB::table('attendance_sessions')->where('id', $data['session_id'])->firstOrFail();
        abort_unless(in_array($session->status, ['open', 'in_progress'], true), 422, 'Attendance session is not open.');
        $existing = DB::table('attendance_records')->where(['attendance_session_id' => $session->id, 'member_id' => $digital->member_id])->first();
        abort_if($existing && in_array($existing->status, ['present', 'late'], true), 409, 'This member has already checked in.');
        $values = ['status' => 'present', 'check_in_at' => now(), 'check_in_method' => 'digital_id', 'recorded_by' => $request->user()->id, 'source_device_reference' => $data['source_device_reference'] ?? null, 'idempotency_key' => $data['idempotency_key'] ?? null, 'updated_at' => now()];
        if ($existing) DB::table('attendance_records')->where('id', $existing->id)->update($values); else DB::table('attendance_records')->insert([...$values, 'attendance_session_id' => $session->id, 'member_id' => $digital->member_id, 'version' => 1, 'created_at' => now()]);
        return response()->json(['data' => ['member_id' => $digital->member_id, 'status' => 'present', 'method' => 'digital_id']]);
    }

    public function syncOffline(Request $request)
    {
        $this->permission($request, 'attendance.record');
        $data = $request->validate(['events' => 'required|array|max:200', 'events.*.event_reference' => 'required|string|max:120', 'events.*.idempotency_key' => 'required|string|max:120', 'events.*.session_id' => 'required|exists:attendance_sessions,id', 'events.*.member_id' => 'required|exists:members,id', 'events.*.captured_at' => 'required|date', 'events.*.station_id' => 'nullable|exists:attendance_check_in_stations,id', 'events.*.source_device_reference' => 'nullable|string|max:120']);
        $results = [];
        foreach ($data['events'] as $event) {
            $existing = DB::table('attendance_offline_events')->where('idempotency_key', $event['idempotency_key'])->first();
            if ($existing) { $results[] = ['event_reference' => $event['event_reference'], 'status' => $existing->status]; continue; }
            $status = 'accepted'; $reason = null;
            $session = DB::table('attendance_sessions')->where('id', $event['session_id'])->first();
            if (!$session || !in_array($session->status, ['open', 'in_progress'], true)) { $status = 'rejected'; $reason = 'Session is not open.'; }
            DB::transaction(function () use ($request, $event, $status, $reason, &$results) {
                DB::table('attendance_offline_events')->insert(['event_reference' => $event['event_reference'], 'idempotency_key' => $event['idempotency_key'], 'attendance_session_id' => $event['session_id'], 'member_id' => $event['member_id'], 'station_id' => $event['station_id'] ?? null, 'source_device_reference' => $event['source_device_reference'] ?? null, 'captured_at' => $event['captured_at'], 'synced_at' => now(), 'status' => $status, 'rejection_reason' => $reason, 'synced_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
                if ($status === 'accepted') {
                    $record = DB::table('attendance_records')->where(['attendance_session_id' => $event['session_id'], 'member_id' => $event['member_id']])->first();
                    if ($record && in_array($record->status, ['present', 'late'], true)) { DB::table('attendance_offline_events')->where('event_reference', $event['event_reference'])->update(['status' => 'duplicate', 'rejection_reason' => 'Attendance already exists.', 'updated_at' => now()]); $status = 'duplicate'; }
                    elseif ($record) DB::table('attendance_records')->where('id', $record->id)->update(['status' => 'present', 'check_in_at' => $event['captured_at'], 'check_in_method' => 'offline_sync', 'recorded_by' => $request->user()->id, 'offline_event_reference' => $event['event_reference'], 'source_device_reference' => $event['source_device_reference'] ?? null, 'updated_at' => now()]);
                    else DB::table('attendance_records')->insert(['attendance_session_id' => $event['session_id'], 'member_id' => $event['member_id'], 'status' => 'present', 'check_in_at' => $event['captured_at'], 'check_in_method' => 'offline_sync', 'recorded_by' => $request->user()->id, 'offline_event_reference' => $event['event_reference'], 'source_device_reference' => $event['source_device_reference'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
                }
                $results[] = ['event_reference' => $event['event_reference'], 'status' => $status];
            });
        }
        return response()->json(['data' => $results]);
    }

    public function followUps(Request $request)
    {
        $this->permission($request, 'attendance.view');
        return response()->json(['data' => DB::table('attendance_follow_ups')->leftJoin('members', 'members.id', '=', 'attendance_follow_ups.member_id')->select('attendance_follow_ups.*', 'members.member_no', 'members.first_name', 'members.last_name')->orderBy('due_date')->paginate(50)]);
    }

    public function storeFollowUp(Request $request)
    {
        $this->permission($request, 'attendance.record');
        $data = $request->validate(['member_id' => 'required|exists:members,id', 'attendance_session_id' => 'nullable|exists:attendance_sessions,id', 'assigned_to' => 'nullable|exists:users,id', 'due_date' => 'required|date', 'reason' => 'required|string|max:120', 'restricted_notes' => 'nullable|string|max:3000']);
        $id = DB::table('attendance_follow_ups')->insertGetId([...$data, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('attendance_follow_ups')->find($id)], 201);
    }

    public function memberAttendance(Request $request)
    {
        $member = app(MemberAccountResolver::class)->resolve($request->user());
        abort_unless($member, 404, 'No linked member profile.');
        $rows = DB::table('attendance_records')->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')->join('attendance_types', 'attendance_types.id', '=', 'attendance_sessions.attendance_type_id')->where('attendance_records.member_id', $member->id)->select('attendance_records.status', 'attendance_records.check_in_at', 'attendance_sessions.session_name', 'attendance_sessions.session_date', 'attendance_types.name as service_type')->latest('attendance_sessions.session_date')->paginate(30);
        return response()->json(['data' => $rows]);
    }

    private function permission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission to manage attendance.');
    }

    private function nextSessionCode(): string
    {
        $counter = DB::table('attendance_session_counters')->where('prefix', 'YBC-ATT-')->lockForUpdate()->first();
        DB::table('attendance_session_counters')->where('id', $counter->id)->update(['next_number' => $counter->next_number + 1, 'updated_at' => now()]);
        return $counter->prefix.str_pad((string) $counter->next_number, $counter->padding, '0', STR_PAD_LEFT);
    }
}
