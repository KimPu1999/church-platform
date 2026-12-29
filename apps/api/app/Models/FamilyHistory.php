<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FamilyHistory extends Model { protected $table = 'family_history'; protected $fillable = ['family_id','event_type','title','description','effective_date','actor_id','metadata']; protected $casts = ['effective_date' => 'date','metadata' => 'array']; }
