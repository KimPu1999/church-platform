<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberPortalController extends Controller
{
    public function dashboard(Request $request) { $member=$this->member($request); return response()->json(['data'=>['member'=>$member,'family'=>$member?->family,'fellowships'=>$member?->fellowships()->with('fellowship')->get(),'upcoming_events'=>DB::table('events')->where('starts_at','>=',now())->whereIn('visibility',['public','church_members'])->whereIn('status',['published','approved'])->orderBy('starts_at')->limit(5)->get(),'unread_notifications'=>DB::table('notifications')->where('user_id',$request->user()->id)->whereNull('read_at')->count()]]); }
    public function profile(Request $request) { return response()->json(['data'=>$request->user()->load('member')]); }
    public function updateProfile(Request $request) { $data=$request->validate(['name'=>'sometimes|string|max:120','myanmar_name'=>'nullable|string|max:120','phone'=>'nullable|string|max:30','address'=>'nullable|string|max:500']); $request->user()->update($data); return $this->profile($request); }
    public function digitalId(Request $request) { $member=$this->member($request); abort_unless($member,404,'No linked member profile.'); return response()->json(['data'=>['member_no'=>$member->member_no,'name'=>trim($member->first_name.' '.$member->last_name),'status'=>$member->status,'verification_code'=>hash_hmac('sha256',(string)$member->id,config('app.key'))]]); }
    public function family(Request $request) { $member=$this->member($request); abort_unless($member,404,'No linked member profile.'); return response()->json(['data'=>$member->family?->load('members')]); }
    public function fellowships(Request $request) { $member=$this->member($request); abort_unless($member,404,'No linked member profile.'); return response()->json(['data'=>$member->fellowships()->with('fellowship')->get()]); }
    public function attendance(Request $request) { $member=$this->member($request); abort_unless($member,404,'No linked member profile.'); return response()->json(['data'=>DB::table('attendance')->where('member_id',$member->id)->latest()->paginate(25)]); }
    public function settings(Request $request) { $row=DB::table('member_portal_preferences')->where('user_id',$request->user()->id)->first(); return response()->json(['data'=>$row??['language'=>'en','theme'=>'system','sidebar_collapsed'=>false]]); }
    public function updateSettings(Request $request) { $data=$request->validate(['language'=>'nullable|in:en,my','theme'=>'nullable|in:light,dark,system','sidebar_collapsed'=>'nullable|boolean']); DB::table('member_portal_preferences')->updateOrInsert(['user_id'=>$request->user()->id], [...$data,'updated_at'=>now(),'created_at'=>now()]); return $this->settings($request); }
    private function member(Request $request) { return $request->user()->member; }
}
