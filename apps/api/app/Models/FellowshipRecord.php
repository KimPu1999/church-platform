<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FellowshipRecord extends Model { protected $fillable = ['fellowship_id','year','member_count','leader_name','notes']; protected $casts = ['year' => 'integer','member_count' => 'integer']; }
