# Kebun Sayur — Sistem Customer Service AI, POS Kasir & Manajemen Arus Kas (Laravel 12)

Implementasi sistem web terintegrasi untuk proyek:  
**"Implementasi Customer Service Berbasis AI pada Sistem Keuangan dan POS Kasir — PT. Kebun Sayur Surabaya"**  
(Mata Kuliah Manajemen Proyek — Semester 7).

Aplikasi ini bukan sekadar prototipe tampilan, melainkan platform operasional menyeluruh:
1. **Asisten CS AI**: Percakapan tersimpan di basis data, didukung model LLM berkecepatan tinggi via **Groq Cloud API** (`qwen/qwen3.8-27b`) dengan sistem cadangan offline (*Rule-Based*), dilengkapi kebijakan anti-halusinasi data katalog, deteksi intent, dan alur eskalasi real-time ke staf admin.
2. **Pemesanan via Chatbot**: Pelanggan dapat memesan sayur langsung lewat form interaktif di dalam obrolan, memilih opsi pengiriman/ambil di tempat, mengunggah bukti transfer/QRIS, serta meminta petunjuk arah Google Maps kebun.
3. **Layar Kasir & POS Terpadu**: Kasir dapat mencatat penjualan langsung di toko fisik, menyesuaikan timbangan gram/kg riil sayur hasil panen, memverifikasi bukti bayar pesanan dari chat, dan mencatat arus kas pengeluaran harian.
4. **Laporan & Ekspor Dokumen Resmi**: Laporan kasir & analitik percakapan AI dengan filter rentang tanggal fleksibel serta opsi ekspor dokumen cetak PDF format A4 resmi (bersih tanpa URL browser) dan spreadsheet CSV UTF-8 siap olah.
5. **Keamanan & Peran**: Dilindungi otentikasi sesi, CSRF token, middleware hak akses bertingkat (*Kasir*, *Admin CS*, *Pemilik*), enkripsi sandi, dan fitur pembersihan data riwayat (*Soft Deletes*).

---

## 1. Panduan Menjalankan Aplikasi

### Prasyarat Sistem
- PHP 8.2 atau lebih tinggi (ekstensi: `pdo_mysql`, `curl`, `mbstring`, `fileinfo`)
- Composer 2+
- Node.js 20+ & NPM
- Database **MySQL / MariaDB** (misal via XAMPP)

### Langkah Instalasi
```bash
# 1) Nyalakan service MySQL (via XAMPP Control Panel)

# 2) Masuk ke folder web & pasang dependensi
cd web
composer install
npm install

# 3) Konfigurasi Environment
cp .env.example .env
php artisan key:generate

# 4) Migrasi & Data Awal (Katalog Sayur, Akun Staf, FAQ)
php artisan migrate --seed

# 5) Kompilasi Aset Frontend
npm run build          # untuk produksi
# atau: npm run dev    # untuk pengembangan dengan hot-reload

# 6) Jalankan Server Lokal
php artisan serve
```

Akses aplikasi di browser: **`http://127.0.0.1:8000`**

---

## 2. Akun Pengujian & Matriks Hak Akses

Semua akun pengujian memakai kata sandi default: **`password`**

| Email | Peran (Role) | Hak Akses & Tugas Operasional |
|---|---|---|
| `kasir@kebunsayur.test` | **Kasir** | Layar POS Kasir, kelola daftar pesanan masuk dari chat, verifikasi pembayaran QRIS/Transfer, input timbangan riil sayur, catat pengeluaran kas toko, laporan kasir & arus kas (PDF/CSV), kelola rekening & QRIS toko. |
| `budi@kebunsayur.test` | **Admin CS** | Dashboard kotak masuk CS (ambil alih percakapan bot secara real-time), manajemen FAQ & Intent, kelola stok sayur & ambang batas panen, publikasi artikel edukasi hidroponik, kelola galeri foto & reels kebun. |
| `dimas@kebunsayur.test` | **Admin CS** | Sama seperti Admin CS di atas. |
| `pemilik@kebunsayur.test` | **Pemilik** | Akses menyeluruh ke seluruh sistem: Kotak masuk CS, Layar Kasir, Dashboard Analitik CS AI, Kelola Akun Pengguna (staf kasir & admin), serta Otoritas Pembersihan Log Transaksi (*Soft Deletes*). |

> **Catatan Pengguna**: Setiap staf dapat mengelola profil pribadi dan memperbarui kata sandi secara mandiri melalui menu **`/profil`**.

