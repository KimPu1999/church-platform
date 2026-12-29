<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FamilyRelationship extends Model { protected $fillable = ['family_id','source_member_id','related_member_id','relationship_type','starts_on','ends_on','verification_status','recorded_by']; protected $casts = ['starts_on' => 'date','ends_on' => 'date']; }
