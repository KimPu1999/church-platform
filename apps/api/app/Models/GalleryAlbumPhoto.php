<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GalleryAlbumPhoto extends Model
{
    protected $fillable = ['album_id', 'media_asset_id', 'caption', 'caption_my', 'alt_text', 'alt_text_my', 'sort_order', 'approval_status', 'visibility', 'processing_status', 'archived_at'];
    protected $casts = ['archived_at' => 'datetime'];

    public function media() { return $this->belongsTo(MediaAsset::class, 'media_asset_id'); }
    public function album() { return $this->belongsTo(PhotoAlbum::class, 'album_id'); }
}
