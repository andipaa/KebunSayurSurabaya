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
        'font_sans',
        'font_display',
        'font_display_follow_sans',
        'font_scope_public',
        'font_scope_admin',
        'font_scope_print',
        'wa_number',
        'notif_sound_path',
        'maps_embed_url',
        'maps_directions_url',
    ];

    protected function casts(): array
    {
        return [
            'courier_cost' => 'decimal:2',
            'font_display_follow_sans' => 'boolean',
            'font_scope_public' => 'boolean',
            'font_scope_admin' => 'boolean',
            'font_scope_print' => 'boolean',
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

    /**
     * Nomor WhatsApp toko untuk menerima konfirmasi pesanan.
     * Dikembalikan dalam format internasional tanpa tanda baca (mis. 628135795482).
     */
    public function waNumber(): string
    {
        $nomor = (string) ($this->wa_number ?: '628135795482');

        return preg_replace('/\D+/', '', $nomor) ?: '628135795482';
    }

    /**
     * URL berkas nada notifikasi yang diunggah pemilik toko.
     * Null berarti panel memakai nada bawaan (Web Audio API).
     */
    public function notifSoundUrl(): ?string
    {
        if (empty($this->notif_sound_path)) {
            return null;
        }

        if (str_starts_with($this->notif_sound_path, 'http')) {
            return $this->notif_sound_path;
        }

        // Lewat route file.view agar tetap jalan di shared hosting tanpa symlink.
        return route('file.view', ['path' => ltrim($this->notif_sound_path, '/')]);
    }

    /**
     * Nama berkas nada notifikasi untuk ditampilkan di form pengaturan.
     */
    public function notifSoundName(): ?string
    {
        return empty($this->notif_sound_path) ? null : basename($this->notif_sound_path);
    }

    /* ============================================================
       FONT & TIPOGRAFI WEB
       ============================================================ */

    public const DEFAULT_FONT_SANS = 'Plus Jakarta Sans';

    public const DEFAULT_FONT_DISPLAY = 'Fraunces';

    /** Nama font teks utama yang aman dipakai di CSS & URL. */
    public function fontSansName(): string
    {
        return $this->safeFontName($this->font_sans) ?: self::DEFAULT_FONT_SANS;
    }

    /** Nama font judul, atau null bila mitra memilih ikut font teks utama. */
    public function fontDisplayName(): ?string
    {
        if ($this->font_display_follow_sans) {
            return null;
        }

        return $this->safeFontName($this->font_display) ?: self::DEFAULT_FONT_DISPLAY;
    }

    public function fontSansStack(): string
    {
        return "'" . $this->fontSansName() . "', ui-sans-serif, system-ui, sans-serif";
    }

    public function fontDisplayStack(): string
    {
        $display = $this->fontDisplayName();

        if (! $display) {
            return $this->fontSansStack();
        }

        return "'" . $display . "', Georgia, 'Times New Roman', serif";
    }

    /**
     * URL stylesheet Bunny Fonts untuk kombinasi font terpilih.
     * Bunny dipakai karena ringan, gratis, dan sudah dipakai layout saat ini.
     */
    public function fontStylesheetUrl(): string
    {
        $sans = $this->fontSlug($this->fontSansName());
        $display = $this->fontDisplayName();

        $families = [$sans . ':400,500,600,700,800'];

        if ($display) {
            $slugDisplay = $this->fontSlug($display);

            if ($slugDisplay !== $sans) {
                $families[] = $slugDisplay . ':500,600,700';
            }
        }

        return 'https://fonts.bunny.net/css?family=' . implode('|', $families) . '&display=swap';
    }

    /** Apakah penggantian font diaktifkan untuk area tertentu. */
    public function fontScopeActive(string $scope): bool
    {
        return match ($scope) {
            'public' => (bool) $this->font_scope_public,
            'admin' => (bool) $this->font_scope_admin,
            'print' => (bool) $this->font_scope_print,
            default => false,
        };
    }

    /** Bersihkan nama font dari karakter berbahaya (XSS / CSS injection). */
    private function safeFontName(?string $name): string
    {
        return trim((string) preg_replace('/[^A-Za-z0-9 \-]/', '', (string) $name));
    }

    private function fontSlug(string $name): string
    {
        return strtolower(str_replace(' ', '-', $this->safeFontName($name)));
    }
}
