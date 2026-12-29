<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Church extends Model
{
    protected $fillable = ['code', 'name', 'name_my', 'timezone', 'status', 'settings'];
    protected $casts = ['settings' => 'array'];
    public function users() { return $this->hasMany(User::class); }
    public function members() { return $this->hasMany(Member::class); }
}
