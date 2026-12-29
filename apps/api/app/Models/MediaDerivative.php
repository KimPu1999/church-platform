<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaDerivative extends Model
{
    protected $fillable = ['media_asset_id', 'variant', 'storage_key', 'mime_type', 'size_bytes', 'width', 'height', 'processing_status'];
}
