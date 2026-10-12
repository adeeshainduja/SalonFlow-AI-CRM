<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiToolCall extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'ai_conversation_id',
        'tool_name',
        'arguments',
        'response',
        'execution_status',
        'executed_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'arguments' => 'array',
            'response' => 'array',
            'executed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }
}
