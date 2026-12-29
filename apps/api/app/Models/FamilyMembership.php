<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FamilyMembership extends Model { protected $fillable = ['family_id','member_id','relationship_type','is_primary_household','started_at','ended_at','status','assigned_by']; protected $casts = ['started_at' => 'date','ended_at' => 'date','is_primary_household' => 'boolean']; public function member() { return $this->belongsTo(Member::class); } }
