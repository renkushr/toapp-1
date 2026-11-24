<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvestorPackage extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'status' => 'boolean',
        'min_amount' => 'integer',
        'max_amount' => 'integer',
        'sort_order' => 'integer',
    ];

    public function investments()
    {
        return $this->hasMany(InvestorInvestment::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function acceptsAmount(int $amount): bool
    {
        if ($amount < 100 || $amount % 100 !== 0) {
            return false;
        }

        if ($amount < (int) $this->min_amount) {
            return false;
        }

        if ($this->max_amount !== null && $amount > (int) $this->max_amount) {
            return false;
        }

        return true;
    }
}
