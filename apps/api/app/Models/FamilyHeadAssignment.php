<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FamilyHeadAssignment extends Model { protected $fillable = ['family_id','member_id','starts_on','ends_on','reason','assigned_by']; protected $casts = ['starts_on' => 'date','ends_on' => 'date']; public function member() { return $this->belongsTo(Member::class); } }
