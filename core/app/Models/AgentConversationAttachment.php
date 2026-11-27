<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class AgentConversationAttachment extends Model
{
    protected $guarded = ['id'];

    public function message()
    {
        return $this->belongsTo(AgentConversationMessage::class, 'message_id');
    }

    public function url(): string
    {
        return URL::temporarySignedRoute(
            'secure.agent_chat.attachment',
            now()->addHours(6),
            ['attachment' => $this->id]
        );
    }

    public function isImage(): bool
    {
        if ($this->mime_type && str_starts_with($this->mime_type, 'image/')) {
            return true;
        }

        return in_array(strtolower(pathinfo($this->file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
    }
}
