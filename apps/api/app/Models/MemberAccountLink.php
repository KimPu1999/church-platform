<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MemberAccountLink extends Model { protected $fillable = ['member_id','user_id','status','reviewed_by','reviewed_at','reason']; protected $casts = ['reviewed_at' => 'datetime']; }
