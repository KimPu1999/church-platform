<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MemberDocument extends Model { protected $fillable = ['member_id','document_type','file_name','storage_path','document_date','verification_status','uploaded_by','notes']; protected $hidden = ['storage_path','notes']; protected $casts = ['document_date' => 'date']; }
