<?php

namespace Database\Seeders;

use App\Enums\AnswerSource;
use App\Models\Intent;
use Illuminate\Database\Seeder;

class IntentSeeder extends Seeder
{
    /**
     * Katalog intent. Tiga kolom yang benar-benar bekerja:
     *
     *   `keywords`        -> pemicu deteksi untuk mesin cadangan offline (RuleBasedProvider)
     *   `answer_source`   -> SIAPA yang menulis kalimat jawaban (lihat App\Enums\AnswerSource)
     *   `response_template` -> kalimat pasti bila answer_source = templat
     *
     * `sample_utterances` belum dipakai mesin, disiapkan agar bisa diimpor ke
     * Dialogflow nanti.
     *
     * Prinsip anti-halusinasi: AI menentukan MAKSUD, database menentukan
     * kalimat untuk hal-hal faktual (angka, alamat, jam buka, ongkir).
     */
    public function run(): void
    {
        $intents = [
            [
                'name' => 'sapaan',
                'label' => 'Sapaan',
                'description' => 'Pelanggan membuka percakapan.',
                'keywords' => ['p', 'halo', 'hai', 'hallo', 'pagi', 'siang', 'sore', 'malam', 'assalam', 'permisi', 'selamat', 'ping', 'tes'],
                'sample_utterances' => ['Halo', 'Selamat pagi', 'Permisi mau tanya', 'P'],
                'answer_source' => AnswerSource::Ai->value,
                'response_template' => 'Halo! Selamat datang di Kebun Sayur. Saya Asisten AI yang siap membantu 24/7. Anda bisa tanya stok, harga, jam buka, atau cara order.',
            ],
            [
                'name' => 'cek_stok',
                'label' => 'Cek Stok',
                'description' => 'Pertanyaan ketersediaan produk. WAJIB dijawab dari tabel products.',
                'keywords' => ['stok', 'tersedia', 'ready', 'masih ada', 'ada nggak', 'ada gak', 'habis'],
                'sample_utterances' => ['Bayam masih ada?', 'Stok wortel berapa?', 'Cabai rawit tersedia?'],
                'answer_source' => AnswerSource::Produk->value,
                'response_template' => 'Baik, sebentar ya, saya cek dulu ketersediaan stok terbaru kami.',
            ],
            [
                'name' => 'harga',
                'label' => 'Harga',
                'description' => 'Pertanyaan harga. WAJIB dijawab dari tabel products.',
                // "berapa" sengaja TIDAK ada di sini: itu kata tanya yang bisa
                // menempel pada intent apa pun ("ongkir berapa", "stok berapa").
                // Sebelumnya kata itu membuat "ongkir ke Wonokromo berapa"
                // salah masuk ke Harga.
                'keywords' => ['harga', 'price', 'biaya', 'per kg', 'per ikat'],
                'sample_utterances' => ['Harga tomat berapa?', 'Wortel per kg berapa?'],
                'answer_source' => AnswerSource::Produk->value,
                'response_template' => 'Baik, sebentar ya, saya cek dulu daftar harga terbaru kami.',
            ],
            [
                'name' => 'jam_buka',
                'label' => 'Jam Buka',
                'description' => 'Jam operasional kasir dan pengiriman.',
                'keywords' => ['jam', 'buka', 'tutup', 'operasional', 'minggu', 'libur', 'sabtu', 'hari apa'],
                'sample_utterances' => ['Buka jam berapa?', 'Minggu buka?', 'Sabtu buka?'],
                'answer_source' => AnswerSource::Templat->value,
                'response_template' => 'Kasir & operasional Kebun Sayur buka Senin–Sabtu pukul 07.00–17.00 WIB (Hari Minggu libur). Pengiriman kurir kebun beroperasi pukul 05.00–10.00 WIB (pemesanan di luar jam tersebut dikirim esok hari). Untuk pertanyaan dan pemesanan kapan saja, Asisten AI ini aktif melayani Anda 24/7.',
            ],
            [
                'name' => 'lokasi',
                'label' => 'Lokasi Toko',
                'description' => 'Alamat dan petunjuk arah ke toko. Dijawab dari templat, bukan oleh AI.',
                'keywords' => ['lokasi', 'alamat', 'dimana', 'di mana', 'maps', 'map', 'tempat', 'toko', 'ruko', 'arah', 'patokan'],
                'sample_utterances' => ['Lokasi tokonya di mana?', 'Alamat Kebun Sayur?', 'Ada map-nya?'],
                'answer_source' => AnswerSource::Templat->value,
                'response_template' => "Lokasi Kebun Sayur Surabaya:\n"
                    ."Injoko, Jl. Gayung Kebonsari XI No.15, Ketintang, Kec. Gayungan, Surabaya, Jawa Timur 60235.\n"
                    .'Petunjuk arah: https://maps.app.goo.gl/pEGtUowDX9Q9esci7',
            ],
            [
                'name' => 'cara_order',
                'label' => 'Cara Order',
                'description' => 'Langkah pemesanan.',
                'keywords' => ['cara order', 'cara pesan', 'cara beli', 'pemesanan', 'minimal order', 'pesan'],
                'sample_utterances' => ['Cara order gimana?', 'Minimal order berapa?'],
                'answer_source' => AnswerSource::Templat->value,
                'response_template' => 'Cara order: pilih produk dan jumlah, konfirmasi alamat, lalu pesanan diproses dan diantar hari yang sama. Minimal order Rp50.000 dengan gratis ongkir di area Surabaya.',
            ],
            [
                'name' => 'pengiriman',
                'label' => 'Pengiriman',
                'description' => 'Area kirim, ongkir, estimasi sampai.',
                // "alamat" sengaja TIDAK di sini: pertanyaan alamat adalah milik
                // intent `lokasi`. Tanpa pemisahan ini, "alamat toko di mana"
                // bisa salah masuk ke Pengiriman.
                // "kirim ke" ditambahkan agar "kirim ke alamat saya" tetap
                // terbaca sebagai pertanyaan pengiriman, bukan lokasi.
                'keywords' => ['kirim', 'kirim ke', 'antar', 'ongkir', 'ongkos', 'kurir', 'sampai', 'ekspedisi'],
                'sample_utterances' => ['Bisa kirim ke Rungkut?', 'Ongkir ke Wonokromo berapa?'],
                'answer_source' => AnswerSource::Templat->value,
                'response_template' => 'Kami melayani pengiriman seluruh Surabaya. Gratis ongkir untuk pesanan minimal Rp50.000, dan pengiriman hari yang sama untuk order sebelum pukul 15.00 WIB.',
            ],
            [
                'name' => 'pembayaran',
                'label' => 'Pembayaran',
                'description' => 'Metode pembayaran yang diterima dan info rekening/QRIS.',
                'keywords' => ['bayar', 'pembayaran', 'transfer', 'qris', 'cod', 'tunai', 'cash', 'rekening', 'bca', 'bri', 'mandiri', 'rek'],
                'sample_utterances' => ['Bisa bayar QRIS?', 'Boleh COD?', 'Nomor rekening berapa?'],
                'answer_source' => AnswerSource::Templat->value,
                'response_template' => "Kami menerima metode pembayaran:\n"
                    ."1. Tunai di tempat / COD saat pengiriman.\n"
                    ."2. QRIS (Semua E-Wallet / Mobile Banking: GoPay, OVO, Dana, BCA, dll).\n"
                    ."3. Transfer Bank:\n"
                    ."   • BCA: 829-012-3456 a.n PT Kebun Sayur Surabaya\n"
                    ."   • Mandiri: 142-00-9876-5432 a.n PT Kebun Sayur Surabaya\n"
                    ."Konfirmasi bukti bayar bisa langsung kirim ke chat ini ya!",
            ],
            [
                'name' => 'sosial_media',
                'label' => 'Media Sosial',
                'description' => 'Akun resmi media sosial Kebun Sayur Surabaya (Instagram, TikTok, YouTube).',
                'keywords' => ['sosmed', 'sosial media', 'media sosial', 'instagram', 'ig', 'tiktok', 'tt', 'youtube', 'yt', 'channel'],
                'sample_utterances' => ['Ada Instagram?', 'Akun TikToknya apa?', 'Channel YouTube Kebun Sayur?'],
                'answer_source' => AnswerSource::Templat->value,
                'response_template' => "Yuk ikuti media sosial resmi Kebun Sayur Surabaya untuk info panen dan tips hidroponik:\n"
                    ."• Instagram: https://www.instagram.com/kebunsayursurabaya\n"
                    ."• TikTok: https://www.tiktok.com/@kebunsayursurabaya\n"
                    ."• YouTube: https://www.youtube.com/@Kebunsayursby",
            ],
            [
                'name' => 'terima_kasih',
                'label' => 'Terima Kasih',
                'description' => 'Pelanggan mengucapkan terima kasih atau menutup percakapan.',
                'keywords' => ['terima kasih', 'makasih', 'makasi', 'thanks', 'thank you', 'tengkyu', 'suwun', 'maturnuwun', 'oke makasih', 'sip makasih'],
                'sample_utterances' => ['Terima kasih infonya', 'Oke makasih ya', 'Makasih banyak'],
                'answer_source' => AnswerSource::Templat->value,
                'response_template' => 'Sama-sama! Senang bisa membantu Anda. Jika butuh sayur segar lagi, silakan hubungi kami kapan saja.',
            ],
            [
                'name' => 'keluhan',
                'label' => 'Keluhan',
                'description' => 'Keluhan pelanggan — sengaja diarahkan ke admin manusia.',
                'keywords' => ['komplain', 'keluhan', 'lambat', 'salah', 'kecewa', 'rusak', 'tidak sesuai', 'basi'],
                'sample_utterances' => ['Pesanan saya salah', 'Sayurnya tidak segar'],
                'answer_source' => AnswerSource::Admin->value,
                'response_template' => null, // selalu dieskalasi, AI tidak menebak
            ],
        ];

        foreach ($intents as $data) {
            Intent::updateOrCreate(['name' => $data['name']], $data + ['is_active' => true]);
        }
    }
}
