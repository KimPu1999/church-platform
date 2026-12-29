<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FellowshipMeeting extends Model { protected $fillable = ['fellowship_id','fellowship_year_id','schedule_id','title','meeting_date','starts_at','ends_at','location','meeting_leader_id','status','agenda','agenda_sections']; protected $casts = ['meeting_date'=>'date','agenda_sections'=>'array']; public function fellowship() { return $this->belongsTo(Fellowship::class); } public function minutes() { return $this->hasMany(FellowshipMeetingMinutes::class, 'meeting_id'); } }
