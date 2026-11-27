<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentApplicationFile extends Model
{
    protected $guarded = ['id'];

    public function application()
    {
        return $this->belongsTo(AgentApplication::class, 'application_id');
    }

    public function url(): string
    {
        return route('toapp.admin.agent_applications.files.download', $this);
    }
}
