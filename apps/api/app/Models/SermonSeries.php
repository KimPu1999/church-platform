<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SermonSeries extends Model { protected $fillable = ['name','name_my','slug','description','cover_url','starts_on','ends_on','speaker_id','status']; protected $casts = ['starts_on' => 'date','ends_on' => 'date']; }
