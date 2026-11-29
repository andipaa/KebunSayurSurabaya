<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use HasFactory, SoftDeletes;

    public const CATEGORY_BIBIT = 'bibit_benih';
    public const CATEGORY_PUPUK = 'pupuk_nutrisi';
    public const CATEGORY_PACKING = 'kemasan_packing';
    public const CATEGORY_OPERASIONAL = 'operasional';
    public const CATEGORY_PERALATAN = 'peralatan';
    public const CATEGORY_LAINNYA = 'lainnya';

    protected $fillable = [
        'user_id',
        'category',
        'amount',
        'spent_at',
        'description',
        'receipt_proof',
    ];

    protected function casts(): array
    {
        return [
            'spent_at' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public static function categories(): array
    {
        return [
            self::CATEGORY_BIBIT => 'Benih & Bibit Sayur',
            self::CATEGORY_PUPUK => 'Pupuk & Nutrisi AB Mix',
            self::CATEGORY_PACKING => 'Plastik & Kardus Packing',
            self::CATEGORY_OPERASIONAL => 'Operasional & Bensin Kurir',
            self::CATEGORY_PERALATAN => 'Alat Kebun & Media Tanam',
            self::CATEGORY_LAINNYA => 'Lain-lain',
        ];
    }

    public function categoryLabel(): string
    {
        return static::categories()[$this->category] ?? ucfirst(str_replace('_', ' ', $this->category));
    }

    public function receiptProofUrl(): ?string
    {
        if (! $this->receipt_proof) {
            return null;
        }

        return str_starts_with($this->receipt_proof, 'http') || str_starts_with($this->receipt_proof, '/')
            ? $this->receipt_proof
            : '/storage/' . $this->receipt_proof;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
