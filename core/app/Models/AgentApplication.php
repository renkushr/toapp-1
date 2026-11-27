<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentApplication extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_INTERVIEWING = 'interviewing';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $guarded = ['id'];

    protected $casts = [
        'date_of_birth' => 'date',
        'license_expiry' => 'date',
        'rejected_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function applicant()
    {
        return $this->belongsTo(AgentApplicant::class, 'applicant_id');
    }

    public function licenseStates()
    {
        return $this->belongsToMany(
            AgentLicenseState::class,
            'agent_application_license_state',
            'application_id',
            'license_state_id'
        );
    }

    public function languages()
    {
        return $this->belongsToMany(
            AgentLanguage::class,
            'agent_application_language',
            'application_id',
            'language_id'
        );
    }

    public function files()
    {
        return $this->hasMany(AgentApplicationFile::class, 'application_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    public function fullName(): string
    {
        return trim(collect([$this->first_name, $this->middle_name, $this->last_name])->filter()->implode(' '));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Pending',
            self::STATUS_INTERVIEWING => 'Interviewing',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
            default => ucfirst((string) $this->status),
        };
    }
}
