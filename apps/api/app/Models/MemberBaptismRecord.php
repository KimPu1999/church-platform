<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MemberBaptismRecord extends Model { protected $fillable = ['member_id','baptism_date','baptism_church','baptism_location','officiating_pastor','status','verified_by','verified_at','restricted_notes']; protected $casts = ['baptism_date' => 'date','verified_at' => 'datetime']; protected $hidden = ['restricted_notes']; }
