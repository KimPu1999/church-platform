<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FellowshipActivityParticipant extends Model { protected $fillable = ['activity_id','member_id','fellowship_id','participation_role','registered_at','status']; protected $casts = ['registered_at'=>'datetime']; }
