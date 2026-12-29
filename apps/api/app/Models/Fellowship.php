<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fellowship extends Model
{
    protected $fillable = ['name','myanmar_name','slug','fellowship_no','code','description','mission','vision','category_id','meeting_day','meeting_location','cover_url','is_public','established_at','status','settings','archived_at','created_by','updated_by'];
    protected $casts = ['is_public' => 'boolean', 'settings' => 'array', 'established_at' => 'date', 'archived_at' => 'datetime'];
    public function category() { return $this->belongsTo(FellowshipCategory::class, 'category_id'); }
    public function records() { return $this->hasMany(FellowshipRecord::class); }
    public function annualRecords() { return $this->hasMany(FellowshipAnnualRecord::class); }
    public function memberships() { return $this->hasMany(MemberFellowshipMembership::class); }
    public function leaders() { return $this->hasMany(FellowshipLeadershipTerm::class); }
    public function schedules() { return $this->hasMany(FellowshipSchedule::class); }
    public function meetings() { return $this->hasMany(FellowshipMeeting::class); }
    public function activities() { return $this->hasMany(FellowshipActivity::class); }
    public function reports() { return $this->hasMany(FellowshipReport::class); }
    public function history() { return $this->hasMany(FellowshipHistory::class); }
}
