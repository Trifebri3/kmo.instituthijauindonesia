<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Organization extends Model
{
    protected $fillable = ['name', 'slug', 'type', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function members()
    {
        return $this->hasMany(OrganizationMember::class)->where('is_active', true);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'organization_members')
            ->withPivot(['roles', 'is_team_admin', 'is_active'])
            ->withTimestamps();
    }

    public function contents()
    {
        return $this->hasMany(Content::class);
    }

    public function invitations()
    {
        return $this->hasMany(TeamInvitation::class)->latest();
    }
}
