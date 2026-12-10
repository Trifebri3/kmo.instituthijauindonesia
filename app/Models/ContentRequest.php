<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentRequest extends Model
{
    protected $fillable = [
        'request_code',
        'user_id',
        'requester_name',
        'requester_email',
        'requester_whatsapp',
        'source_unit',
        'content_type',
        'title',
        'description',
        'justification',
        'publication_goal',
        'target_audience',
        'platforms',
        'output_type',
        'output_format',
        'target_publish_date',
        'urgency',
        'reference_url',
        'attachment_path',
        'status',
        'review_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'platforms' => 'array',
            'target_publish_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function contents()
    {
        return $this->hasMany(Content::class);
    }
}
