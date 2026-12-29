<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PrayerRequest extends Model
{
    protected $table = 'prayer_requests';
    protected $fillable = ['title','name','email','phone','request','request_ciphertext','preferred_language','privacy_preference','contact_permission','keep_private','status','category_id','submitted_by','withdrawn_at','archived_at'];
    protected $casts = ['contact_permission' => 'boolean','keep_private' => 'boolean','withdrawn_at' => 'datetime','archived_at' => 'datetime'];
    protected $hidden = ['request','request_ciphertext','email','phone'];
}
