<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN_CS = 'admin_cs';

    public const ROLE_PEMILIK = 'pemilik';

    public const ROLE_KASIR = 'kasir';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'is_active',
        'last_seen_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * Percakapan yang sedang/sudah ditangani user ini (sebagai admin CS).
     */
    public function handledConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'assigned_user_id');
    }

    /**
     * Balasan yang dikirim user ini sebagai admin.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function isAdminCs(): bool
    {
        return $this->role === self::ROLE_ADMIN_CS;
    }

    public function isPemilik(): bool
    {
        return $this->role === self::ROLE_PEMILIK;
    }

    public function isKasir(): bool
    {
        return $this->role === self::ROLE_KASIR;
    }

    /**
     * Label peran berbahasa Indonesia untuk tampilan.
     */
    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN_CS => 'Admin CS',
            self::ROLE_PEMILIK => 'Pemilik',
            self::ROLE_KASIR => 'Kasir',
            default => ucfirst((string) $this->role),
        };
    }

    /**
     * Inisial nama untuk avatar, mis. "Budi Santoso" -> "BS".
     */
    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];

        return collect($parts)
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: '?';
    }
}
