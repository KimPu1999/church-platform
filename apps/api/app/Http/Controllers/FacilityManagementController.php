<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FacilityManagementController extends Controller
{
    public function dashboard(Request $request)
    {
        $this->allow($request, 'facilities.dashboard.view');
        return response()->json(['data' => [
            'total_venues' => DB::table('facilities')->where('status', '!=', 'archived')->count(),
            'available_venues_now' => DB::table('facilities')->where('status', 'available')->count(),
            'active_bookings' => DB::table('facility_booking_requests')->whereIn('status', ['approved', 'confirmed', 'in_progress'])->count(),
            'bookings_this_week' => DB::table('facility_booking_requests')->whereBetween('starts_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'pending_booking_approvals' => DB::table('facility_booking_requests')->where('approval_status', 'pending')->count(),
            'equipment_available' => DB::table('church_assets')->where('lifecycle_status', 'active')->whereNotIn('condition_status', ['damaged', 'under_repair'])->count(),
            'equipment_checked_out' => DB::table('facility_equipment_reservations')->where('status', 'checked_out')->count(),
            'overdue_equipment_returns' => DB::table('facility_equipment_reservations')->where('status', 'checked_out')->where('return_at', '<', now())->count(),
            'open_maintenance_requests' => DB::table('maintenance_requests')->whereNotIn('status', ['completed', 'cancelled', 'rejected'])->count(),
            'venues_under_maintenance' => DB::table('facilities')->where('status', 'under_maintenance')->count(),
            'today_schedule' => DB::table('facility_booking_requests')->join('facilities', 'facilities.id', '=', 'facility_booking_requests.facility_id')->whereDate('starts_at', today())->whereNotIn('facility_booking_requests.status', ['cancelled', 'rejected'])->select(['facility_booking_requests.id', 'event_title', 'starts_at', 'ends_at', 'facility_booking_requests.status', 'facilities.name as venue_name'])->orderBy('starts_at')->get(),
        ]]);
    }

    public function venues(Request $request)
    {
        $this->allow($request, 'facilities.venues.manage');
        $q = DB::table('facilities')->select(['id', 'code', 'name', 'facility_type', 'room_type', 'building_id', 'floor_id', 'capacity', 'accessibility_information', 'status', 'public_visible', 'created_at']);
        foreach (['status', 'facility_type', 'room_type'] as $filter) if ($request->filled($filter)) $q->where($filter, $request->input($filter));
        if ($request->filled('min_capacity')) $q->where('capacity', '>=', $request->integer('min_capacity'));
        if ($request->filled('search')) $q->where('name', 'ilike', '%'.$request->string('search')->toString().'%');
        return response()->json(['data' => $q->latest()->paginate($this->perPage($request))]);
    }

    public function storeVenue(Request $request)
    {
        $this->allow($request, 'facilities.venues.manage');
        $data = $request->validate(['code' => 'required|string|max:40|unique:facilities,code', 'name' => 'required|string|max:180', 'facility_type' => 'nullable|string|max:60', 'room_type' => 'nullable|string|max:60', 'building_id' => 'nullable|exists:church_buildings,id', 'floor_id' => 'nullable|exists:facility_floors,id', 'capacity' => 'nullable|integer|min:0', 'accessibility_information' => 'nullable|string|max:2000', 'booking_rules' => 'nullable|string|max:3000', 'setup_buffer_minutes' => 'nullable|integer|min:0|max:1440', 'cleanup_buffer_minutes' => 'nullable|integer|min:0|max:1440', 'responsible_department' => 'nullable|string|max:180', 'public_visible' => 'nullable|boolean']);
        $id = DB::table('facilities')->insertGetId([...$data, 'facility_type' => $data['facility_type'] ?? 'room', 'status' => 'available', 'public_visible' => $data['public_visible'] ?? false, 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'venue_created', 'facilities', $id);
        return response()->json(['data' => DB::table('facilities')->where('id', $id)->first()], 201);
    }

    public function availability(Request $request)
    {
        $this->allow($request, 'facilities.bookings.request');
        $from = $request->date('from')?->startOfDay() ?? today()->startOfDay(); $to = $request->date('to')?->endOfDay() ?? today()->endOfMonth();
        return response()->json(['data' => DB::table('facility_booking_requests')->join('facilities', 'facilities.id', '=', 'facility_booking_requests.facility_id')->whereBetween('starts_at', [$from, $to])->whereNotIn('facility_booking_requests.status', ['cancelled', 'rejected'])->select(['facility_booking_requests.id', 'facility_id', 'event_title', 'starts_at', 'ends_at', 'facility_booking_requests.status', 'facilities.name as venue_name'])->orderBy('starts_at')->get()]);
    }

    public function bookings(Request $request)
    {
        $this->allow($request, 'facilities.bookings.manage');
        $q = DB::table('facility_booking_requests')->join('facilities', 'facilities.id', '=', 'facility_booking_requests.facility_id')->select(['facility_booking_requests.id', 'reference', 'event_title', 'event_category', 'ministry_name', 'starts_at', 'ends_at', 'approval_status', 'facility_booking_requests.status', 'facility_booking_requests.requested_by', 'facilities.name as venue_name', 'facility_booking_requests.created_at']);
        foreach (['status', 'approval_status', 'facility_id', 'ministry_name'] as $filter) if ($request->filled($filter)) $q->where('facility_booking_requests.'.$filter, $request->input($filter));
        return response()->json(['data' => $q->orderBy('starts_at')->paginate($this->perPage($request))]);
    }

    public function memberBookings(Request $request)
    {
        $this->allow($request, 'facilities.bookings.request');
        return response()->json(['data' => DB::table('facility_booking_requests')->join('facilities', 'facilities.id', '=', 'facility_booking_requests.facility_id')->where('requested_by', $request->user()->id)->select(['facility_booking_requests.id', 'reference', 'event_title', 'starts_at', 'ends_at', 'approval_status', 'facility_booking_requests.status', 'facilities.name as venue_name'])->latest()->paginate($this->perPage($request))]);
    }

    public function storeBooking(Request $request)
    {
        $this->allow($request, 'facilities.bookings.request');
        $data = $request->validate(['facility_id' => 'required|exists:facilities,id', 'event_id' => 'nullable|exists:events,id', 'event_title' => 'required|string|max:220', 'event_category' => 'nullable|string|max:100', 'ministry_name' => 'nullable|string|max:180', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at', 'timezone' => 'nullable|string|max:80', 'expected_attendance' => 'nullable|integer|min:1', 'setup_requirements' => 'nullable|string|max:3000', 'cleanup_requirements' => 'nullable|string|max:3000', 'accessibility_needs' => 'nullable|string|max:2000', 'contact_details' => 'nullable|string|max:500']);
        $id = DB::transaction(function () use ($request, $data) {
            $facility = DB::table('facilities')->where('id', $data['facility_id'])->lockForUpdate()->firstOrFail();
            abort_unless($facility->status === 'available', 422, 'This venue is not currently available.');
            $this->assertNoConflict($data['facility_id'], $data['starts_at'], $data['ends_at']);
            abort_if($facility->capacity && !empty($data['expected_attendance']) && $data['expected_attendance'] > $facility->capacity, 422, 'Expected attendance exceeds venue capacity.');
            return DB::table('facility_booking_requests')->insertGetId([...$data, 'reference' => 'YBC-FAC-'.Str::upper(Str::random(8)), 'requested_by' => $request->user()->id, 'approval_status' => 'pending', 'status' => 'submitted', 'timezone' => $data['timezone'] ?? 'Asia/Yangon', 'created_at' => now(), 'updated_at' => now()]);
        });
        $this->audit($request, 'booking_submitted', 'facility_booking_requests', $id);
        return response()->json(['data' => DB::table('facility_booking_requests')->where('id', $id)->first()], 201);
    }

    public function reviewBooking(Request $request, int $booking)
    {
        $this->allow($request, 'facilities.bookings.approve');
        $data = $request->validate(['decision' => 'required|in:approved,rejected,changes_requested', 'comments' => 'nullable|string|max:2000']);
        $row = DB::transaction(function () use ($request, $booking, $data) {
            $bookingRow = DB::table('facility_booking_requests')->where('id', $booking)->lockForUpdate()->firstOrFail();
            abort_if($bookingRow->requested_by === $request->user()->id, 403, 'Independent booking review is required.');
            if ($data['decision'] === 'approved') $this->assertNoConflict($bookingRow->facility_id, $bookingRow->starts_at, $bookingRow->ends_at, $booking);
            DB::table('facility_booking_requests')->where('id', $booking)->update(['approval_status' => $data['decision'], 'status' => $data['decision'] === 'approved' ? 'confirmed' : ($data['decision'] === 'rejected' ? 'rejected' : 'under_review'), 'approved_by' => $request->user()->id, 'updated_at' => now()]);
            DB::table('facility_booking_approvals')->insert(['booking_id' => $booking, 'reviewed_by' => $request->user()->id, 'decision' => $data['decision'], 'comments' => $data['comments'] ?? null, 'reviewed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            if ($data['decision'] === 'approved') DB::table('facility_event_logistics')->insert(['booking_id' => $booking, 'status' => 'planning', 'created_at' => now(), 'updated_at' => now()]);
            return DB::table('facility_booking_requests')->where('id', $booking)->first();
        });
        $this->audit($request, 'booking_'.$data['decision'], 'facility_booking_requests', $booking);
        return response()->json(['data' => $row]);
    }

    public function cancelBooking(Request $request, int $booking)
    {
        $this->allow($request, 'facilities.bookings.manage');
        $row = DB::table('facility_booking_requests')->where('id', $booking)->firstOrFail();
        abort_unless($row->requested_by === $request->user()->id || $request->user()->hasPermission('facilities.bookings.approve'), 403, 'You cannot cancel this booking.');
        DB::table('facility_booking_requests')->where('id', $booking)->update(['status' => 'cancelled', 'updated_at' => now()]);
        $this->audit($request, 'booking_cancelled', 'facility_booking_requests', $booking);
        return response()->json(['message' => 'Booking cancelled.']);
    }

    public function equipment(Request $request)
    {
        $this->allow($request, 'facilities.equipment.view');
        return response()->json(['data' => DB::table('church_assets')->where('lifecycle_status', 'active')->whereNotIn('condition_status', ['retired'])->select(['id', 'asset_number', 'name', 'asset_type', 'manufacturer', 'model', 'serial_number', 'condition_status', 'location_id', 'ministry_id'])->latest()->paginate($this->perPage($request))]);
    }

    public function reservations(Request $request)
    {
        $this->allow($request, 'facilities.equipment.reserve');
        return response()->json(['data' => DB::table('facility_equipment_reservations')->join('church_assets', 'church_assets.id', '=', 'facility_equipment_reservations.asset_id')->select(['facility_equipment_reservations.*', 'church_assets.name as asset_name', 'church_assets.asset_number'])->latest('pickup_at')->paginate($this->perPage($request))]);
    }

    public function reserveEquipment(Request $request)
    {
        $this->allow($request, 'facilities.equipment.reserve');
        $data = $request->validate(['booking_id' => 'nullable|exists:facility_booking_requests,id', 'asset_id' => 'required|exists:church_assets,id', 'requested_quantity' => 'nullable|integer|min:1', 'pickup_at' => 'required|date', 'return_at' => 'required|date|after:pickup_at']);
        abort_if(DB::table('church_assets')->where('id', $data['asset_id'])->where('lifecycle_status', 'active')->whereNotIn('condition_status', ['damaged', 'under_repair', 'retired'])->doesntExist(), 422, 'Equipment is not available for reservation.');
        abort_if(DB::table('facility_equipment_reservations')->where('asset_id', $data['asset_id'])->whereIn('status', ['requested', 'approved', 'reserved', 'checked_out'])->where('pickup_at', '<', $data['return_at'])->where('return_at', '>', $data['pickup_at'])->exists(), 422, 'Equipment is already reserved for that time.');
        $id = DB::table('facility_equipment_reservations')->insertGetId([...$data, 'reference' => 'YBC-EQP-'.Str::upper(Str::random(8)), 'requested_by' => $request->user()->id, 'requested_quantity' => $data['requested_quantity'] ?? 1, 'status' => 'requested', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('facility_equipment_reservations')->where('id', $id)->first()], 201);
    }

    public function checkoutEquipment(Request $request, int $reservation)
    {
        $this->allow($request, 'facilities.equipment.checkout');
        $row = DB::table('facility_equipment_reservations')->where('id', $reservation)->firstOrFail();
        abort_unless(in_array($row->status, ['requested', 'approved', 'reserved'], true), 422, 'Reservation cannot be checked out.');
        DB::table('facility_equipment_reservations')->where('id', $reservation)->update(['status' => 'checked_out', 'updated_at' => now()]);
        DB::table('facility_equipment_checkouts')->insert(['checkout_reference' => 'YBC-OUT-'.Str::upper(Str::random(8)), 'asset_id' => $row->asset_id, 'checked_out_at' => now(), 'expected_return_at' => $row->return_at, 'status' => 'checked_out', 'purpose' => 'Facility reservation '.$row->reference, 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'equipment_checked_out', 'facility_equipment_reservations', $reservation);
        return response()->json(['message' => 'Equipment checked out.']);
    }

    public function returnEquipment(Request $request, int $reservation)
    {
        $this->allow($request, 'facilities.equipment.return');
        $data = $request->validate(['returned_quantity' => 'required|integer|min:1', 'condition_on_return' => 'nullable|string|max:80', 'damage_report' => 'nullable|string|max:3000', 'missing_items' => 'nullable|string|max:2000']);
        $row = DB::table('facility_equipment_reservations')->where('id', $reservation)->firstOrFail();
        abort_unless($row->status === 'checked_out', 422, 'Reservation is not checked out.');
        DB::transaction(function () use ($request, $row, $reservation, $data) {
            DB::table('facility_equipment_reservations')->where('id', $reservation)->update(['status' => 'returned', 'updated_at' => now()]);
            DB::table('facility_equipment_return_records')->insert([...$data, 'reservation_id' => $reservation, 'received_by' => $request->user()->id, 'returned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('facility_equipment_checkouts')->where('asset_id', $row->asset_id)->where('status', 'checked_out')->update(['returned_at' => now(), 'condition_at_return' => $data['condition_on_return'] ?? null, 'status' => 'returned', 'updated_at' => now()]);
        });
        $this->audit($request, 'equipment_returned', 'facility_equipment_reservations', $reservation);
        return response()->json(['message' => 'Equipment return recorded.']);
    }

    public function logistics(Request $request)
    {
        $this->allow($request, 'facilities.tasks.manage');
        return response()->json(['data' => DB::table('facility_event_logistics')->latest()->paginate($this->perPage($request))]);
    }

    public function tasks(Request $request)
    {
        $this->allow($request, 'facilities.tasks.manage');
        $q = DB::table('facility_tasks')->select(['id', 'reference', 'booking_id', 'facility_id', 'task_type', 'title', 'assigned_to', 'scheduled_start', 'due_at', 'priority', 'status', 'created_at']);
        if (!$request->user()->hasPermission('facilities.bookings.manage')) $q->where('assigned_to', $request->user()->id);
        return response()->json(['data' => $q->orderBy('due_at')->paginate($this->perPage($request))]);
    }

    public function storeTask(Request $request)
    {
        $this->allow($request, 'facilities.tasks.manage');
        $data = $request->validate(['booking_id' => 'nullable|exists:facility_booking_requests,id', 'facility_id' => 'nullable|exists:facilities,id', 'task_type' => 'required|string|max:80', 'title' => 'required|string|max:220', 'assigned_to' => 'nullable|exists:users,id', 'scheduled_start' => 'nullable|date', 'due_at' => 'nullable|date', 'priority' => 'nullable|in:low,normal,high,urgent', 'checklist' => 'nullable|string|max:5000']);
        $id = DB::table('facility_tasks')->insertGetId([...$data, 'reference' => 'YBC-TASK-'.Str::upper(Str::random(8)), 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('facility_tasks')->where('id', $id)->first()], 201);
    }

    public function reports(Request $request)
    {
        $this->allow($request, 'facilities.reports.view');
        return response()->json(['data' => ['bookings_by_status' => DB::table('facility_booking_requests')->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->get(), 'bookings_by_ministry' => DB::table('facility_booking_requests')->select('ministry_name')->selectRaw('COUNT(*) as total')->groupBy('ministry_name')->get(), 'equipment_by_status' => DB::table('facility_equipment_reservations')->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->get(), 'tasks_by_status' => DB::table('facility_tasks')->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->get(), 'venue_utilization_hours' => DB::table('facility_booking_requests')->whereNotIn('status', ['cancelled', 'rejected'])->select('facility_id')->selectRaw("SUM(EXTRACT(EPOCH FROM (ends_at - starts_at)) / 3600) as booked_hours")->groupBy('facility_id')->get()]]);
    }

    public function publicVenues(Request $request)
    {
        return response()->json(['data' => DB::table('facilities')->where('public_visible', true)->where('status', 'available')->select(['id', 'code', 'name', 'facility_type', 'capacity', 'accessibility_information'])->latest()->paginate(min(max($request->integer('per_page', 20), 1), 50))]);
    }

    private function assertNoConflict(int $facility, string $starts, string $ends, ?int $ignore = null): void
    {
        $row = DB::table('facilities')->where('id', $facility)->first();
        $start = Carbon::parse($starts)->subMinutes((int) ($row->setup_buffer_minutes ?? 0)); $end = Carbon::parse($ends)->addMinutes((int) ($row->cleanup_buffer_minutes ?? 0));
        $q = DB::table('facility_booking_requests')->where('facility_id', $facility)->whereIn('status', ['submitted', 'under_review', 'approved', 'confirmed', 'in_progress'])->where('starts_at', '<', $end)->where('ends_at', '>', $start);
        if ($ignore) $q->where('id', '!=', $ignore);
        abort_if($q->exists(), 422, 'This venue overlaps another booking or its setup/cleanup buffer.');
    }
    private function allow(Request $request, string $permission): void { abort_unless($request->user()?->hasPermission($permission) || $request->user()?->hasPermission('facilities.manage'), 403, 'You do not have permission for facility operations.'); }
    private function audit(Request $request, string $action, string $type, ?int $id = null, array $metadata = []): void { DB::table('facility_audit_events')->insert(['actor_id' => $request->user()?->id, 'action' => $action, 'resource_type' => $type, 'resource_id' => $id, 'metadata' => $metadata ? json_encode($metadata) : null, 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page', 25), 1), 100); }
}
