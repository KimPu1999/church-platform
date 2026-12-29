<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FellowshipActivity extends Model { protected $fillable = ['fellowship_id','fellowship_year_id','title','description','category','starts_on','ends_on','starts_at','ends_at','location','organizer_id','expected_participants','status','visibility','cover_url']; protected $casts = ['starts_on'=>'date','ends_on'=>'date']; public function fellowship() { return $this->belongsTo(Fellowship::class); } public function participants() { return $this->hasMany(FellowshipActivityParticipant::class, 'activity_id'); } }
