<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentApplication extends Model
{
    // Legacy
    public const STATUS_PENDING = 'pending';
    public const STATUS_INTERVIEWING = 'interviewing';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    // New flow
    public const STATUS_REGISTERED = 'registered';
    public const STATUS_CONFIRM_INFORMATION = 'confirm_information';
    public const STATUS_INTERVIEW_CONFIRMATION = 'interview_confirmation';
    public const STATUS_INTERVIEW_CONFIRMED = 'interview_confirmed';
    public const STATUS_UNCONFIRMED = 'unconfirmed';
    public const STATUS_AGENT_CONFIRMED = 'agent_confirmed';

    protected $guarded = ['id'];

    protected $casts = [
        'date_of_birth' => 'date',
        'license_expiry' => 'date',
        'rejected_at' => 'datetime',
        'approved_at' => 'datetime',
        'information_confirmed_at' => 'datetime',
        'interview_at' => 'datetime',
        'interview_sent_at' => 'datetime',
        'interview_confirmed_at' => 'datetime',
        'interview_declined_at' => 'datetime',
    ];

    public function applicant()
    {
        return $this->belongsTo(AgentApplicant::class, 'applicant_id');
    }

    public function primaryLicenseState()
    {
        return $this->belongsTo(AgentLicenseState::class, 'primary_license_state_id');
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

    /** Full name without "N/A"/"NA" placeholders (e.g. an applicant with no middle name). */
    public function fullName(): string
    {
        return $this->displayName();
    }

    public function displayName(): string
    {
        return trim(collect([$this->first_name, $this->middle_name, $this->last_name])
            ->map(fn ($part) => $this->displayValue($part))
            ->filter()
            ->implode(' '));
    }

    public function displayValue(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || $this->isNotApplicable($value) ? null : $value;
    }

    public function displayLicenseNumber(): ?string
    {
        $parts = preg_split('/\s*,\s*/', (string) $this->license_number) ?: [];
        $kept = array_values(array_filter(array_map(fn ($part) => $this->displayValue($part), $parts)));

        return $kept === [] ? null : implode(', ', $kept);
    }

    public function displayAddress(): ?string
    {
        $lines = preg_split("/\r\n|\n|\r/", (string) $this->address) ?: [];
        $kept = [];
        foreach ($lines as $line) {
            $clean = $this->displayValue($line);
            if ($clean !== null) {
                $kept[] = $clean;
            }
        }

        return $kept === [] ? null : implode("\n", $kept);
    }

    public function isNotApplicable(mixed $value): bool
    {
        $value = trim((string) $value);

        return strcasecmp($value, 'N/A') === 0 || strcasecmp($value, 'NA') === 0;
    }

    /**
     * Normalize legacy statuses into the current flow vocabulary.
     */
    public function flowStatus(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => self::STATUS_REGISTERED,
            self::STATUS_INTERVIEWING => self::STATUS_INTERVIEW_CONFIRMATION,
            self::STATUS_APPROVED => self::STATUS_AGENT_CONFIRMED,
            default => (string) $this->status,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->flowStatus()) {
            self::STATUS_REGISTERED => 'Registered',
            self::STATUS_CONFIRM_INFORMATION => 'Confirm information',
            self::STATUS_INTERVIEW_CONFIRMATION => 'Interview confirmation',
            self::STATUS_INTERVIEW_CONFIRMED => 'Interview confirmed',
            self::STATUS_UNCONFIRMED => 'Unconfirmed',
            self::STATUS_AGENT_CONFIRMED => 'Agent confirmed',
            self::STATUS_REJECTED => 'Rejected',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    /**
     * Steps for admin UI stepper (excludes rejected branch).
     *
     * @return list<array{key:string,label:string,state:string}>
     */
    public function flowSteps(): array
    {
        $current = $this->flowStatus();

        if ($current === self::STATUS_REJECTED) {
            return [
                ['key' => 'registered', 'label' => 'Registered', 'state' => 'done'],
                ['key' => 'rejected', 'label' => 'Rejected', 'state' => 'current'],
            ];
        }

        $order = [
            self::STATUS_REGISTERED,
            self::STATUS_CONFIRM_INFORMATION,
            self::STATUS_INTERVIEW_CONFIRMATION,
            self::STATUS_INTERVIEW_CONFIRMED,
            self::STATUS_AGENT_CONFIRMED,
        ];

        // Unconfirmed sits on step 3 visually, with a branch flag.
        $effective = $current === self::STATUS_UNCONFIRMED
            ? self::STATUS_INTERVIEW_CONFIRMATION
            : $current;

        $currentIndex = array_search($effective, $order, true);
        if ($currentIndex === false) {
            $currentIndex = 0;
        }

        $steps = [];
        foreach ($order as $index => $key) {
            $label = match ($key) {
                self::STATUS_REGISTERED => 'Registered',
                self::STATUS_CONFIRM_INFORMATION => 'Confirm information',
                self::STATUS_INTERVIEW_CONFIRMATION => $current === self::STATUS_UNCONFIRMED
                    ? 'Interview (Unconfirmed)'
                    : 'Interview confirmation',
                self::STATUS_INTERVIEW_CONFIRMED => 'Interview confirmed',
                self::STATUS_AGENT_CONFIRMED => 'Agent confirmed',
                default => $key,
            };

            if ($index < $currentIndex) {
                $state = 'done';
            } elseif ($index === $currentIndex) {
                $state = 'current';
            } else {
                $state = $key === self::STATUS_AGENT_CONFIRMED ? 'later' : 'todo';
            }

            $steps[] = [
                'key' => $key,
                'label' => $label,
                'state' => $state,
            ];
        }

        return $steps;
    }

    public function canScheduleInterview(): bool
    {
        return in_array($this->flowStatus(), [
            self::STATUS_REGISTERED,
            self::STATUS_PENDING,
            self::STATUS_CONFIRM_INFORMATION,
            self::STATUS_INTERVIEW_CONFIRMATION,
            self::STATUS_INTERVIEW_CONFIRMED,
            self::STATUS_UNCONFIRMED,
            self::STATUS_INTERVIEWING,
        ], true);
    }

    public function needsReschedule(): bool
    {
        return $this->flowStatus() === self::STATUS_UNCONFIRMED
            || ($this->interview_declined_at && !$this->isTerminalApproved() && !$this->isRejected());
    }

    public function canCreateAgentAccount(): bool
    {
        return $this->flowStatus() === self::STATUS_INTERVIEW_CONFIRMED;
    }

    public function isTerminalApproved(): bool
    {
        return in_array($this->flowStatus(), [self::STATUS_AGENT_CONFIRMED, self::STATUS_APPROVED], true);
    }

    public function isRejected(): bool
    {
        return $this->flowStatus() === self::STATUS_REJECTED;
    }

    /** Red badge bucket: still in steps 1–3 (not confirmed interview, not agent yet). */
    public function isPipelineEarly(): bool
    {
        if ($this->isRejected() || $this->isTerminalApproved()) {
            return false;
        }

        return !in_array($this->flowStatus(), [self::STATUS_INTERVIEW_CONFIRMED], true);
    }

    /**
     * Board column completion helpers for the mockup table.
     *
     * @return array{information:bool,received:bool,invitation:bool,response:string,account:bool}
     * response: pending|confirmed|declined
     */
    public function boardProgress(): array
    {
        $status = $this->flowStatus();
        $invitationSent = filled($this->interview_sent_at) || in_array($status, [
            self::STATUS_INTERVIEW_CONFIRMATION,
            self::STATUS_INTERVIEW_CONFIRMED,
            self::STATUS_UNCONFIRMED,
            self::STATUS_AGENT_CONFIRMED,
        ], true);

        $response = 'pending';
        if ($status === self::STATUS_INTERVIEW_CONFIRMED || $status === self::STATUS_AGENT_CONFIRMED) {
            $response = 'confirmed';
        } elseif ($status === self::STATUS_UNCONFIRMED || filled($this->interview_declined_at)) {
            $response = 'declined';
        }

        return [
            'information' => true,
            'received' => true,
            'invitation' => $invitationSent,
            'response' => $response,
            'account' => $this->isTerminalApproved(),
        ];
    }
}
