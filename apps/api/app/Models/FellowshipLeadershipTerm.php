<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FellowshipLeadershipTerm extends Model { protected $fillable = ['fellowship_id','member_id','role','fellowship_year_id','starts_on','ends_on','status','assigned_by','appointment_notes']; protected $casts = ['starts_on'=>'date','ends_on'=>'date']; public function member() { return $this->belongsTo(Member::class); } public function fellowship() { return $this->belongsTo(Fellowship::class); } public function year() { return $this->belongsTo(FellowshipYear::class, 'fellowship_year_id'); } }
