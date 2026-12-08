<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUpTicket extends Model
{
    protected $fillable = [
        'requestor_id', 'created_by', 'assigned_to', 'category_id', 'site_id', 'department',
        'isUrgent', 'station', 'start', 'end', 'details', 'follow_up_reason', 'attachments',
    ];

    protected $casts = ['attachments' => 'array', 'acknowledged_at' => 'datetime'];

    public function requestor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requestor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
