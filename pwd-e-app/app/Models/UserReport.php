<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserReport extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_DISMISSED = 'dismissed';

    public const REASONS = [
        'discriminatory_behavior' => 'Discriminatory Behavior (RA 7277)',
        'accessibility_noncompliance' => 'Accessibility Non-Compliance / False Claims',
        'misleading_information' => 'Misleading or Inaccurate Profile / Job Info',
        'harassment_or_abuse' => 'Harassment, Threats, or Abusive Conduct',
        'fake_or_fraudulent' => 'Fake, Scam, or Fraudulent Account',
        'spam_or_solicitation' => 'Spam or Unauthorized Solicitation',
        'other' => 'Other Compliance or Safety Concern',
    ];

    protected $fillable = [
        'reporter_id',
        'reported_user_id',
        'context_type',
        'context_id',
        'reason',
        'details',
        'status',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? ucfirst(str_replace('_', ' ', $this->reason));
    }
}
