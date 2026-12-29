<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FellowshipReport extends Model { protected $fillable = ['fellowship_id','fellowship_year_id','title','report_type','reporting_period','summary','achievements','challenges','recommendations','status','submitted_by','reviewer_id','review_comments','submitted_at','approved_at','version']; protected $casts = ['submitted_at'=>'datetime','approved_at'=>'datetime']; public function fellowship() { return $this->belongsTo(Fellowship::class); } }
