<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    public const SENDER_CUSTOMER = 'customer';

    public const SENDER_BOT = 'bot';

    public const SENDER_ADMIN = 'admin';

    public const SENDER_SYSTEM = 'system';

    protected $fillable = [
        'conversation_id',
        'user_id',
        'sender',
        'body',
        'intent',
        'confidence',
        'provider',
        'response_ms',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'decimal:4',
            'meta' => 'array',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeFromBot(Builder $query): Builder
    {
        return $query->where('sender', self::SENDER_BOT);
    }

    public function scopeFromCustomer(Builder $query): Builder
    {
        return $query->where('sender', self::SENDER_CUSTOMER);
    }
}
