<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockMovement extends Model
{
    use SoftDeletes;
    public const TYPE_IN = 'masuk';

    public const TYPE_OUT = 'keluar';

    public const TYPE_OPNAME = 'opname';

    protected $fillable = [
        'product_id',
        'user_id',
        'type',
        'quantity',
        'stock_before',
        'stock_after',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'stock_before' => 'decimal:2',
            'stock_after' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_IN => 'Stok Masuk',
            self::TYPE_OUT => 'Stok Keluar',
            self::TYPE_OPNAME => 'Stok Opname',
            default => ucfirst((string) $this->type),
        };
    }

    /**
     * Contoh: "+20", "-3", "0".
     */
    public function formattedQuantity(): string
    {
        $nilai = (float) $this->quantity;

        if ($nilai > 0) {
            return '+'.$this->trimNumber($nilai);
        }

        return $this->trimNumber($nilai);
    }

    private function trimNumber(float $value): string
    {
        $teks = number_format($value, 2, ',', '.');

        return rtrim(rtrim($teks, '0'), ',');
    }
}
