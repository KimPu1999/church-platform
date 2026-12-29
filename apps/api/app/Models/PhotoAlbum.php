<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhotoAlbum extends Model
{
    protected $table = 'photo_albums';
    protected $fillable = ['title', 'title_my', 'description', 'description_my', 'slug', 'year', 'fellowship_id', 'fellowship_year_id', 'event_id', 'activity_id', 'category_id', 'event_date', 'album_date', 'cover_url', 'is_public', 'visibility', 'publication_status', 'status', 'scheduled_at', 'expires_at', 'is_featured', 'featured_priority', 'created_by', 'updated_by', 'archived_at'];
    protected $casts = ['event_date' => 'date', 'album_date' => 'date', 'scheduled_at' => 'datetime', 'expires_at' => 'datetime', 'archived_at' => 'datetime', 'is_public' => 'boolean', 'is_featured' => 'boolean'];

    public function category() { return $this->belongsTo(GalleryCategory::class, 'category_id'); }
    public function galleryPhotos() { return $this->hasMany(GalleryAlbumPhoto::class, 'album_id'); }
    public function photos() { return $this->hasMany(GalleryAlbumPhoto::class, 'album_id'); }
}
