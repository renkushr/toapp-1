<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvestorAuditLog extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'meta' => 'array',
    ];

    public static function record(
        string $action,
        ?string $actorType = null,
        ?int $actorId = null,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $meta = []
    ): self {
        return static::create([
            'action' => $action,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'meta' => $meta ?: null,
        ]);
    }
}
