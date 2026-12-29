<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FamilyGuardian extends Model { protected $fillable = ['family_id','child_member_id','guardian_member_id','guardian_name','relationship_type','starts_on','ends_on','verification_status','restricted_notes','recorded_by']; protected $casts = ['starts_on' => 'date','ends_on' => 'date']; protected $hidden = ['restricted_notes']; }