---

## 3. Peta Halaman & Rute Sistem

### A. Halaman Publik (Pelanggan)
| URL | Deskripsi |
|---|---|
| `/` | Halaman landing interaktif (hero kebun nyata, profil usaha, kartu 10+ varietas sayur, embed Google Maps, galeri panen, dan floating widget Chatbot AI). |
| `/katalog` | Katalog sayur hidroponik lengkap dengan filter kategori, stok aktual, dan status ketersediaan. |
| `/artikel` & `/artikel/{slug}` | Pusat edukasi & tips seputar sayur hidroponik dan gaya hidup sehat. |
| `/galeri` | Dokumentasi visual kebun, instalasi pipa hidroponik, dan reels media sosial. |
| `/masuk` | Halaman login staf dengan latar belakang visual kebun hidroponik asli. |

### B. Modul Kasir & Keuangan (`role:kasir,pemilik`)
| URL | Deskripsi |
|---|---|
| `/kasir` | Layar POS modern untuk transaksi langsung kasir toko (pencarian produk, keranjang cepat, kalkulator kembalian). |
| `/kasir/pesanan` | Manajemen pesanan masuk dari chat AI/pelanggan (konfirmasi bayar, input timbangan aktual, penyelesaian pesanan). |
| `/kasir/pengeluaran` | Pencatatan pengeluaran kas toko harian (kategori: bibit/benih, pupuk/nutrisi, packing, operasional, dll). |
| `/kasir/laporan` | Dashboard Laporan Keuangan & Arus Kas dengan filter rentang tanggal fleksibel (harian, 7 hari, bulanan, custom). |
| `/kasir/laporan/cetak-pdf` | Dokumen cetak A4 resmi laporan kasir & arus kas (bersih tanpa URL/header browser). |
| `/kasir/laporan/export-csv` | Ekspor spreadsheet CSV laporan keuangan kasir format UTF-8 BOM untuk Excel. |
| `/kasir/metode-bayar` | Pengaturan rekening bank, upload barcode QRIS dinamis, dan URL embed / petunjuk arah Google Maps. |

### C. Modul Admin Customer Service (`role:admin_cs,pemilik`)
| URL | Deskripsi |
|---|---|
| `/dashboard` | Kotak masuk percakapan pelanggan, antrean eskalasi bot, live chatting manusia, dan tombol selesai sesi. |
| `/faq-intent` | CRUD basis pengetahuan FAQ dan pemetaan Intent AI beserta pemilihan kebijakan sumber jawaban (*Answer Source*). |
| `/kelola-stok` | Monitoring stok sayur riil-time, penyesuaian kuantitas panen, dan pengaturan ambang batas minimum stok. |
| `/artikel` | CRUD artikel publikasi blog kebun. |
| `/galeri` | Manajemen foto panen dan embed video reels Instagram. |

### D. Modul Khusus Pemilik Kebun (`role:pemilik`)
| URL | Deskripsi |
|---|---|
| `/analitik` | Dashboard performa asisten AI (Total percakapan, tingkat penyelesaian bot, rata-rata skor confidence, latency respon ms, topik intent teratas, kanal masuk, dan tren harian). Dilengkapi filter tanggal interaktif. |
| `/analitik/cetak-pdf` | Dokumen cetak A4 resmi laporan kinerja asisten CS AI. |
| `/api/analytics/export` | Ekspor spreadsheet CSV ringkasan analitik KPI & tren. |
| `/pengguna` | Manajemen data staf internal (tambah kasir/admin, reset sandi, status aktif). |
| Pembersihan Log | Fitur aman soft delete data log transaksi pesanan, riwayat mutasi stok, dan pengeluaran kas toko. |

---

## 4. Arsitektur AI & Alur Pencegahan Halusinasi

```
Pelanggan (Widget Chat / Web)
      │
      ▼ POST /api/chat
ChatController ──► ChatService ──► AiManager ──► LlmProvider (Groq Cloud API / OpenAI-compatible)
      │                 │                              │
      │                 │                              └─ Gagal/Timeout ──► RuleBasedProvider
      │                 │
      │                 ├─► ProductFulfillment ──► Query Database `products`
      │                 │      (Harga & kuantitas SELALU diambil dari DB, AI dilarang menebak angka)
      │                 │
      │                 ├─► Simpan Riwayat Percakapan (`conversations` & `messages`)
      │                 │
      │                 └─► Confidence < Threshold (0.7) ──► Eskalasi ke Antrean Admin CS
      │                                                            │
      ▼                                                            ▼
Pemberian Form Pesan / Lokasi Maps                       Admin CS Ambil Alih Live Chat
```

