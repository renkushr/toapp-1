<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class InvestorInvitation extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_RESEND_REQUESTED = 'resend_requested';
    public const STATUS_USED = 'used';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';

    protected $guarded = ['id'];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
        'resend_requested_at' => 'datetime',
    ];

    public function investor()
    {
        return $this->belongsTo(Investor::class);
    }

    public function createdByAdmin()
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function isUsable(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_RESEND_REQUESTED], true)
            && $this->expires_at
            && $this->expires_at->isFuture();
    }

    public function isExpired(): bool
    {
        if ($this->status === self::STATUS_USED || $this->status === self::STATUS_REVOKED) {
            return false;
        }

        return !$this->expires_at || $this->expires_at->isPast();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Pending',
            self::STATUS_RESEND_REQUESTED => 'Resend requested',
            self::STATUS_USED => 'Used',
            self::STATUS_EXPIRED => 'Expired',
            self::STATUS_REVOKED => 'Revoked',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public static function generateCode(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function refreshCode(int $days = 7): void
    {
        $this->code = static::generateCode();
        $this->expires_at = now()->addDays($days);
        $this->status = self::STATUS_PENDING;
        $this->resend_requested_at = null;
        $this->send_count = (int) $this->send_count + 1;
        $this->save();
    }
}
