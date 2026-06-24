<?php

namespace App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    use HasUlids;

    protected $fillable = [
        'job_posting_id', 'name', 'email', 'phone',
        'cv_path', 'portfolio_url', 'cover_letter',
        'status', 'status_updated_by', 'status_updated_at',
        'interview_at', 'interview_location', 'interview_notes',
        'admin_notes',
    ];

    protected $casts = [
        'interview_at'      => 'datetime',
        'status_updated_at' => 'datetime',
    ];

    public function posting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class, 'job_posting_id');
    }

    public function statusUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_updated_by');
    }
}
