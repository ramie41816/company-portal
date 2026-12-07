<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'email',
        'password',
        'status',
        'info_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function userInfo()
    {
        return $this->belongsTo(UserInfo::class, 'info_id');
    }

    // Relationship with Roles
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    // Users holding the admin role
    public function scopeAdmins($query)
    {
        return $query->whereHas('roles', fn ($q) => $q->where('name', 'admin'));
    }

    // Display name of the user's first role, for badges and the top bar
    public function roleLabel(): string
    {
        return $this->roles->first()?->display_name ?? 'No Role';
    }

    // Check if user has a specific role
    public function hasRole($roleName)
    {
        return $this->roles()->where('name', $roleName)->exists();
    }

    // Full access comes from the admin role only, never from a fixed user id
    public function isSuperAdmin()
    {
        return $this->roles()->whereIn('name', ['admin', 'super admin'])->exists();
    }

    public function isModuleAdmin($module)
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->roles()->where(function ($query) use ($module) {
            $query->where('name', 'like', '%admin%')
                ->orWhere('name', 'like', '%' . $module . '%admin%');
        })->exists();
    }

    // Check if user has permission, bypassing if super admin or ID 1
    public function hasPermission($permissionName)
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->roles()->whereHas('permissions', function ($query) use ($permissionName) {
            $query->where('name', $permissionName);
        })->exists();
    }
}
