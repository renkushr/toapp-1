<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class AgentApplicant extends Authenticatable
{
    public const STATUS_PENDING_INTERVIEW = 'pending_interview';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $guarded = ['id'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function application()
    {
        return $this->hasOne(AgentApplication::class, 'applicant_id');
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function isPendingInterview(): bool
    {
        return $this->status === self::STATUS_PENDING_INTERVIEW;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }
}
