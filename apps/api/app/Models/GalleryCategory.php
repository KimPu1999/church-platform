<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GalleryCategory extends Model
{
    protected $fillable = ['name', 'myanmar_name', 'code', 'description', 'icon', 'color', 'display_order', 'status'];
}
