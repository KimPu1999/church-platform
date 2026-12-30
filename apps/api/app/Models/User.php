<?php

namespace App\Models;

use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements \Illuminate\Contracts\Auth\MustVerifyEmail
{
    use HasApiTokens, Notifiable, MustVerifyEmailTrait;

    protected $fillable = ['name', 'myanmar_name', 'email', 'phone', 'date_of_birth', 'gender', 'address', 'password', 'role', 'auth_role', 'account_status', 'member_id', 'church_id', 'mfa_last_used_step'];
    protected $hidden = ['password', 'remember_token', 'mfa_secret', 'mfa_recovery_codes'];
    protected $casts = ['password' => 'hashed', 'mfa_recovery_codes' => 'array', 'last_login_at' => 'datetime', 'suspended_at' => 'datetime', 'mfa_confirmed_at' => 'datetime'];

    public function roles() { return $this->belongsToMany(Role::class); }
    public function member() { return $this->belongsTo(Member::class, 'member_id'); }
    public function memberAccountLink() { return $this->hasOne(MemberAccountLink::class, 'user_id'); }
    public function church() { return $this->belongsTo(Church::class); }

    public function hasRole(string $role): bool
    {
        $legacy = ['super_admin' => 'super_admin', 'admin' => 'church_admin', 'editor' => 'media_admin', 'viewer' => 'church_member'];
        return $this->auth_role === $role || ($this->auth_role === 'church_member' && ($legacy[$this->role] ?? null) === $role) || $this->roles()->where('slug', $role)->exists();
    }

    public function hasPermission(string $permission): bool
    {
        return $this->hasRole('super_admin') || $this->roles()->whereHas('permissions', fn ($q) => $q->where('slug', $permission))->exists();
    }

    public function canManage(): bool { return $this->hasRole('super_admin') || $this->hasRole('church_admin') || $this->role === 'admin'; }
}
