<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FellowshipHistory extends Model { protected $table = 'fellowship_history'; protected $fillable = ['fellowship_id','event_type','title','description','effective_date','actor_id','related_resource_id','related_resource_type','metadata']; protected $casts = ['effective_date'=>'date','metadata'=>'array']; }
