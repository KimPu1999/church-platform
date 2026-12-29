<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = ['title','myanmar_title','slug','category','category_id','announcement_type_id','cover_url','body','myanmar_body','excerpt','myanmar_excerpt','published_at','scheduled_at','expires_at','is_published','status','publication_status','audience_type','fellowship_id','fellowship_year_id','author_id','is_featured','featured_priority','homepage_visible','archived_at','created_by','updated_by'];
    protected $casts = ['published_at'=>'datetime','scheduled_at'=>'datetime','expires_at'=>'datetime','archived_at'=>'datetime','is_published'=>'boolean','is_featured'=>'boolean','homepage_visible'=>'boolean'];
    public function categoryRelation(){return $this->belongsTo(AnnouncementCategory::class,'category_id');}
    public function type(){return $this->belongsTo(AnnouncementType::class,'announcement_type_id');}
    public function versions(){return $this->hasMany(AnnouncementVersion::class);}
    public function reviews(){return $this->hasMany(AnnouncementReview::class);}
    public function fellowship(){return $this->belongsTo(Fellowship::class);}
}
