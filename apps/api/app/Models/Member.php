<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Member extends Model
{
    protected $fillable = ['member_no','first_name','last_name','myanmar_name','preferred_name','phone','email','status','family_id','joined_at','profile_photo_path','membership_type','membership_started_at','previous_church','transfer_date','date_of_birth','gender','address_line','city_or_township','state_or_region','country','baptism_status','baptism_date','baptism_church','baptism_location','officiating_pastor','baptism_verification_status','restricted_notes','archived_at','created_by','updated_by','church_id'];
    protected $casts = ['joined_at' => 'date','membership_started_at' => 'date','transfer_date' => 'date','date_of_birth' => 'date','baptism_date' => 'date','archived_at' => 'datetime'];
    protected $hidden = ['restricted_notes'];
    public function family(): BelongsTo { return $this->belongsTo(Family::class); }
    public function fellowships() { return $this->hasMany(MemberFellowshipMembership::class); }
    public function baptism() { return $this->hasOne(MemberBaptismRecord::class); }
    public function documents() { return $this->hasMany(MemberDocument::class); }
    public function history() { return $this->hasMany(MemberHistory::class); }
    public function accountLink() { return $this->hasOne(MemberAccountLink::class); }
}
