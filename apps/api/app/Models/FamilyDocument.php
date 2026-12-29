<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FamilyDocument extends Model { protected $fillable = ['family_id','document_type','file_name','storage_path','document_date','verification_status','uploaded_by','restricted_notes']; protected $hidden = ['storage_path','restricted_notes']; protected $casts = ['document_date' => 'date']; }
