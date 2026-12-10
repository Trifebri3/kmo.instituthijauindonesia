<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Content extends Model
{
    protected $fillable = [
        'content_code',
        'content_request_id',
        'organization_id',
        'title',
        'output_type',
        'output_format',
        'platforms',
        'target_publish_date',
        'pic_user_id',
        'script_text',
        'caption_text',
        'design_url',
        'final_file_url',
        'final_file_path',
        'publication_url',
        'publication_screenshot_path',
        'published_at',
        'status',
        'completion_notes',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'platforms' => 'array',
            'target_publish_date' => 'date',
            'published_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function request()
    {
        return $this->belongsTo(ContentRequest::class, 'content_request_id');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function pic()
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function tasks()
    {
        return $this->hasMany(ContentTask::class);
    }

    public function revisions()
    {
        return $this->hasMany(ContentRevision::class)->latest();
    }

    public function requiresPublication(): bool
    {
        return $this->output_type === 'publication_required';
    }

    /**
     * Completion Gate: memastikan bukti publikasi atau file final terpenuhi sebelum Completed.
     */
    public function meetsCompletionRequirements(): bool
    {
        if ($this->requiresPublication()) {
            return filled($this->publication_url)
                && (filled($this->publication_screenshot_path) || filled($this->final_file_url));
        }

        return filled($this->final_file_url) || filled($this->final_file_path);
    }
}
