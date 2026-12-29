<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FellowshipAnnualRecord extends Model { protected $fillable = ['fellowship_id','fellowship_year_id','status','starts_on','ends_on','created_by']; protected $casts = ['starts_on'=>'date','ends_on'=>'date']; public function fellowship() { return $this->belongsTo(Fellowship::class); } public function year() { return $this->belongsTo(FellowshipYear::class, 'fellowship_year_id'); } }
