<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventOperationsController extends Controller
{
    public function dashboard(Request $request)
    {
        $this->allow($request, 'events.view');
        return response()->json(['data' => [
            'events' => DB::table('events')->whereNull('archived_at')->count(),
            'upcoming_events' => DB::table('events')->whereNull('archived_at')->where('starts_at', '>=', now())->whereNotIn('status', ['cancelled', 'archived'])->count(),
            'registrations' => DB::table('event_registrations')->whereNotIn('status', ['cancelled', 'rejected'])->count(),
            'tickets_issued' => DB::table('event_tickets')->where('status', 'issued')->count(),
            'checked_in' => DB::table('event_checkin_records')->count(),
            'waitlisted' => DB::table('event_waitlist_entries')->where('status', 'waiting')->count(),
            'open_tasks' => DB::table('event_tasks')->whereIn('status', ['open', 'in_progress'])->count(),
            'feedback_count' => DB::table('event_feedback')->count(),
        ]]);
    }

    public function ticketCategories(Request $request, int $event)
    {
        $this->allow($request, 'events.tickets.manage');
        abort_unless(DB::table('events')->whereKey($event)->exists(), 404, 'Event not found.');
        return response()->json(['data' => DB::table('event_ticket_categories')->where('event_id', $event)->orderBy('name')->get()]);
    }

    public function storeTicketCategory(Request $request, int $event)
    {
        $this->allow($request, 'events.tickets.manage');
        abort_unless(DB::table('events')->whereKey($event)->exists(), 404, 'Event not found.');
        $data = $request->validate(['name' => 'required|string|max:120', 'price' => 'nullable|numeric|min:0', 'currency' => 'nullable|size:3', 'capacity' => 'nullable|integer|min:1']);
        $id = DB::table('event_ticket_categories')->insertGetId([...$data, 'event_id' => $event, 'price' => $data['price'] ?? 0, 'currency' => strtoupper($data['currency'] ?? 'MMK'), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('event_ticket_categories')->find($id)], 201);
    }

    public function issueTicket(Request $request, int $registration)
    {
        $this->allow($request, 'events.tickets.manage');
        $registrationRow = DB::table('event_registrations')->whereKey($registration)->firstOrFail();
        abort_if(in_array($registrationRow->status, ['cancelled', 'rejected'], true), 422, 'A cancelled registration cannot receive a ticket.');
        $existing = DB::table('event_tickets')->where('registration_id', $registration)->whereIn('status', ['issued', 'checked_in'])->first();
        abort_if($existing, 422, 'This registration already has an active ticket.');
        $result = DB::transaction(function () use ($request, $registrationRow) {
            $rawToken = Str::random(48);
            $orderId = DB::table('event_ticket_orders')->insertGetId(['reference' => 'YBC-ORD-'.strtoupper(Str::random(8)), 'event_id' => $registrationRow->event_id, 'registration_id' => $registrationRow->id, 'user_id' => $registrationRow->user_id, 'amount' => 0, 'currency' => 'MMK', 'payment_status' => 'not_required', 'status' => 'paid', 'created_at' => now(), 'updated_at' => now()]);
            $id = DB::table('event_tickets')->insertGetId(['order_id' => $orderId, 'event_id' => $registrationRow->event_id, 'registration_id' => $registrationRow->id, 'ticket_code' => 'YBC-TKT-'.strtoupper(Str::random(8)), 'token_hash' => hash('sha256', $rawToken), 'status' => 'issued', 'created_at' => now(), 'updated_at' => now()]);
            return ['ticket' => DB::table('event_tickets')->whereKey($id)->select(['id', 'order_id', 'event_id', 'registration_id', 'ticket_code', 'status', 'created_at'])->first(), 'qr_token' => $rawToken];
        });
        return response()->json(['data' => ['ticket' => $result['ticket'], 'qr_token' => $result['qr_token'], 'warning' => 'Save this QR token securely; it is returned only once.']], 201);
    }

    public function desks(Request $request, int $event)
    {
        $this->allow($request, 'events.checkin.manage');
        return response()->json(['data' => DB::table('event_checkin_desks')->where('event_id', $event)->where('status', 'active')->orderBy('name')->get()]);
    }

    public function storeDesk(Request $request, int $event)
    {
        $this->allow($request, 'events.checkin.manage');
        abort_unless(DB::table('events')->whereKey($event)->exists(), 404, 'Event not found.');
        $data = $request->validate(['name' => 'required|string|max:120', 'code' => 'required|string|max:40']);
        $id = DB::table('event_checkin_desks')->insertGetId([...$data, 'event_id' => $event, 'created_by' => $request->user()->id, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('event_checkin_desks')->find($id)], 201);
    }

    public function checkin(Request $request)
    {
        $this->allow($request, 'events.checkin.manage');
        $data = $request->validate(['event_id' => 'required|exists:events,id', 'ticket_code' => 'required|string|max:80', 'qr_token' => 'required|string|max:120', 'desk_id' => 'nullable|exists:event_checkin_desks,id']);
        $result = DB::transaction(function () use ($request, $data) {
            $ticket = DB::table('event_tickets')->where('ticket_code', $data['ticket_code'])->lockForUpdate()->first();
            abort_unless($ticket, 404, 'Ticket not found.');
            abort_unless((int) $ticket->event_id === (int) $data['event_id'], 422, 'This ticket belongs to another event.');
            abort_unless(hash_equals($ticket->token_hash, hash('sha256', $data['qr_token'])), 422, 'The QR token is invalid.');
            abort_if($ticket->status === 'checked_in', 409, 'This ticket has already been checked in.');
            abort_if($ticket->status !== 'issued', 422, 'This ticket is not valid for check-in.');
            if (!empty($data['desk_id'])) abort_unless(DB::table('event_checkin_desks')->where('id', $data['desk_id'])->where('event_id', $data['event_id'])->where('status', 'active')->exists(), 422, 'The check-in desk is not assigned to this event.');
            DB::table('event_tickets')->whereKey($ticket->id)->update(['status' => 'checked_in', 'checked_in_at' => now(), 'checked_in_by' => $request->user()->id, 'updated_at' => now()]);
            DB::table('event_checkin_records')->insert(['ticket_id' => $ticket->id, 'event_id' => $ticket->event_id, 'desk_id' => $data['desk_id'] ?? null, 'checked_in_by' => $request->user()->id, 'checked_in_at' => now()]);
            return DB::table('event_tickets')->whereKey($ticket->id)->select(['id', 'ticket_code', 'event_id', 'registration_id', 'status', 'checked_in_at'])->first();
        });
        return response()->json(['data' => $result]);
    }

    public function waitlist(Request $request, int $event)
    {
        $this->allow($request, 'events.view');
        return response()->json(['data' => DB::table('event_waitlist_entries')->join('event_registrations', 'event_registrations.id', '=', 'event_waitlist_entries.registration_id')->where('event_waitlist_entries.event_id', $event)->select('event_waitlist_entries.*', 'event_registrations.registration_reference', 'event_registrations.visitor_name', 'event_registrations.email', 'event_registrations.status as registration_status')->orderBy('position')->paginate($this->perPage($request))]);
    }

    public function feedback(Request $request, int $event)
    {
        $registration = DB::table('event_registrations')->where('event_id', $event)->where('user_id', $request->user()->id)->whereNotIn('status', ['cancelled', 'rejected'])->first();
        abort_unless($registration, 403, 'Only registered participants may submit event feedback.');
        abort_if(DB::table('event_feedback')->where('event_id', $event)->where('user_id', $request->user()->id)->exists(), 422, 'Feedback has already been submitted for this event.');
        $data = $request->validate(['rating' => 'required|integer|min:1|max:5', 'comment' => 'nullable|string|max:3000']);
        $id = DB::table('event_feedback')->insertGetId([...$data, 'event_id' => $event, 'user_id' => $request->user()->id, 'registration_id' => $registration->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('event_feedback')->find($id)], 201);
    }

    public function tasks(Request $request, int $event)
    {
        $this->allow($request, 'events.tasks.manage');
        return response()->json(['data' => DB::table('event_tasks')->where('event_id', $event)->latest()->get()]);
    }

    public function storeTask(Request $request, int $event)
    {
        $this->allow($request, 'events.tasks.manage');
        $data = $request->validate(['title' => 'required|string|max:180', 'description' => 'nullable|string|max:3000', 'assigned_to' => 'nullable|exists:users,id', 'due_on' => 'nullable|date']);
        $id = DB::table('event_tasks')->insertGetId([...$data, 'event_id' => $event, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('event_tasks')->find($id)], 201);
    }

    public function taskAction(Request $request, int $task, string $action)
    {
        $this->allow($request, 'events.tasks.manage');
        abort_unless(in_array($action, ['start', 'complete', 'cancel'], true), 422, 'Unsupported task action.');
        $status = ['start' => 'in_progress', 'complete' => 'completed', 'cancel' => 'cancelled'][$action];
        DB::table('event_tasks')->whereKey($task)->update(['status' => $status, 'updated_at' => now()]);
        return response()->json(['message' => 'Event task updated.']);
    }

    public function checklists(Request $request, int $event)
    {
        $this->allow($request, 'events.checklists.manage');
        return response()->json(['data' => DB::table('event_checklists')->where('event_id', $event)->orderBy('id')->get()]);
    }

    public function storeChecklist(Request $request, int $event)
    {
        $this->allow($request, 'events.checklists.manage');
        $data = $request->validate(['label' => 'required|string|max:180']);
        $id = DB::table('event_checklists')->insertGetId([...$data, 'event_id' => $event, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('event_checklists')->find($id)], 201);
    }

    public function completeChecklist(Request $request, int $checklist)
    {
        $this->allow($request, 'events.checklists.manage');
        DB::table('event_checklists')->whereKey($checklist)->update(['status' => 'completed', 'completed_by' => $request->user()->id, 'completed_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Checklist item completed.']);
    }

    public function issueCertificate(Request $request, int $registration)
    {
        $this->allow($request, 'events.certificates.manage');
        $registrationRow = DB::table('event_registrations')->whereKey($registration)->firstOrFail();
        abort_unless($registrationRow->user_id, 422, 'A certificate requires a linked user account.');
        abort_unless(in_array($registrationRow->status, ['attended', 'confirmed'], true), 422, 'Only confirmed or attended registrations can receive a certificate.');
        $existing = DB::table('event_certificate_links')->where('event_id', $registrationRow->event_id)->where('user_id', $registrationRow->user_id)->first();
        abort_if($existing, 422, 'This participant already has a certificate.');
        $id = DB::table('event_certificate_links')->insertGetId(['event_id' => $registrationRow->event_id, 'user_id' => $registrationRow->user_id, 'certificate_number' => 'YBC-CERT-'.strtoupper(Str::random(10)), 'status' => 'issued', 'issued_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('event_certificate_links')->find($id)], 201);
    }

    public function memberRegistered(Request $request)
    {
        return response()->json(['data' => DB::table('event_registrations')->join('events', 'events.id', '=', 'event_registrations.event_id')->leftJoin('event_tickets', 'event_tickets.registration_id', '=', 'event_registrations.id')->where('event_registrations.user_id', $request->user()->id)->select(['event_registrations.id', 'event_registrations.registration_reference', 'event_registrations.status', 'event_registrations.participant_count', 'events.title', 'events.slug', 'events.starts_at', 'events.location', 'event_tickets.ticket_code', 'event_tickets.status as ticket_status'])->latest('event_registrations.created_at')->paginate($this->perPage($request))]);
    }

    private function allow(Request $request, string $permission): void { abort_unless($request->user()?->hasPermission($permission) || $request->user()?->hasPermission('events.manage'), 403, 'You do not have permission to access event operations.'); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page', 25), 1), 100); }
}
