<?php

namespace App\Http\Controllers;

use App\Services\MemberAccountResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MembershipLifecycleController extends Controller
{
    public function dashboard(Request $request)
    {
        $this->allow($request, 'membership.dashboard.view');
        return response()->json(['data' => [
            'total_members' => DB::table('members')->whereNull('archived_at')->count(),
            'active_members' => DB::table('members')->where('status', 'active')->whereNull('archived_at')->count(),
            'pending_applications' => DB::table('membership_applications')->whereIn('status', ['submitted', 'under_review', 'clarification_requested'])->count(),
            'under_review' => DB::table('membership_applications')->where('status', 'under_review')->count(),
            'new_this_month' => DB::table('members')->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'pending_transfers' => DB::table('membership_transfers')->whereIn('status', ['submitted', 'under_review'])->count(),
            'upcoming_baptisms' => DB::table('ceremony_requests')->where('ceremony_type', 'baptism')->whereIn('status', ['approved', 'scheduled'])->where('scheduled_at', '>=', now())->count(),
            'upcoming_ceremonies' => DB::table('ceremony_requests')->whereIn('status', ['approved', 'scheduled'])->where('scheduled_at', '>=', now())->count(),
            'recent_applications' => DB::table('membership_applications')->select(['id', 'reference', 'applicant_name', 'membership_category', 'status', 'submitted_at'])->latest()->limit(8)->get(),
            'upcoming' => DB::table('ceremony_requests')->select(['id', 'reference', 'ceremony_type', 'status', 'scheduled_at', 'location'])->whereIn('status', ['approved', 'scheduled'])->where('scheduled_at', '>=', now())->orderBy('scheduled_at')->limit(8)->get(),
        ]]);
    }

    public function members(Request $request)
    {
        $this->allow($request, 'membership.members.view');
        $query = DB::table('members')->select(['id', 'member_no', 'first_name', 'last_name', 'myanmar_name', 'preferred_name', 'email', 'phone', 'status', 'membership_type', 'membership_started_at', 'joined_at'])->whereNull('archived_at')->orderBy('last_name');
        if ($request->filled('search')) { $term = '%'.$request->string('search')->toString().'%'; $query->where(fn ($q) => $q->where('first_name', 'ilike', $term)->orWhere('last_name', 'ilike', $term)->orWhere('member_no', 'ilike', $term)->orWhere('email', 'ilike', $term)); }
        if ($request->filled('status')) $query->where('status', $request->string('status')->toString());
        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function applications(Request $request)
    {
        $this->allow($request, 'membership.applications.view');
        $query = DB::table('membership_applications')->select(['id', 'reference', 'applicant_name', 'applicant_email', 'membership_category', 'orientation_status', 'status', 'assigned_reviewer_id', 'submitted_at', 'decision_at'])->latest();
        if ($request->filled('status')) $query->where('status', $request->string('status')->toString());
        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeApplication(Request $request)
    {
        if (!str_contains($request->path(), '/member/')) $this->allow($request, 'membership.applications.create');
        $data = $request->validate(['applicant_name' => 'required|string|max:180', 'applicant_email' => 'nullable|email|max:180', 'membership_category' => 'required|in:active_member,associate_member,new_member,visiting_member,transferred_member', 'previous_church' => 'nullable|string|max:180', 'fellowship_preference' => 'nullable|string|max:180', 'required_consent' => 'required|boolean']);
        $user = $request->user();
        abort_if(DB::table('membership_applications')->where('applicant_user_id', $user->id)->whereIn('status', ['draft', 'submitted', 'under_review', 'clarification_requested'])->exists(), 422, 'You already have an open membership application.');
        $data += ['reference' => 'YBC-MA-'.strtoupper(Str::random(8)), 'applicant_user_id' => $user->id, 'status' => 'submitted', 'submitted_at' => now(), 'created_by' => $user->id, 'created_at' => now(), 'updated_at' => now()];
        $id = DB::table('membership_applications')->insertGetId($data);
        return response()->json(['data' => DB::table('membership_applications')->select(['id','reference','applicant_name','membership_category','status','submitted_at'])->find($id)], 201);
    }

    public function applicationAction(Request $request, int $id, string $action)
    {
        $this->allow($request, $action === 'approve' ? 'membership.approve' : 'membership.applications.review');
        $data = $request->validate(['comments' => 'nullable|string|max:2000', 'assigned_reviewer_id' => 'nullable|exists:users,id']);
        return DB::transaction(function () use ($request, $id, $action, $data) {
            $application = DB::table('membership_applications')->where('id', $id)->lockForUpdate()->firstOrFail();
            if ($action === 'assign') {
                abort_unless($data['assigned_reviewer_id'] ?? null, 422, 'A reviewer is required.');
                DB::table('membership_applications')->where('id', $id)->update(['assigned_reviewer_id' => $data['assigned_reviewer_id'], 'status' => 'under_review', 'updated_at' => now()]);
                return response()->json(['message' => 'Application assigned for review.']);
            }
            $next = ['submit' => 'submitted', 'review' => 'under_review', 'clarification' => 'clarification_requested', 'decline' => 'declined', 'withdraw' => 'withdrawn', 'approve' => 'approved'][$action] ?? null;
            abort_unless($next, 404, 'Unsupported application action.');
            abort_if(in_array($application->status, ['approved', 'declined', 'withdrawn', 'completed'], true), 422, 'This application is already closed.');
            $memberId = $application->approved_member_id;
            if ($action === 'approve' && !$memberId) {
                $parts = preg_split('/\s+/', trim($application->applicant_name), 2);
                $counter = DB::table('member_id_counters')->where('prefix', 'YBC-')->lockForUpdate()->first();
                if ($counter) { DB::table('member_id_counters')->where('id', $counter->id)->update(['next_number' => $counter->next_number + 1, 'updated_at' => now()]); $memberNo = $counter->prefix.str_pad((string) $counter->next_number, $counter->padding, '0', STR_PAD_LEFT); }
                else { $memberNo = 'YBC-'.str_pad((string) (DB::table('members')->max('id') + 1), 6, '0', STR_PAD_LEFT); }
                $memberId = DB::table('members')->insertGetId(['member_no' => $memberNo, 'first_name' => $parts[0] ?: $application->applicant_name, 'last_name' => $parts[1] ?? '', 'email' => $application->applicant_email, 'membership_type' => $application->membership_category, 'status' => 'active', 'joined_at' => today(), 'membership_started_at' => today(), 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('membership_status_events')->insert(['member_id' => $memberId, 'application_id' => $id, 'reference' => 'YBC-MSE-'.strtoupper(Str::random(8)), 'new_status' => 'active', 'effective_date' => today(), 'authorized_reason' => $data['comments'] ?? 'Membership application approved.', 'approved_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('membership_applications')->where('id', $id)->update(['status' => $next, 'approved_member_id' => $memberId, 'decision_reason' => $data['comments'] ?? null, 'decision_at' => in_array($action, ['approve','decline'], true) ? now() : null, 'updated_at' => now()]);
            DB::table('membership_application_reviews')->insert(['application_id' => $id, 'reviewer_id' => $request->user()->id, 'decision' => $next, 'restricted_notes' => $data['comments'] ?? null, 'decided_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            return response()->json(['message' => 'Membership application updated.', 'data' => ['status' => $next, 'member_id' => $memberId]]);
        });
    }

    public function lifecycle(Request $request)
    {
        $this->allow($request, 'membership.lifecycle.manage');
        $query = DB::table('membership_status_events')->select(['id','reference','member_id','previous_status','new_status','effective_date','authorized_reason','approved_by','created_at'])->latest('effective_date');
        if ($request->filled('member_id')) $query->where('member_id', $request->integer('member_id'));
        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeLifecycle(Request $request)
    {
        $this->allow($request, 'membership.lifecycle.manage');
        $data = $request->validate(['member_id' => 'required|exists:members,id', 'new_status' => 'required|in:active,inactive,transferred,archived', 'effective_date' => 'required|date', 'authorized_reason' => 'required|string|max:2000']);
        return DB::transaction(function () use ($request, $data) {
            $member = DB::table('members')->where('id', $data['member_id'])->lockForUpdate()->firstOrFail();
            DB::table('membership_status_events')->insert(['member_id' => $member->id, 'reference' => 'YBC-MSE-'.strtoupper(Str::random(8)), 'previous_status' => $member->status, 'new_status' => $data['new_status'], 'effective_date' => $data['effective_date'], 'authorized_reason' => $data['authorized_reason'], 'approved_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('members')->where('id', $member->id)->update(['status' => $data['new_status'], 'archived_at' => $data['new_status'] === 'archived' ? now() : null, 'updated_at' => now()]);
            return response()->json(['message' => 'Membership lifecycle change recorded.']);
        });
    }

    public function transfers(Request $request) { $this->allow($request, 'membership.transfers.manage'); return response()->json(['data' => DB::table('membership_transfers')->select(['id','reference','member_id','transfer_type','previous_church','destination','consent_status','status','requested_on','effective_date'])->latest()->paginate($this->perPage($request))]); }
    public function storeTransfer(Request $request) { $this->allow($request, 'membership.transfers.manage'); $data = $request->validate(['member_id' => 'required|exists:members,id','transfer_type' => 'required|in:incoming_church,outgoing_church,internal_fellowship,record_transfer','previous_church' => 'nullable|string|max:180','destination' => 'nullable|string|max:180','consent_status' => 'required|in:pending,granted,withdrawn','requested_on' => 'nullable|date']); abort_if(DB::table('membership_transfers')->where('member_id',$data['member_id'])->whereIn('status',['submitted','under_review','approved'])->exists(),422,'This member already has an active transfer.'); $id=DB::table('membership_transfers')->insertGetId([...$data,'reference'=>'YBC-MT-'.strtoupper(Str::random(8)),'status'=>'submitted','created_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]); return response()->json(['data'=>DB::table('membership_transfers')->find($id)],201); }

    public function ceremonies(Request $request) { $this->allow($request, 'membership.ceremonies.view'); $q=DB::table('ceremony_requests')->select(['id','reference','ceremony_type','member_id','applicant_name','status','requested_date','scheduled_at','location','consent_status','pastor_id'])->latest(); if($request->filled('ceremony_type'))$q->where('ceremony_type',$request->string('ceremony_type')->toString()); if($request->filled('status'))$q->where('status',$request->string('status')->toString()); return response()->json(['data'=>$q->paginate($this->perPage($request))]); }
    public function storeCeremony(Request $request) { if (!str_contains($request->path(), '/member/')) $this->allow($request, 'membership.ceremonies.manage'); $data=$request->validate(['ceremony_type'=>'required|in:baptism,marriage,dedication,thanksgiving,funeral','member_id'=>'nullable|exists:members,id','applicant_name'=>'nullable|string|max:180','pastor_id'=>'nullable|exists:users,id','requested_date'=>'nullable|date','scheduled_at'=>'nullable|date','location'=>'nullable|string|max:180','consent_status'=>'required|in:pending,granted,withdrawn','restricted_notes'=>'nullable|string|max:4000']); abort_if(!$data['member_id'] && !$data['applicant_name'],422,'A member or applicant name is required.'); if (str_contains($request->path(), '/member/')) { $member=$this->member($request); abort_unless((int)($data['member_id']??0)===(int)$member->id,403,'You may only submit your own ceremony request.'); } $id=DB::table('ceremony_requests')->insertGetId([...$data,'reference'=>'YBC-CER-'.strtoupper(Str::random(8)),'requested_by'=>$request->user()->id,'status'=>'submitted','created_at'=>now(),'updated_at'=>now()]); return response()->json(['data'=>DB::table('ceremony_requests')->find($id)],201); }
    public function ceremonyAction(Request $request, int $id, string $action) { $this->allow($request, 'membership.ceremonies.manage'); $data=$request->validate(['scheduled_at'=>'nullable|date','location'=>'nullable|string|max:180','comments'=>'nullable|string|max:2000']); $status=['approve'=>'approved','schedule'=>'scheduled','complete'=>'completed','defer'=>'deferred','withdraw'=>'withdrawn'][$action]??null; abort_unless($status,404,'Unsupported ceremony action.'); $row=DB::table('ceremony_requests')->where('id',$id)->firstOrFail(); abort_if(in_array($row->status,['completed','withdrawn'],true),422,'This ceremony request is closed.'); DB::table('ceremony_requests')->where('id',$id)->update(['status'=>$status,'scheduled_at'=>$data['scheduled_at']??$row->scheduled_at,'location'=>$data['location']??$row->location,'approved_by'=>$action==='approve'?$request->user()->id:$row->approved_by,'completed_at'=>$action==='complete'?now():null,'updated_at'=>now()]); return response()->json(['message'=>'Ceremony status updated.']); }
    public function certificates(Request $request) { $this->allow($request,'membership.certificates.manage'); return response()->json(['data'=>DB::table('church_certificates')->select(['id','certificate_number','ceremony_request_id','member_id','certificate_type','status','issued_at','revoked_at'])->latest()->paginate($this->perPage($request))]); }
    public function issueCertificate(Request $request) { $this->allow($request,'membership.certificates.manage'); $data=$request->validate(['ceremony_request_id'=>'required|exists:ceremony_requests,id','member_id'=>'nullable|exists:members,id','certificate_type'=>'required|string|max:80']); $ceremony=DB::table('ceremony_requests')->where('id',$data['ceremony_request_id'])->firstOrFail(); abort_unless($ceremony->status==='completed',422,'Only completed ceremonies can receive certificates.'); abort_if(DB::table('church_certificates')->where('ceremony_request_id',$ceremony->id)->where('status','!=','revoked')->exists(),422,'A certificate already exists for this ceremony.'); $number='YBC-CERT-'.strtoupper(Str::random(8)); $id=DB::table('church_certificates')->insertGetId([...$data,'member_id'=>$data['member_id']??$ceremony->member_id,'certificate_number'=>$number,'status'=>'issued','issued_at'=>now(),'issued_by'=>$request->user()->id,'verification_hash'=>hash_hmac('sha256',$number,config('app.key')),'created_at'=>now(),'updated_at'=>now()]); return response()->json(['data'=>DB::table('church_certificates')->find($id)],201); }
    public function verifyCertificate(Request $request, string $number) { $certificate=DB::table('church_certificates')->where('certificate_number',$number)->first(); abort_unless($certificate,404,'Certificate not found.'); return response()->json(['data'=>['certificate_number'=>$certificate->certificate_number,'certificate_type'=>$certificate->certificate_type,'status'=>$certificate->status,'issued_at'=>$certificate->issued_at]]); }

    public function memberOverview(Request $request) { $member=$this->member($request); return response()->json(['data'=>['member'=>$member,'applications'=>DB::table('membership_applications')->where(fn($q)=>$q->where('applicant_user_id',$request->user()->id)->orWhere('applicant_member_id',$member->id))->select(['id','reference','membership_category','status','submitted_at','decision_at'])->latest()->get(),'ceremonies'=>DB::table('ceremony_requests')->where('member_id',$member->id)->select(['id','reference','ceremony_type','status','requested_date','scheduled_at','location'])->latest()->get()]]); }
    public function memberApplications(Request $request) { $member=$this->member($request); return response()->json(['data'=>DB::table('membership_applications')->where(fn($q)=>$q->where('applicant_user_id',$request->user()->id)->orWhere('applicant_member_id',$member->id))->select(['id','reference','membership_category','status','orientation_status','submitted_at','decision_at','decision_reason'])->latest()->paginate($this->perPage($request))]); }
    public function memberCeremonies(Request $request) { $member=$this->member($request); return response()->json(['data'=>DB::table('ceremony_requests')->where('member_id',$member->id)->select(['id','reference','ceremony_type','status','requested_date','scheduled_at','location'])->latest()->paginate($this->perPage($request))]); }
    public function storeMemberCeremony(Request $request) { $member=$this->member($request); $request->merge(['member_id'=>$member->id]); return $this->storeCeremony($request); }

    public function publicMembership(): \Illuminate\Http\JsonResponse
    {
        $page = $this->publicPage('membership');
        return response()->json(['data' => [
            'page' => $page,
            'pathways' => $this->contentItems($page, 'pathway'),
            'faqs' => $this->contentItems($page, 'faq'),
        ]]);
    }

    public function publicPathways(): \Illuminate\Http\JsonResponse
    {
        $page = $this->publicPage('membership');
        return response()->json(['data' => $this->contentItems($page, 'pathway')]);
    }

    public function publicFaqs(): \Illuminate\Http\JsonResponse
    {
        $page = $this->publicPage('membership');
        return response()->json(['data' => $this->contentItems($page, 'faq')]);
    }

    public function storePublicApplication(Request $request)
    {
        $data = $request->validate([
            'applicant_name' => 'required|string|max:180',
            'applicant_email' => 'required|email|max:180',
            'applicant_phone' => 'nullable|string|max:40',
            'membership_category' => 'required|in:active_member,associate_member,new_member,visiting_member,transferred_member',
            'application_pathway' => 'nullable|string|max:80',
            'preferred_language' => 'nullable|string|max:20',
            'previous_church' => 'nullable|string|max:180',
            'fellowship_preference' => 'nullable|string|max:180',
            'required_consent' => 'required|accepted',
            'idempotency_key' => 'nullable|string|max:120',
        ]);
        if (!empty($data['idempotency_key'])) {
            $existing = DB::table('membership_applications')->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) return response()->json(['data' => $this->publicApplicationResponse($existing)], 200);
        }
        $id = DB::table('membership_applications')->insertGetId($data + [
            'reference' => 'YBC-MA-'.strtoupper(Str::random(8)),
            'status' => 'submitted',
            'submitted_at' => now(),
            'source_ip' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return response()->json(['data' => $this->publicApplicationResponse(DB::table('membership_applications')->find($id))], 201);
    }

    public function storePublicBaptismRequest(Request $request)
    {
        $data = $request->validate([
            'applicant_name' => 'required|string|max:180',
            'applicant_email' => 'required|email|max:180',
            'phone' => 'nullable|string|max:40',
            'requested_date' => 'nullable|date|after_or_equal:today',
            'location' => 'nullable|string|max:180',
            'message' => 'nullable|string|max:2000',
            'consent_status' => 'required|accepted',
        ]);
        $id = DB::table('ceremony_requests')->insertGetId([
            'reference' => 'YBC-CER-'.strtoupper(Str::random(8)),
            'ceremony_type' => 'baptism',
            'applicant_name' => $data['applicant_name'],
            'status' => 'submitted',
            'requested_date' => $data['requested_date'] ?? null,
            'location' => $data['location'] ?? null,
            'consent_status' => $data['consent_status'] ? 'granted' : 'pending',
            'details' => json_encode(['email' => $data['applicant_email'], 'phone' => $data['phone'] ?? null, 'message' => $data['message'] ?? null]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return response()->json(['data' => DB::table('ceremony_requests')->where('id', $id)->select(['id', 'reference', 'ceremony_type', 'status', 'requested_date'])->first()], 201);
    }

    public function verifyPublicCertificate(Request $request)
    {
        $data = $request->validate(['certificate_number' => 'required|string|max:120']);
        $certificate = DB::table('church_certificates')->where('certificate_number', $data['certificate_number'])->first();
        abort_unless($certificate, 404, 'Certificate not found.');
        return response()->json(['data' => [
            'certificate_number' => $certificate->certificate_number,
            'certificate_type' => $certificate->certificate_type,
            'status' => $certificate->status,
            'issued_at' => $certificate->issued_at,
        ]]);
    }

    public function baptismCandidates(Request $request)
    {
        $this->allow($request, 'membership.candidates.view');
        $query = DB::table('ceremony_requests')->leftJoin('members', 'members.id', '=', 'ceremony_requests.member_id')
            ->where('ceremony_type', 'baptism')
            ->select(['ceremony_requests.id', 'ceremony_requests.reference', 'ceremony_requests.member_id', 'ceremony_requests.applicant_name', 'ceremony_requests.status', 'ceremony_requests.requested_date', 'ceremony_requests.scheduled_at', 'ceremony_requests.location', 'ceremony_requests.consent_status', 'members.member_no', 'members.first_name', 'members.last_name'])
            ->latest('ceremony_requests.created_at');
        if ($request->filled('status')) $query->where('ceremony_requests.status', $request->string('status')->toString());
        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeBaptismRecord(Request $request)
    {
        $this->allow($request, 'membership.candidates.manage');
        $data = $request->validate([
            'member_id' => 'required|exists:members,id',
            'baptism_date' => 'nullable|date|before_or_equal:today',
            'baptism_church' => 'nullable|string|max:180',
            'baptism_location' => 'nullable|string|max:180',
            'officiating_pastor' => 'nullable|string|max:120',
            'status' => 'required|in:unknown,unverified,verified',
            'restricted_notes' => 'nullable|string|max:4000',
        ]);
        DB::transaction(function () use ($request, $data) {
            DB::table('member_baptism_records')->updateOrInsert(
                ['member_id' => $data['member_id']],
                $data + ['verified_by' => $data['status'] === 'verified' ? $request->user()->id : null, 'verified_at' => $data['status'] === 'verified' ? now() : null, 'created_at' => now(), 'updated_at' => now()]
            );
            DB::table('members')->where('id', $data['member_id'])->update([
                'baptism_status' => $data['status'],
                'baptism_verification_status' => $data['status'],
                'baptism_date' => $data['baptism_date'] ?? null,
                'baptism_church' => $data['baptism_church'] ?? null,
                'baptism_location' => $data['baptism_location'] ?? null,
                'officiating_pastor' => $data['officiating_pastor'] ?? null,
                'updated_by' => $request->user()->id,
                'updated_at' => now(),
            ]);
        });
        return response()->json(['message' => 'Baptism record saved.']);
    }

    public function reports(Request $request)
    {
        $this->allow($request, 'membership.reports.view');
        return response()->json(['data' => [
            'members_by_status' => DB::table('members')->select('status', DB::raw('count(*) as total'))->whereNull('archived_at')->groupBy('status')->pluck('total', 'status'),
            'applications_by_status' => DB::table('membership_applications')->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status'),
            'baptisms_by_status' => DB::table('ceremony_requests')->select('status', DB::raw('count(*) as total'))->where('ceremony_type', 'baptism')->groupBy('status')->pluck('total', 'status'),
            'certificates_by_status' => DB::table('church_certificates')->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status'),
        ]]);
    }

    public function pastorMembershipReviews(Request $request)
    {
        $this->allow($request, 'membership.pastor.review');
        return response()->json(['data' => DB::table('membership_applications')->select(['id', 'reference', 'applicant_name', 'membership_category', 'orientation_status', 'status', 'assigned_reviewer_id', 'submitted_at'])->whereIn('status', ['submitted', 'under_review', 'clarification_requested'])->latest()->paginate($this->perPage($request))]);
    }

    public function recommendMembership(Request $request, int $id)
    {
        $this->allow($request, 'membership.pastor.review');
        $data = $request->validate(['recommendation' => 'required|in:approve,decline,clarification', 'comments' => 'nullable|string|max:2000']);
        $status = ['approve' => 'under_review', 'decline' => 'under_review', 'clarification' => 'clarification_requested'][$data['recommendation']];
        DB::table('membership_applications')->where('id', $id)->update(['status' => $status, 'decision_reason' => $data['comments'] ?? null, 'updated_at' => now()]);
        DB::table('membership_application_reviews')->insert(['application_id' => $id, 'reviewer_id' => $request->user()->id, 'decision' => 'pastor_'.$data['recommendation'], 'restricted_notes' => $data['comments'] ?? null, 'decided_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Pastoral recommendation recorded.', 'data' => ['status' => $status]]);
    }

    public function pastorInterviews(Request $request)
    {
        $this->allow($request, 'membership.pastor.review');
        return response()->json(['data' => DB::table('membership_applications')->select(['id', 'reference', 'applicant_name', 'orientation_status', 'status', 'submitted_at'])->whereIn('orientation_status', ['scheduled', 'completed'])->latest()->paginate($this->perPage($request))]);
    }

    public function pastorBaptismReviews(Request $request)
    {
        $this->allow($request, 'membership.pastor.review');
        return $this->baptismCandidates($request);
    }

    public function memberHistory(Request $request)
    {
        $member = $this->member($request);
        $history = DB::table('member_history')->where('member_id', $member->id)->select(['event_type', 'title', 'description', 'effective_date', 'created_at'])->get()
            ->concat(DB::table('member_status_histories')->where('member_id', $member->id)->select(['to_status as event_type', DB::raw("'Membership status changed' as title"), 'reason as description', 'effective_date', 'created_at'])->get())
            ->concat(DB::table('membership_status_events')->where('member_id', $member->id)->select(['new_status as event_type', DB::raw("'Membership lifecycle event' as title"), 'authorized_reason as description', 'effective_date', 'created_at'])->get())
            ->sortByDesc('effective_date')->values();
        return response()->json(['data' => $history]);
    }

    public function memberIdCard(Request $request)
    {
        $member = $this->member($request);
        return response()->json(['data' => ['member' => $member->only(['id', 'member_no', 'first_name', 'last_name', 'myanmar_name', 'preferred_name', 'membership_type', 'membership_started_at', 'status']), 'verification_reference' => 'card_'.$member->id.'_'.hash_hmac('sha256', 'member-card:'.$member->id.':'.$member->updated_at, config('app.key'))]]);
    }

    public function memberCertificates(Request $request)
    {
        $member = $this->member($request);
        return response()->json(['data' => DB::table('church_certificates')->where('member_id', $member->id)->where('status', '!=', 'revoked')->select(['id', 'certificate_number', 'certificate_type', 'status', 'issued_at'])->latest()->get()]);
    }

    public function storeProfileCorrection(Request $request)
    {
        $member = $this->member($request);
        $data = $request->validate(['fields' => 'required|array|min:1', 'fields.*' => 'string', 'reason' => 'nullable|string|max:1000']);
        $allowed = ['first_name', 'last_name', 'myanmar_name', 'preferred_name', 'phone', 'email', 'date_of_birth', 'gender', 'address_line', 'city_or_township', 'state_or_region', 'country'];
        $fields = collect($data['fields'])->filter(fn ($field) => in_array($field, $allowed, true))->unique()->values()->all();
        abort_if(!$fields, 422, 'No correctable profile fields were supplied.');
        $id = DB::table('membership_profile_corrections')->insertGetId(['member_id' => $member->id, 'requested_by' => $request->user()->id, 'requested_fields' => json_encode($fields), 'reason' => $data['reason'] ?? null, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('membership_profile_corrections')->find($id)], 201);
    }

    public function storeMemberTransferRequest(Request $request)
    {
        $member = $this->member($request);
        $data = $request->validate(['transfer_type' => 'required|in:incoming_church,outgoing_church,internal_fellowship,record_transfer', 'previous_church' => 'nullable|string|max:180', 'destination' => 'nullable|string|max:180', 'consent_status' => 'required|accepted', 'requested_on' => 'nullable|date']);
        abort_if(DB::table('membership_transfers')->where('member_id', $member->id)->whereIn('status', ['submitted', 'under_review', 'approved'])->exists(), 422, 'This member already has an active transfer.');
        $id = DB::table('membership_transfers')->insertGetId([...$data, 'member_id' => $member->id, 'reference' => 'YBC-MT-'.strtoupper(Str::random(8)), 'consent_status' => 'granted', 'status' => 'submitted', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('membership_transfers')->find($id)], 201);
    }

    private function member(Request $request): object { $member=app(MemberAccountResolver::class)->resolve($request->user()); abort_unless($member,403,'Your account is not linked to a church member profile.'); return $member; }
    private function allow(Request $request,string $permission): void { abort_unless($request->user()?->hasPermission($permission),403,'You do not have permission to access this membership workspace.'); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page',25),1),100); }
    private function publicPage(string $slug): ?object
    {
        if (!Schema::hasTable('website_pages')) return null;
        $page = DB::table('website_pages')->where('slug', $slug)->where('visibility', 'public')->where('status', 'published')->where(fn ($query) => $query->whereNull('publish_at')->orWhere('publish_at', '<=', now()))->first();
        if ($page) $page->content_blocks = json_decode($page->content_blocks, true) ?: [];
        return $page;
    }
    private function contentItems(?object $page, string $type): array
    {
        return collect($page?->content_blocks ?? [])->filter(fn ($item) => is_array($item) && ($item['type'] ?? null) === $type)->values()->all();
    }
    private function publicApplicationResponse(?object $application): array
    {
        return ['id' => $application?->id, 'reference' => $application?->reference, 'applicant_name' => $application?->applicant_name, 'membership_category' => $application?->membership_category, 'status' => $application?->status, 'submitted_at' => $application?->submitted_at];
    }
}
