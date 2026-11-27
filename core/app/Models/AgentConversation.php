<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentConversation extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function applicant()
    {
        return $this->belongsTo(AgentApplicant::class, 'applicant_id');
    }

    public function isInterview(): bool
    {
        return $this->type === 'interview';
    }

    public function messages()
    {
        return $this->hasMany(AgentConversationMessage::class, 'conversation_id');
    }

    public function latestMessage()
    {
        return $this->hasOne(AgentConversationMessage::class, 'conversation_id')->latestOfMany();
    }

    public function scopeForAgentTerritory($query, Agent $agent)
    {
        return $query
            ->where('agent_id', $agent->id)
            ->where(function ($q) {
                $q->where('type', 'client')->orWhereNull('type');
            })
            ->whereHas('user', fn ($user) => $user->forAgentTerritory($agent));
    }

    public function scopeInterview($query)
    {
        return $query->where('type', 'interview');
    }

    public static function findOrCreateFor(int $agentId, int $userId): self
    {
        return static::firstOrCreate(
            ['agent_id' => $agentId, 'user_id' => $userId],
            ['type' => 'client', 'last_message_at' => now()]
        );
    }
}
