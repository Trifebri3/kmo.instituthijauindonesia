<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentTask extends Model
{
    protected $fillable = [
        'content_id',
        'assigned_to',
        'role_type',
        'is_primary_pic',
        'title',
        'description',
        'deadline',
        'priority',
        'status',
        'submission_url',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_primary_pic' => 'boolean',
            'deadline' => 'date',
        ];
    }

    public function content()
    {
        return $this->belongsTo(Content::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
