<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AnnouncementVersion extends Model { protected $fillable=['announcement_id','version_number','title','myanmar_title','excerpt','myanmar_excerpt','sanitized_content','sanitized_myanmar_content','audience_type','changed_by','change_reason']; public function announcement(){return $this->belongsTo(Announcement::class);}}
