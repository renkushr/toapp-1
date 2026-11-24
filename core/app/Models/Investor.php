<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Investor extends Authenticatable
{
    protected $guarded = ['id'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function invitation()
    {
        return $this->belongsTo(InvestorInvitation::class, 'invitation_id');
    }

    public function investments()
    {
        return $this->hasMany(InvestorInvestment::class);
    }

    public function fullName(): string
    {
        return trim(($this->firstname ?? '') . ' ' . ($this->lastname ?? '')) ?: $this->email;
    }
}
