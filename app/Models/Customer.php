<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'session_token',
        'name',
        'phone',
        'channel',
        'notes',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * Nama tampil untuk dashboard admin; pelanggan web sering anonim.
     */
    public function displayName(): string
    {
        return $this->name ?: 'Pelanggan #'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }
}
