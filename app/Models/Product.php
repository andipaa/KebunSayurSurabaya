<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** Ambang peringatan stok menipis (dalam satuan produk). */
    public const LOW_STOCK_THRESHOLD = 5.0;

    protected $fillable = [
        'sku',
        'name',
        'category',
        'image',
        'unit',
        'pack_size_gram',
        'price',
        'stock',
        'min_stock',
        'overstock_threshold',
        'is_active',
    ];

    protected $appends = [
        'image_url',
        'unit_label',
        'display_price',
    ];

    public function imageUrl(): string
    {
        return $this->image ?: '/images/products/' . \Illuminate\Support\Str::slug($this->name) . '.jpg';
    }

    public function getImageUrlAttribute(): string
    {
        return $this->imageUrl();
    }

    public function getUnitLabelAttribute(): string
    {
        if ($this->unit === 'pack') {
            return $this->pack_size_gram ? "pack (±{$this->pack_size_gram}g)" : 'pack';
        }

        return 'gram';
    }

    public function getDisplayPriceAttribute(): string
    {
        if ($this->unit === 'gram') {
            // Tampilkan per 100 gram agar ramah pelanggan
            $pricePer100 = round(((float) $this->price) * 100, 0);
            return 'Rp' . number_format($pricePer100, 0, ',', '.') . '/100g';
        }

        return 'Rp' . number_format((float) $this->price, 0, ',', '.') . '/pack';
    }

    protected function casts(): array
    {
        return [
            'pack_size_gram' => 'integer',
            'price' => 'decimal:2',
            'stock' => 'decimal:2',
            'min_stock' => 'decimal:2',
            'overstock_threshold' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock', '>', 0);
    }

    public function inStock(): bool
    {
        return (float) $this->stock > 0;
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('stock', '>', 0)
            ->where(function ($sub) {
                $sub->whereColumn('stock', '<=', 'min_stock')
                    ->orWhere(function ($fallback) {
                        $fallback->whereNull('min_stock')->where('stock', '<=', self::LOW_STOCK_THRESHOLD);
                    });
            });
    }

    /**
     * habis | menipis | aman | berlebih — dipakai untuk badge & filter stok.
     */
    public function stockStatus(): string
    {
        $stock = (float) $this->stock;

        if ($stock <= 0) {
            return 'habis';
        }

        $min = (float) ($this->min_stock ?? self::LOW_STOCK_THRESHOLD);
        if ($stock <= $min) {
            return 'menipis';
        }

        $over = (float) ($this->overstock_threshold ?? 50.0);
        if ($stock > $over) {
            return 'berlebih';
        }

        return 'aman';
    }

    public function stockLabel(): string
    {
        return match ($this->stockStatus()) {
            'habis' => 'Habis',
            'menipis' => 'Menipis',
            'berlebih' => 'Berlebih',
            default => 'Aman',
        };
    }

    /**
     * Angka stok tanpa nol di belakang koma: 12,5 kg / 3 kg.
     */
    public function formattedStock(): string
    {
        $teks = number_format((float) $this->stock, 2, ',', '.');

        return rtrim(rtrim($teks, '0'), ',') ?: '0';
    }

    public function formattedPrice(): string
    {
        return 'Rp'.number_format((float) $this->price, 0, ',', '.');
    }
}
