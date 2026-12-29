<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AnnouncementCategory extends Model { protected $fillable=['name','myanmar_name','code','slug','description','icon','color','display_order','status']; }