### Empat Kebijakan Sumber Jawaban (`AnswerSource`):
1. **`produk`**: Kalimat dan informasi stok/harga wajib diambil dari database katalog melalui `ProductFulfillment`. Model bahasa tidak diizinkan mengarang harga.
2. **`templat`**: Balasan memakai teks resmi yang tersimpan di kolom `response_template` (alamat kebun, jam operasional, petunjuk arah).
3. **`ai`**: Model bahasa diperbolehkan menyusun variasi kalimat percakapan santun secara luwes (sapaan, ucapan terima kasih).
4. **`admin`**: Bot secara otomatis mengeskalasikan sesi ke antrean Admin CS manusia (keluhan pelanggan, kendala transaksi).

### Konfigurasi Provider AI (`.env`)
Sistem menggunakan **Groq Cloud API** dengan mesin inferensi LPU (Language Processing Unit) berlatensi ultra-rendah (~1 detik), dipadukan dengan model open-weight mutakhir `qwen/qwen3.8-27b`:
```env
AI_DRIVER=llm
AI_BASE_URL=https://api.groq.com/openai/v1
AI_API_KEY=gsk_...
AI_MODEL=qwen/qwen3.8-27b
AI_TIMEOUT=30
AI_FALLBACK_DRIVER=rule_based
AI_CONFIDENCE_THRESHOLD=0.7
```

---

## 5. Skema Basis Data Utama

Aplikasi dibangun di atas 12 tabel MySQL dengan keterhubungan relasional yang kuat:

1. **`users`**: Akun staf, peran (`pemilik`, `admin_cs`, `kasir`), dan status aktif.
2. **`customers`**: Data identitas pengunjung/pembeli berbasis `session_token`.
3. **`conversations`**: Sesi percakapan chat, status eskalasi (`bot`, `menunggu_admin`, `ditangani`, `selesai`), kanal, dan operator penanggung jawab.
4. **`messages`**: Balon pesan terperinci, pengirim (`customer`, `bot`, `user`), intent terdeteksi, skor confidence, latency respons milidetik.
5. **`products`**: Data komoditas sayur hidroponik, harga, satuan, stok aktual, ambang batas minimum, dan foto.
6. **`stock_movements`**: Log riwayat masuk/keluar stok produk (panen, penyesuaian, penjualan kasir).
7. **`orders`**: Transaksi penjualan, total nominal, metode bayar (`tunai`, `qris`, `transfer`), status pembayaran, alamat pengantaran, bukti bayar, dan penanda soft-delete.
8. **`order_items`**: Rincian item produk dalam pesanan, harga beli, kuantitas gram/pack, subtotal.
9. **`expenses`**: Catatan pengeluaran kas toko, kategori biaya, nominal, nota fisik, pencatat, dan penanda soft-delete.
10. **`payment_settings`**: Konfigurasi nama bank, nomor rekening, QRIS dinamis, profil kebun, serta embed URL Google Maps.
11. **`intents`**: Katalog pemahaman intent AI, kata kunci aturan offline, kalimat contoh (*utterances*), dan aturan sumber jawaban.
12. **`articles` & `galleries`**: Konten edukasi dan visual panen kebun.

---

## 6. Pengujian Mutu Sistem (Automated Testing)

Sistem telah dilengkapi rangkaian pengujian otomatis end-to-end berbasis **PHPUnit**:
```bash
php artisan test
```

### Hasil Pengujian (Status: Lulus 100%):
- **31 Test Suites & 149 Assertions** berjalan sukses:
  - `ChatOrderFlowTest`: Pengujian aliran obrolan, form pesanan multi-item, respons ketersediaan stok, kartu lokasi Google Maps, unggah bukti transfer, verifikasi kasir, dan penyesuaian timbangan riil sayur.
  - `ExpenseReportTest`: Pencatatan pengeluaran kas toko, kalkulasi arus kas bersih (net cashflow), rendering pratinjau cetak PDF A4, dan streaming ekspor CSV.
  - `StockThresholdTest`: Deteksi dinamis status stok menipis dan kustomisasi batas panen.
  - `ArticleManagementTest` & `GalleryManagementTest`: Hak akses CRUD konten edukasi dan pembatasan peran kasir.
  - `PaymentSettingTest`: Pengaturan rekening dan pengunggahan berkas bukti QRIS.
