<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SermonSpeaker extends Model { protected $fillable = ['name','myanmar_name','speaker_type','member_id','public_biography','ministry','status','public_approved']; protected $casts = ['public_approved' => 'boolean']; }
