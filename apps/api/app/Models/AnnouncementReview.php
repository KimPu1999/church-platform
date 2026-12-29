<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AnnouncementReview extends Model { protected $fillable=['announcement_id','announcement_version_id','submitted_by','reviewer_id','decision','comments','submitted_at','reviewed_at']; protected $casts=['submitted_at'=>'datetime','reviewed_at'=>'datetime']; }
