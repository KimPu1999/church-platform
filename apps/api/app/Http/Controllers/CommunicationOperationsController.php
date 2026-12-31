<?php

namespace App\Http\Controllers;

use App\Services\Communication\RecipientEligibilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CommunicationOperationsController extends Controller
{
    public function __construct(private readonly RecipientEligibilityService $eligibility) {}

    public function overview(Request $request)
    {
        $this->allow($request, 'communications.view');
        return response()->json(['data' => [
            'kpis' => [
                'draft_campaigns' => DB::table('communication_campaigns')->where('status', 'draft')->count(),
                'awaiting_approval' => DB::table('communication_campaigns')->where('status', 'pending_approval')->count(),
                'scheduled_campaigns' => DB::table('communication_campaigns')->whereIn('status', ['scheduled', 'approved'])->count(),
                'queued_deliveries' => DB::table('communication_campaign_deliveries')->whereIn('status', ['queued', 'retrying'])->count(),
                'delivered' => DB::table('communication_campaign_deliveries')->where('status', 'delivered')->count(),
                'failed' => DB::table('communication_campaign_deliveries')->where('status', 'failed')->count(),
                'suppressed' => DB::table('communication_campaign_deliveries')->where('status', 'suppressed')->count(),
            ],
            'provider_health' => $this->providerHealth(),
            'upcoming' => DB::table('communication_campaigns')->select(['id','reference','name','channel','status','scheduled_at'])->whereIn('status', ['scheduled','approved'])->whereNotNull('scheduled_at')->where('scheduled_at', '>=', now())->orderBy('scheduled_at')->limit(8)->get(),
            'last_updated_at' => now()->toIso8601String(),
        ]]);
    }

    public function storeCampaign(Request $request)
    {
        $this->allow($request, 'communications.campaigns.create');
        $data = $request->validate(['name'=>'required|string|max:180','campaign_type'=>'required|string|max:80','channel'=>'required|in:in_app,email,sms,push','language'=>'nullable|in:en,my','subject'=>'nullable|string|max:180','body'=>'required|string|max:30000','audience_type'=>'required|in:church_members,selected_users,all_active','audience_rules'=>'nullable|array','approval_required'=>'sometimes|boolean','scheduled_at'=>'nullable|date|after:now','expires_at'=>'nullable|date|after_or_equal:scheduled_at']);
        if ($data['audience_type'] === 'selected_users' && empty($data['audience_rules']['user_ids'] ?? [])) abort(422, 'Selected audiences require user_ids in audience_rules.');
        $now = now();
        $id = DB::table('communication_campaigns')->insertGetId([...$data, 'reference'=>'YBC-COM-'.strtoupper(Str::random(8)), 'language'=>$data['language'] ?? 'en', 'approval_required'=>$data['approval_required'] ?? true, 'audience_rules'=>isset($data['audience_rules']) ? json_encode($data['audience_rules']) : null, 'created_by'=>$request->user()->id, 'created_at'=>$now, 'updated_at'=>$now]);
        DB::table('communication_campaign_versions')->insert(['campaign_id'=>$id,'version'=>1,'subject'=>$data['subject'] ?? null,'body'=>$data['body'],'created_by'=>$request->user()->id,'created_at'=>$now,'updated_at'=>$now]);
        $this->audit($request, 'campaign.created', 'campaign', (string) $id, ['channel'=>$data['channel'], 'audience_type'=>$data['audience_type']]);
        return response()->json(['data'=>DB::table('communication_campaigns')->find($id)], 201);
    }

    public function campaigns(Request $request)
    {
        $this->allow($request, 'communications.view');
        $query = DB::table('communication_campaigns')->select(['id','reference','name','campaign_type','channel','language','subject','audience_type','status','approval_required','scheduled_at','sent_at','created_at'])->latest();
        foreach (['status','channel'] as $filter) if ($request->filled($filter)) $query->where($filter, $request->string($filter)->toString());
        return response()->json(['data'=>$query->paginate($this->perPage($request))]);
    }

    public function campaignAction(Request $request, int $id, string $action)
    {
        $permission = match ($action) { 'approve' => 'communications.campaigns.approve', 'dispatch' => 'communications.campaigns.send', 'submit' => 'communications.campaigns.review', default => 'communications.campaigns.update' };
        $this->allow($request, $permission);
        return DB::transaction(function () use ($request, $id, $action) {
            $campaign = DB::table('communication_campaigns')->where('id', $id)->lockForUpdate()->firstOrFail();
            if ($action === 'submit') {
                abort_unless(in_array($campaign->status, ['draft', 'revision_requested'], true), 422, 'Only draft campaigns can be submitted.');
                $fingerprint = $this->fingerprint($campaign);
                DB::table('communication_approval_requests')->where('campaign_id', $id)->where('status', 'pending')->update(['status'=>'superseded','updated_at'=>now()]);
                DB::table('communication_approval_requests')->insert(['campaign_id'=>$id,'status'=>'pending','requested_by'=>$request->user()->id,'content_fingerprint'=>$fingerprint,'created_at'=>now(),'updated_at'=>now()]);
                DB::table('communication_campaigns')->where('id',$id)->update(['status'=>'pending_approval','approval_fingerprint'=>$fingerprint,'updated_at'=>now()]);
            } elseif ($action === 'approve') {
                abort_unless($campaign->status === 'pending_approval', 422, 'Only pending campaigns can be approved.');
                $requestRow = DB::table('communication_approval_requests')->where('campaign_id',$id)->where('status','pending')->latest()->first();
                abort_unless($requestRow && hash_equals((string) $requestRow->content_fingerprint, $this->fingerprint($campaign)), 422, 'This approval is stale; resubmit the campaign.');
                abort_if((int) $requestRow->requested_by === (int) $request->user()->id, 422, 'The campaign author cannot approve their own campaign.');
                DB::table('communication_approval_requests')->where('id',$requestRow->id)->update(['status'=>'approved','reviewer_id'=>$request->user()->id,'reviewed_at'=>now(),'decided_at'=>now(),'updated_at'=>now()]);
                DB::table('communication_campaigns')->where('id',$id)->update(['status'=>'approved','approved_by'=>$request->user()->id,'updated_at'=>now()]);
            } elseif ($action === 'schedule') {
                abort_unless(in_array($campaign->status, ['approved', 'scheduled'], true), 422, 'Only approved campaigns can be scheduled.');
                $when = $request->validate(['scheduled_at'=>'required|date|after:now'])['scheduled_at'];
                DB::table('communication_campaigns')->where('id',$id)->update(['status'=>'scheduled','scheduled_at'=>$when,'updated_at'=>now()]);
                DB::table('communication_schedules')->updateOrInsert(['campaign_id'=>$id], ['run_at'=>$when,'status'=>'scheduled','updated_at'=>now(),'created_at'=>now()]);
            } elseif ($action === 'dispatch') {
                abort_unless(in_array($campaign->status, ['approved','scheduled'], true), 422, 'Only approved campaigns can enter the delivery queue.');
                $result = $this->queueCampaign($campaign);
                DB::table('communication_campaigns')->where('id',$id)->update(['status'=>'queued','sent_at'=>null,'updated_at'=>now()]);
                $this->audit($request, 'campaign.queued', 'campaign', (string) $id, ['eligible'=>$result['eligible_count'], 'excluded'=>$result['excluded']]);
                return response()->json(['message'=>'Campaign queued. External provider delivery is disabled in this environment.','data'=>$result]);
            } elseif ($action === 'cancel') {
                abort_unless(in_array($campaign->status, ['draft','pending_approval','approved','scheduled','queued'], true), 422, 'This campaign cannot be cancelled.');
                DB::table('communication_campaigns')->where('id',$id)->update(['status'=>'cancelled','updated_at'=>now()]);
            } else abort(404, 'Unsupported communication action.');
            $this->audit($request, 'campaign.'.$action, 'campaign', (string) $id);
            return response()->json(['message'=>'Communication campaign updated.','data'=>['status'=>DB::table('communication_campaigns')->where('id',$id)->value('status')]]);
        });
    }

    public function templates(Request $request) { $this->allow($request, 'communications.view'); return response()->json(['data'=>DB::table('communication_templates')->latest()->paginate($this->perPage($request))]); }
    public function storeTemplate(Request $request) { $this->allow($request, 'communications.templates.manage'); $data=$request->validate(['name'=>'required|string|max:150','channel'=>'required|in:in_app,email,sms,push','subject'=>'nullable|string|max:180','body'=>'required|string|max:30000']); abort_if(preg_match('/<script|javascript:/i', $data['body']),422,'Template contains disallowed markup.'); $id=DB::table('communication_templates')->insertGetId([...$data,'created_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]); DB::table('communication_template_versions')->insert(['template_id'=>$id,'version'=>1,'subject'=>$data['subject']??null,'body'=>$data['body'],'allowed_variables'=>json_encode($this->variables($data['body'])),'created_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]); return response()->json(['data'=>DB::table('communication_templates')->find($id)],201); }
    public function audiences(Request $request) { $this->allow($request, 'communications.view'); return response()->json(['data'=>DB::table('communication_audience_segments')->latest()->paginate($this->perPage($request))]); }
    public function previewAudience(Request $request) { $this->allow($request, 'communications.audiences.manage'); $data=$request->validate(['channel'=>'required|in:in_app,email,sms,push','campaign_type'=>'nullable|string|max:80','audience_type'=>'required|in:church_members,selected_users,all_active','audience_rules'=>'nullable|array']); $campaign=(object)$data; $result=$this->eligibility->resolve($campaign); return response()->json(['data'=>['eligible_count'=>$result['eligible_count'],'candidate_count'=>$result['candidate_count'],'excluded'=>$result['excluded']]]); }
    public function approvals(Request $request) { $this->allow($request, 'communications.campaigns.review'); $rows=DB::table('communication_approval_requests as a')->join('communication_campaigns as c','c.id','=','a.campaign_id')->leftJoin('users as u','u.id','=','a.requested_by')->where('a.status','pending')->select(['a.id','a.campaign_id','a.status','a.created_at','c.reference','c.name','c.channel','c.audience_type','u.name as requested_by'])->latest('a.created_at')->paginate($this->perPage($request)); return response()->json(['data'=>$rows]); }
    public function deliveries(Request $request) { $this->allow($request, 'communications.deliveries.view'); $q=DB::table('communication_campaign_deliveries as d')->join('communication_campaigns as c','c.id','=','d.campaign_id')->select(['d.id','d.campaign_id','d.user_id','d.channel','d.status','d.attempts','d.available_at','d.delivered_at','d.failure_reason','d.suppressed_reason','c.reference','c.name'])->latest('d.updated_at'); if($request->filled('status'))$q->where('d.status',$request->string('status')->toString()); if($request->filled('campaign_id'))$q->where('d.campaign_id',$request->integer('campaign_id')); return response()->json(['data'=>$q->paginate($this->perPage($request))]); }
    public function retryDelivery(Request $request, int $id) { $this->allow($request, 'communications.deliveries.retry'); $row=DB::table('communication_campaign_deliveries')->where('id',$id)->firstOrFail(); abort_unless(in_array($row->status,['failed','retrying'],true),422,'Only failed deliveries can be retried.'); abort_if($row->attempts>=3,422,'Retry limit reached.'); DB::table('communication_campaign_deliveries')->where('id',$id)->update(['status'=>'queued','available_at'=>now()->addMinutes(5),'failure_reason'=>null,'updated_at'=>now()]); $this->audit($request,'delivery.retry','campaign_delivery',(string)$id); return response()->json(['message'=>'Delivery re-queued with a five minute backoff.']); }
    public function consents(Request $request) { $this->allow($request, 'communications.consent.review'); $q=DB::table('communication_consents')->select(['channel','topic','status','source'])->selectRaw('count(*) as records')->groupBy(['channel','topic','status','source']); return response()->json(['data'=>$q->paginate($this->perPage($request))]); }
    public function reports(Request $request) { $this->allow($request, 'communications.reports.view'); $total=DB::table('communication_campaign_deliveries')->count(); $byStatus=DB::table('communication_campaign_deliveries')->select('status')->selectRaw('count(*) as count')->groupBy('status')->pluck('count','status'); $delivered=(int)($byStatus['delivered']??0); return response()->json(['data'=>['total'=>$total,'by_status'=>$byStatus,'delivery_rate'=>$total ? round($delivered/$total*100,2) : null,'delivery_rate_note'=>$total ? null : 'No delivery records yet.','by_channel'=>DB::table('communication_campaign_deliveries')->select('channel')->selectRaw('count(*) as count')->groupBy('channel')->get()]]); }
    public function providers(Request $request) { $this->allow($request, 'communications.providers.manage'); return response()->json(['data'=>$this->providerHealth(true)]); }
    public function updateProvider(Request $request, string $type) { $this->allow($request, 'communications.providers.manage'); abort_unless(in_array($type,['email','sms','push'],true),404); $data=$request->validate(['provider_name'=>'nullable|string|max:100','configuration_reference'=>'nullable|string|max:180','enabled'=>'required|boolean']); $row=['provider_type'=>$type,'environment'=>app()->environment(),'provider_name'=>$data['provider_name']??null,'configuration_reference'=>$data['configuration_reference']??null,'enabled'=>$data['enabled'],'status'=>$data['enabled']?'pending_verification':'disabled','updated_by'=>$request->user()->id,'updated_at'=>now(),'created_at'=>now()]; DB::table('communication_provider_configs')->updateOrInsert(['provider_type'=>$type,'environment'=>app()->environment()],$row); $this->audit($request,'provider.updated','provider',$type,['enabled'=>$data['enabled']]); return response()->json(['message'=>'Provider configuration saved without storing secrets.','data'=>$this->providerHealth(true)]); }
    public function schedules(Request $request) { $this->allow($request, 'communications.view'); return response()->json(['data'=>DB::table('communication_schedules as s')->join('communication_campaigns as c','c.id','=','s.campaign_id')->select(['s.id','s.run_at','s.timezone','s.status','c.reference','c.name','c.channel'])->whereIn('s.status',['scheduled','claimed'])->orderBy('s.run_at')->paginate($this->perPage($request))]); }
    public function emergencyNotices(Request $request) { $this->allow($request, 'communications.view'); return response()->json(['data'=>DB::table('communication_emergency_notices')->latest()->paginate($this->perPage($request))]); }
    public function storeEmergency(Request $request) { $this->allow($request, 'communications.campaigns.create'); $data=$request->validate(['title'=>'required|string|max:180','body'=>'required|string|max:10000','severity'=>'required|in:high,critical','channels'=>'required|array|min:1','channels.*'=>'in:in_app,email,sms,push','audience_rules'=>'nullable|array','expires_at'=>'nullable|date|after:now']); $id=DB::table('communication_emergency_notices')->insertGetId([...$data,'reference'=>'YBC-EMG-'.strtoupper(Str::random(8)),'channels'=>json_encode($data['channels']),'audience_rules'=>isset($data['audience_rules'])?json_encode($data['audience_rules']):null,'created_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]); $this->audit($request,'emergency.created','emergency_notice',(string)$id); return response()->json(['data'=>DB::table('communication_emergency_notices')->find($id)],201); }
    public function emergencyApprove(Request $request, int $id) { $this->allow($request, 'communications.emergency.approve'); $row=DB::table('communication_emergency_notices')->where('id',$id)->firstOrFail(); abort_unless($row->status==='draft',422,'Only draft emergency notices can be approved.'); DB::table('communication_emergency_notices')->where('id',$id)->update(['status'=>'approved','approved_by'=>$request->user()->id,'approved_at'=>now(),'updated_at'=>now()]); return response()->json(['message'=>'Emergency notice approved. It has not been delivered.']); }
    public function webhook(Request $request, string $provider) { $secret=(string)config('services.communication_webhooks.'.$provider); $signature=(string)$request->header('X-Communication-Signature'); abort_if(!$secret || !$signature || !hash_equals(hash_hmac('sha256',$request->getContent(),$secret),$signature),401,'Invalid webhook signature.'); $data=$request->validate(['event_id'=>'required|string|max:180','event_type'=>'required|string|max:80','delivery_id'=>'nullable|integer','campaign_delivery_id'=>'nullable|integer','status'=>'nullable|string|max:40']); $created=DB::table('communication_delivery_events')->insertOrIgnore(['provider'=>$provider,'event_id'=>$data['event_id'],'event_type'=>$data['event_type'],'campaign_delivery_id'=>$data['campaign_delivery_id']??null,'delivery_id'=>$data['delivery_id']??null,'payload_hash'=>hash('sha256',$request->getContent()),'payload'=>json_encode(['status'=>$data['status']??null]),'occurred_at'=>now(),'processed_at'=>now(),'created_at'=>now(),'updated_at'=>now()]); if($created && !empty($data['campaign_delivery_id']) && !empty($data['status'])) DB::table('communication_campaign_deliveries')->where('id',$data['campaign_delivery_id'])->update(['status'=>$data['status'],'delivered_at'=>$data['status']==='delivered'?now():null,'updated_at'=>now()]); return response()->json(['accepted'=>true,'duplicate'=>$created===0]); }
    public function issueUnsubscribeToken(Request $request) { $raw=Str::random(48); DB::table('communication_unsubscribe_tokens')->insert(['user_id'=>$request->user()->id,'token_hash'=>hash('sha256',$raw),'channel'=>'email','expires_at'=>now()->addDays(30),'created_at'=>now(),'updated_at'=>now()]); return response()->json(['data'=>['token'=>$raw,'expires_at'=>now()->addDays(30)->toIso8601String()]]); }
    public function publicUnsubscribe(Request $request) { $data=$request->validate(['token'=>'required|string','channel'=>'required|in:email,sms,push,in_app','reason'=>'nullable|string|max:180']); $token=DB::table('communication_unsubscribe_tokens')->where('token_hash',hash('sha256',$data['token']))->whereNull('used_at')->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>',now()))->firstOrFail(); DB::table('communication_suppressions')->updateOrInsert(['user_id'=>$token->user_id,'channel'=>$data['channel'],'topic'=>'general'],['reason'=>$data['reason']??'public_unsubscribe','updated_at'=>now(),'created_at'=>now()]); DB::table('communication_unsubscribe_tokens')->where('id',$token->id)->update(['used_at'=>now(),'updated_at'=>now()]); return response()->json(['message'=>'You have been unsubscribed from this channel.']); }

    private function queueCampaign(object $campaign): array { $result=$this->eligibility->resolve($campaign); foreach($result['user_ids'] as $userId) { $exists=DB::table('communication_campaign_deliveries')->where(['campaign_id'=>$campaign->id,'user_id'=>$userId,'channel'=>$campaign->channel])->exists(); DB::table('communication_campaign_deliveries')->updateOrInsert(['campaign_id'=>$campaign->id,'user_id'=>$userId,'channel'=>$campaign->channel],['status'=>$campaign->channel==='in_app'?'delivered':'queued','attempts'=>0,'delivered_at'=>$campaign->channel==='in_app'?now():null,'available_at'=>now(),'updated_at'=>now(),'created_at'=>now()]); if (!$exists && $campaign->channel==='in_app') DB::table('notifications')->insert(['user_id'=>$userId,'type'=>'church_communication','title'=>$campaign->subject ?: $campaign->name,'body'=>$campaign->body,'data'=>json_encode(['campaign_id'=>$campaign->id,'reference'=>$campaign->reference]),'created_at'=>now(),'updated_at'=>now()]); } return $result; }
    private function fingerprint(object $campaign): string { return hash('sha256', json_encode([$campaign->channel,$campaign->subject,$campaign->body,$campaign->audience_type,$campaign->audience_rules,$campaign->scheduled_at,$campaign->expires_at])); }
    private function providerHealth(bool $includeConfig=false): array { $types=['email','sms','push']; $out=[]; foreach($types as $type){$config=DB::table('communication_provider_configs')->where('provider_type',$type)->where('environment',app()->environment())->first(); $out[$type]=['status'=>$config?->status ?? ($type==='email' && config('mail.default') ? 'configured' : 'not_configured'),'enabled'=>(bool)($config?->enabled ?? false),'provider_name'=>$includeConfig?$config?->provider_name:null,'configuration_reference'=>$includeConfig?$config?->configuration_reference:null,'secrets_stored'=>false];} return $out; }
    private function variables(string $body): array { preg_match_all('/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/', $body, $matches); return array_values(array_unique($matches[1] ?? [])); }
    private function audit(Request $request,string $action,?string $type=null,?string $reference=null,?array $summary=null):void { DB::table('communication_audit_logs')->insert(['actor_id'=>$request->user()?->id,'action'=>$action,'resource_type'=>$type,'resource_reference'=>$reference,'result'=>'success','redacted_summary'=>$summary?json_encode($summary):null,'ip_address'=>$request->ip(),'created_at'=>now(),'updated_at'=>now()]); }
    private function allow(Request $request,string $permission):void { abort_unless($request->user()?->hasPermission($permission),403,'You do not have permission to access the communication center.'); }
    private function perPage(Request $request):int{return min(max($request->integer('per_page',25),1),100);}
}
