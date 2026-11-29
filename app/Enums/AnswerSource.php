<?php

namespace App\Enums;

/**
 * Sumber jawaban sebuah intent.
 *
 * Prinsip yang dipegang sistem ini: model bahasa menentukan MAKSUD pesan,
 * sedangkan jawaban untuk hal-hal faktual (angka, alamat, jam buka) diambil
 * dari database. Dengan begitu AI tidak mungkin mengarang fakta yang bisa
 * merugikan pelanggan.
 */
enum AnswerSource: string
{
    /** Angka diambil dari tabel `products`. */
    case Produk = 'produk';

    /** Kalimat tetap dari kolom `response_template`. */
    case Templat = 'templat';

    /** Disusun bebas oleh model bahasa. */
    case Ai = 'ai';

    /** Selalu diteruskan ke admin manusia. */
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Produk => 'Database produk',
            self::Templat => 'Templat tetap',
            self::Ai => 'Disusun AI',
            self::Admin => 'Selalu ke Admin',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Produk => 'Angka stok & harga diambil dari tabel produk. AI tidak pernah menyebut angkanya.',
            self::Templat => 'Kalimat di bawah dipakai apa adanya dan tidak boleh diubah AI. Cocok untuk alamat, jam buka, ongkir.',
            self::Ai => 'AI menyusun sendiri balasannya. Cocok untuk sapaan atau obrolan ringan.',
            self::Admin => 'Percakapan langsung dieskalasi ke Admin CS. Cocok untuk keluhan.',
        };
    }

    /** Jawaban intent ini PASTI, bukan hasil karangan AI. */
    public function isAuthoritative(): bool
    {
        return $this === self::Produk || $this === self::Templat;
    }

    /**
     * Nilai untuk aturan validasi `Rule::in(...)`.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
