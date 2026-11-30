<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSetting extends Model
{
    protected $fillable = [
        'qris_image',
        'qris_merchant_name',
        'qris_nmid',
        'bca_account_no',
        'bca_account_name',
        'mandiri_account_no',
        'mandiri_account_name',
        'other_bank_info',
        'courier_cost',
        'delivery_hours',
        'operational_hours',
        'company_profile_pdf',
        'logo_path',
        'maps_embed_url',
        'maps_directions_url',
    ];

    protected function casts(): array
    {
        return [
            'courier_cost' => 'decimal:2',
        ];
    }

    /**
     * Ambil setting pembayaran aktif (singleton).
     */
    public static function current(): self
    {
        return static::firstOrCreate([], [
            'qris_image' => '/images/qris-dummy.svg',
            'qris_merchant_name' => 'PT. KEBUN SAYUR SURABAYA',
            'qris_nmid' => 'ID1020261110001',
            'bca_account_no' => '829-012-3456',
            'bca_account_name' => 'PT Kebun Sayur Surabaya',
            'mandiri_account_no' => '142-00-9876-5432',
            'mandiri_account_name' => 'PT Kebun Sayur Surabaya',
            'other_bank_info' => 'Bisa via GoPay, OVO, ShopeePay, Dana ke nomor: 0812-3456-7890',
            'courier_cost' => 0,
            'delivery_hours' => '05.00 – 10.00 WIB',
            'operational_hours' => 'Senin – Sabtu : 07.00 – 17.00 WIB',
        ]);
    }

    /**
     * URL gambar QRIS yang valid.
     */
    public function qrisImageUrl(): string
    {
        if (! empty($this->qris_image)) {
            return str_starts_with($this->qris_image, 'http') || str_starts_with($this->qris_image, '/')
                ? $this->qris_image
                : '/storage/' . $this->qris_image;
        }

        return '/images/qris-dummy.svg';
    }

    /**
     * URL file Company Profile PDF (fallback ke default PDF jika belum diunggah).
     */
    public function companyProfileUrl(): string
    {
        if (! empty($this->company_profile_pdf)) {
            return str_starts_with($this->company_profile_pdf, 'http') || str_starts_with($this->company_profile_pdf, '/')
                ? $this->company_profile_pdf
                : '/storage/' . $this->company_profile_pdf;
        }

        return '/documents/Company-Profile-Kebun-Sayur-Surabaya.pdf';
    }

    /**
     * URL logo toko yang valid (fallback null jika belum diunggah).
     */
    public function logoUrl(): ?string
    {
        if (! empty($this->logo_path)) {
            return str_starts_with($this->logo_path, 'http') || str_starts_with($this->logo_path, '/')
                ? $this->logo_path
                : '/storage/' . $this->logo_path;
        }

        return null;
    }
}
