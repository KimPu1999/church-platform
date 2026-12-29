<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaAsset extends Model
{
    protected $fillable = ['storage_disk', 'storage_key', 'original_filename', 'mime_type', 'size_bytes', 'width', 'height', 'checksum', 'processing_status', 'visibility', 'uploaded_by'];
    protected $casts = ['size_bytes' => 'integer', 'width' => 'integer', 'height' => 'integer'];

    public function derivatives() { return $this->hasMany(MediaDerivative::class); }
}
