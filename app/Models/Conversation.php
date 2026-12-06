<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Conversation extends Model
{
    use SoftDeletes;

    public const STATUS_BOT = 'bot';

    public const STATUS_WAITING = 'menunggu_admin';

    public const STATUS_HANDLED = 'ditangani';

    public const STATUS_CLOSED = 'selesai';

    protected $fillable = [
        'customer_id',
        'assigned_user_id',
        'channel',
        'status',
        'last_intent',
        'last_confidence',
        'message_count',
        'last_message_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'last_confidence' => 'decimal:4',
            'last_message_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * Percakapan yang menunggu diambil alih admin (confidence di bawah ambang).
     */
    public function scopeWaitingForAdmin(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_WAITING);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_CLOSED);
    }

    public function isWaitingForAdmin(): bool
    {
        return $this->status === self::STATUS_WAITING;
    }

    public function isHandled(): bool
    {
        return $this->status === self::STATUS_HANDLED;
    }

    /**
     * Label status berbahasa Indonesia untuk tampilan.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_BOT => 'Dijawab Bot',
            self::STATUS_WAITING => 'Perlu Admin',
            self::STATUS_HANDLED => 'Ditangani Admin',
            self::STATUS_CLOSED => 'Selesai',
            default => ucfirst((string) $this->status),
        };
    }
}
