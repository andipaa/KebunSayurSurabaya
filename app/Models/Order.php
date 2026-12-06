<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Transaksi penjualan yang dibuat di layar Kasir (POS).
 */
class Order extends Model
{
    use SoftDeletes;
    public const STATUS_PAID = 'dibayar';

    public const STATUS_CANCELLED = 'dibatalkan';

    public const STATUS_PENDING = 'menunggu_konfirmasi';

    public const STATUS_CONFIRMED = 'dikonfirmasi';

    public const STATUS_SHIPPED = 'dikirim';

    public const STATUS_AWAITING_PAYMENT = 'menunggu_pembayaran';

    protected $fillable = [
        'invoice_no',
        'kasir_id',
        'customer_id',
        'conversation_id',
        'customer_name',
        'phone',
        'shipping_address',
        'shipping_type',
        'shipping_cost',
        'subtotal',
        'discount',
        'total',
        'paid',
        'change',
        'payment_method',
        'payment_proof',
        'status',
        'note',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'shipping_cost' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid' => 'decimal:2',
            'change' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PAID);
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Apakah pesanan diambil sendiri di kebun (bukan diantar kurir).
     */
    public function isPickup(): bool
    {
        return $this->shipping_type === 'pickup';
    }

    public function paymentLabel(): string
    {
        return match ($this->payment_method) {
            'tunai' => 'Tunai',
            'transfer' => 'Transfer',
            'qris' => 'QRIS',
            'cod' => 'Bayar di Tempat (COD)',
            default => ucfirst((string) $this->payment_method),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'Selesai & Lunas',
            self::STATUS_CANCELLED => 'Dibatalkan',
            self::STATUS_PENDING => 'Menunggu Konfirmasi',
            self::STATUS_CONFIRMED => 'Dikonfirmasi (Disiapkan)',
            // Tahap 3 berbeda sesuai metode pemenuhan pesanan.
            self::STATUS_SHIPPED => $this->isPickup() ? 'Siap Diambil di Kebun' : 'Sedang Dikirim',
            self::STATUS_AWAITING_PAYMENT => 'Menunggu Pembayaran',
            default => ucfirst((string) $this->status),
        };
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::STATUS_PENDING => 'bg-amber-100 text-amber-800 border-amber-200',
            self::STATUS_CONFIRMED => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            self::STATUS_SHIPPED => $this->isPickup()
                ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
                : 'bg-sky-100 text-sky-800 border-sky-200',
            self::STATUS_AWAITING_PAYMENT => 'bg-amber-100 text-amber-800 border-amber-200',
            self::STATUS_CANCELLED => 'bg-rose-100 text-rose-800 border-rose-200',
            default => 'bg-brand-100 text-brand-800 border-brand-200',
        };
    }

    public function nameForReceipt(): string
    {
        return $this->customer_name ?: 'Pelanggan Umum';
    }
}
