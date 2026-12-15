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
        'step_order',
        'flow_mode',
        'title',
        'description',
        'deadline',
        'priority',
        'status',
        'submission_url',
        'notes',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_primary_pic' => 'boolean',
            'step_order' => 'integer',
            'deadline' => 'date',
            'completed_at' => 'datetime',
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
