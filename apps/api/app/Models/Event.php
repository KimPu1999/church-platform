<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $table = 'events';
    protected $fillable = ['title', 'title_my', 'slug', 'description', 'description_my', 'event_code', 'category_id', 'fellowship_id', 'fellowship_year_id', 'venue_id', 'cover_media_id', 'starts_at', 'ends_at', 'timezone', 'location', 'visibility', 'status', 'capacity', 'registration_enabled', 'registration_starts_at', 'registration_ends_at', 'published_at', 'is_public', 'is_featured', 'created_by', 'updated_by', 'archived_at'];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'registration_starts_at' => 'datetime', 'registration_ends_at' => 'datetime', 'published_at' => 'datetime', 'archived_at' => 'datetime', 'registration_enabled' => 'boolean', 'is_public' => 'boolean', 'is_featured' => 'boolean'];

    public function category() { return $this->belongsTo(EventCategory::class, 'category_id'); }
    public function venue() { return $this->belongsTo(EventVenue::class, 'venue_id'); }
    public function registrations() { return $this->hasMany(EventRegistration::class, 'event_id'); }
}
