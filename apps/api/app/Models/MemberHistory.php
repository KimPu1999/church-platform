<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MemberHistory extends Model { protected $table = 'member_history'; protected $fillable = ['member_id','event_type','title','description','effective_date','actor_id','metadata']; protected $casts = ['effective_date' => 'date','metadata' => 'array']; }
