<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventVenue extends Model
{
    protected $table = 'event_venues';
    protected $fillable = ['name', 'myanmar_name', 'venue_code', 'description', 'address', 'capacity', 'venue_type', 'equipment', 'accessibility_information', 'opening_hours', 'status'];
    protected $casts = ['equipment' => 'array', 'opening_hours' => 'array', 'capacity' => 'integer'];
}
