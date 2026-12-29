<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Family extends Model
{
    protected $fillable = ['name','family_no','myanmar_name','display_name','registered_at','status','address','address_line','township','state_or_region','country','phone','household_phone','restricted_notes','archived_at','created_by','updated_by'];
    protected $casts = ['registered_at' => 'date','archived_at' => 'datetime'];
    protected $hidden = ['restricted_notes'];
    public function members() { return $this->belongsToMany(Member::class, 'family_memberships')->withPivot(['relationship_type','is_primary_household','started_at','ended_at','status'])->withTimestamps(); }
    public function activeMembers() { return $this->members()->wherePivot('status', 'active')->whereNull('family_memberships.ended_at'); }
    public function memberships() { return $this->hasMany(FamilyMembership::class); }
    public function heads() { return $this->hasMany(FamilyHeadAssignment::class); }
    public function relationships() { return $this->hasMany(FamilyRelationship::class); }
    public function guardians() { return $this->hasMany(FamilyGuardian::class); }
    public function history() { return $this->hasMany(FamilyHistory::class); }
    public function documents() { return $this->hasMany(FamilyDocument::class); }
}
