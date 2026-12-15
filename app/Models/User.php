<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'whatsapp',
    'job_title',
    'avatar_url',
    'is_active',
    'email_verified_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin' || in_array(strtolower($this->email), [
            'dti@instituthijauindonesia.or.id',
            'admin@instituthijauindonesia.or.id',
        ], true);
    }

    public function normalizedRole(): string
    {
        if ($this->isSuperAdmin()) {
            return 'super_admin';
        }

        if (in_array($this->role, ['ketua_tim', 'admin_team'], true)) {
            return 'ketua_tim';
        }

        if ($this->memberships()->where('is_team_admin', true)->exists()) {
            return 'ketua_tim';
        }

        return 'user';
    }

    public function isKetuaTim(): bool
    {
        return $this->normalizedRole() === 'ketua_tim';
    }

    public function isUserRole(): bool
    {
        return $this->normalizedRole() === 'user';
    }

    public function dashboardRoute(): string
    {
        return match ($this->normalizedRole()) {
            'super_admin' => 'superadmin.dashboard',
            'ketua_tim' => 'ketua_tim.dashboard',
            default => 'user.dashboard',
        };
    }

    public function memberships()
    {
        return $this->hasMany(OrganizationMember::class)->where('is_active', true);
    }

    public function organizations()
    {
        return $this->belongsToMany(Organization::class, 'organization_members')
            ->withPivot(['roles', 'is_team_admin', 'is_active'])
            ->withTimestamps();
    }

    public function isTeamAdminOf(int $organizationId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->memberships()
            ->where('organization_id', $organizationId)
            ->where('is_team_admin', true)
            ->exists();
    }

    public function tasks()
    {
        return $this->hasMany(ContentTask::class, 'assigned_to');
    }
}
