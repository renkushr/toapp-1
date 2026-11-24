<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class InvestorInvestment extends Model
{
    public const STATUS_REQUESTED = 'requested';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_FAILED = 'failed';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'integer',
        'checkout_expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'failed_at' => 'datetime',
        'payment_meta' => 'array',
    ];

    public function investor()
    {
        return $this->belongsTo(Investor::class);
    }

    public function package()
    {
        return $this->belongsTo(InvestorPackage::class, 'investor_package_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_REQUESTED => 'Requested',
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_FAILED => 'Failed',
            default => ucfirst($this->status),
        };
    }

    public function isOpenCheckout(): bool
    {
        return $this->status === self::STATUS_REQUESTED
            && $this->checkout_expires_at
            && $this->checkout_expires_at->isFuture();
    }

    public function markCheckoutExpired(): void
    {
        if ($this->status !== self::STATUS_REQUESTED) {
            return;
        }

        $this->update([
            'status' => self::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'failure_reason' => $this->failure_reason ?: 'Checkout session expired',
        ]);
    }

    public static function makeReference(): string
    {
        do {
            $ref = 'INV-' . strtoupper(Str::random(10));
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }
}
