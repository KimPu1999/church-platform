<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventRegistration extends Model
{
    protected $table = 'event_registrations';
    protected $fillable = ['registration_reference', 'event_id', 'member_id', 'user_id', 'visitor_name', 'email', 'phone', 'participant_count', 'status', 'consent_status', 'notes'];
    protected $casts = ['participant_count' => 'integer'];
}
