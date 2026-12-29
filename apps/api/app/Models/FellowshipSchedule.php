<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FellowshipSchedule extends Model { protected $fillable = ['fellowship_id','fellowship_year_id','title','meeting_day','frequency','starts_at','ends_at','timezone','venue','meeting_leader_id','recurrence_rule','starts_on','ends_on','status']; protected $casts = ['starts_on'=>'date','ends_on'=>'date']; public function fellowship() { return $this->belongsTo(Fellowship::class); } public function meetings() { return $this->hasMany(FellowshipMeeting::class, 'schedule_id'); } }
