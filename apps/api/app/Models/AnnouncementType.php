<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AnnouncementType extends Model { protected $fillable=['name','myanmar_name','code','description','icon','color','status','display_order']; }
