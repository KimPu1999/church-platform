<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MemberFellowshipMembership extends Model { protected $fillable = ['member_id','fellowship_id','year','role','starts_on','ends_on','status','assigned_by','notes']; protected $casts = ['starts_on' => 'date','ends_on' => 'date','year' => 'integer']; public function fellowship() { return $this->belongsTo(Fellowship::class); } }
