<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Sermon extends Model
{
    protected $table = 'sermons';
    protected $fillable = ['sermon_code','title','title_my','slug','description','description_my','speaker','scripture_reference','preached_on','thumbnail_url','video_url','audio_url','is_public','category_id','series_id','event_id','fellowship_id','fellowship_year_id','language','visibility','status','scheduled_at','published_at','is_featured','created_by','updated_by','archived_at'];
    protected $casts = ['preached_on' => 'date','scheduled_at' => 'datetime','published_at' => 'datetime','archived_at' => 'datetime','is_public' => 'boolean','is_featured' => 'boolean'];
    public function category() { return $this->belongsTo(SermonCategory::class, 'category_id'); }
    public function series() { return $this->belongsTo(SermonSeries::class, 'series_id'); }
}
