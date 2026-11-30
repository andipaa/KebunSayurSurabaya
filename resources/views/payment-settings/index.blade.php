@extends('layouts.admin')

@section('title', 'Pengaturan QRIS & Rekening Toko')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Metode Bayar Toko</h1>
            <p class="text-sm text-brand-900/70">
                Kelola gambar QRIS dan nomor rekening toko. Info ini langsung tampil di POS kasir dan kartu pesanan kurir saat COD.
            </p>
        </div>
        <a href="{{ route('pos.index') }}" class="btn-ghost !text-xs self-start sm:self-auto">
            ← Kembali ke Kasir
        </a>
    </div>

    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 shadow-2xs">
            ✓ {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs font-semibold text-rose-800 space-y-1">
            <p class="font-bold">Terjadi kesalahan validasi:</p>
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('payment-settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Section 0: Logo Toko / Brand --}}
        <div class="card p-6 space-y-5" x-data="{
            logoPreview: '{{ $setting->logoUrl() ?? '' }}',
            onLogoChange(e) {
                const file = e.target.files?.[0];
                if (file) {
                    this.logoPreview = URL.createObjectURL(file);
                }
            }
        }">
            <div class="flex items-center gap-2.5 border-b border-brand-100 pb-3">
                <span class="grid size-9 place-items-center rounded-xl bg-[#00652C] text-white text-base font-bold shadow-xs">
                    🌱
                </span>
                <div>
                    <h2 class="text-sm font-extrabold text-brand-950">Logo Toko &amp; Brand Usaha</h2>
                    <p class="text-xs text-brand-900/60">Logo ini otomatis tampil di navigasi web publik, sidebar panel kasir/admin, halaman login, dan kop cetak laporan resmi.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
                {{-- Preview Logo Saat Ini --}}
                <div class="flex flex-col items-center justify-center rounded-2xl border border-brand-200 bg-brand-50/40 p-4 text-center space-y-2">
                    <span class="text-xs font-bold text-brand-900">Pratinjau Logo:</span>
                    <div class="size-28 rounded-2xl border border-brand-200 bg-white p-2 shadow-xs grid place-items-center overflow-hidden">
                        <template x-if="logoPreview">
                            <img :src="logoPreview" alt="Logo Kebun" class="h-full w-full object-contain">
                        </template>
                        <template x-if="!logoPreview">
                            <div class="text-center">
                                <span class="grid size-12 place-items-center rounded-xl bg-[#00652C] text-white mx-auto shadow-xs">
                                    <svg viewBox="0 0 24 24" class="size-7" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z" /><path d="M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z" />
                                    </svg>
                                </span>
                                <span class="text-[10px] text-brand-900/50 mt-1 block font-medium">(Ikon Default)</span>
                            </div>
                        </template>
                    </div>
                    <p class="text-[10px] text-brand-900/60 leading-tight">PNG, JPG, SVG, atau WEBP (Maks 3MB).</p>
                </div>

                {{-- Form Upload Logo --}}
                <div class="md:col-span-2 space-y-3">
                    <label for="logo_path" class="block text-xs font-bold text-brand-900">
                        Unggah / Ganti Berkas Logo:
                    </label>
                    <input type="file" id="logo_path" name="logo_path" @change="onLogoChange($event)"
                           accept="image/jpeg,image/png,image/webp,image/svg+xml"
                           class="block w-full text-xs text-brand-900 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-100 file:text-brand-800 hover:file:bg-brand-200">
                    <p class="text-[11px] text-brand-900/70">
                        Rekomendasi rasio persegi atau horizontal transparan (contoh: 512x512 px) agar pas di navbar maupun kop dokumen laporan.
                    </p>
                </div>
            </div>
        </div>

        {{-- Section 1: QRIS Toko --}}
        <div class="card p-6 space-y-5">
            <div class="flex items-center gap-2.5 border-b border-brand-100 pb-3">
                <span class="grid size-9 place-items-center rounded-xl bg-brand-700 text-white text-base font-bold shadow-xs">
                    📱
                </span>
                <div>
                    <h2 class="text-sm font-extrabold text-brand-950">QRIS Toko (Scan Pembayaran)</h2>
                    <p class="text-xs text-brand-900/60">Upload QRIS resmi toko agar kurir/kasir dapat langsung menyodorkan kode QR ke HP pembeli.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
                {{-- Preview Gambar QRIS --}}
                <div class="flex flex-col items-center justify-center rounded-2xl border border-brand-200 bg-brand-50/40 p-4 text-center space-y-2">
                    <span class="text-xs font-bold text-brand-900">Preview QRIS Saat Ini:</span>
                    <img src="{{ $setting->qrisImageUrl() }}" alt="QRIS Toko"
                         class="size-48 object-contain rounded-xl border border-brand-200 bg-white p-2 shadow-sm">
                    <p class="text-[10px] text-brand-900/60 leading-tight">Format: JPG, PNG, WEBP, atau SVG (Maks 5MB).</p>
                </div>

                {{-- Form QRIS --}}
                <div class="md:col-span-2 space-y-4">
                    <div>
                        <label for="qris_image" class="block text-xs font-bold text-brand-900 mb-1">
                            Unggah Gambar QRIS Baru:
                        </label>
                        <input type="file" id="qris_image" name="qris_image" accept="image/jpeg,image/png,image/webp,image/svg+xml"
                               class="block w-full text-xs text-brand-900 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-100 file:text-brand-800 hover:file:bg-brand-200">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="qris_merchant_name" class="block text-xs font-semibold text-brand-900 mb-1">
                                Nama Merchant QRIS:
                            </label>
                            <input type="text" id="qris_merchant_name" name="qris_merchant_name"
                                   value="{{ old('qris_merchant_name', $setting->qris_merchant_name) }}" required
                                   class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                        </div>
                        <div>
                            <label for="qris_nmid" class="block text-xs font-semibold text-brand-900 mb-1">
                                NMID QRIS (Opsional):
                            </label>
                            <input type="text" id="qris_nmid" name="qris_nmid"
                                   value="{{ old('qris_nmid', $setting->qris_nmid) }}" placeholder="mis. ID1020261110001"
                                   class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-mono font-medium focus:border-brand-500 focus:outline-none">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 2: Rekening Bank Toko --}}
        <div class="card p-6 space-y-5">
            <div class="flex items-center gap-2.5 border-b border-brand-100 pb-3">
                <span class="grid size-9 place-items-center rounded-xl bg-emerald-600 text-white text-base font-bold shadow-xs">
                    🏦
                </span>
                <div>
                    <h2 class="text-sm font-extrabold text-brand-950">Rekening Transfer Bank</h2>
                    <p class="text-xs text-brand-900/60">Nomor rekening tujuan untuk transfer bank pelanggan saat pembayaran di tempat atau di kasir.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                {{-- Bank BCA --}}
                <div class="rounded-2xl border border-brand-200/90 bg-brand-50/30 p-4 space-y-3">
                    <div class="flex items-center justify-between border-b border-brand-200/60 pb-2">
                        <span class="font-extrabold text-xs text-brand-950">Bank BCA</span>
                        <span class="rounded-full bg-blue-100 text-blue-800 text-[10px] font-bold px-2 py-0.5">Utama</span>
                    </div>
                    <div>
                        <label for="bca_account_no" class="block text-[11px] font-semibold text-brand-900 mb-1">Nomor Rekening BCA:</label>
                        <input type="text" id="bca_account_no" name="bca_account_no"
                               value="{{ old('bca_account_no', $setting->bca_account_no) }}"
                               class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-mono font-bold text-brand-950 focus:border-brand-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="bca_account_name" class="block text-[11px] font-semibold text-brand-900 mb-1">Atas Nama (A.N):</label>
                        <input type="text" id="bca_account_name" name="bca_account_name"
                               value="{{ old('bca_account_name', $setting->bca_account_name) }}"
                               class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                    </div>
                </div>

                {{-- Bank Mandiri --}}
                <div class="rounded-2xl border border-brand-200/90 bg-brand-50/30 p-4 space-y-3">
                    <div class="flex items-center justify-between border-b border-brand-200/60 pb-2">
                        <span class="font-extrabold text-xs text-brand-950">Bank Mandiri</span>
                        <span class="rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold px-2 py-0.5">Alternatif</span>
                    </div>
                    <div>
                        <label for="mandiri_account_no" class="block text-[11px] font-semibold text-brand-900 mb-1">Nomor Rekening Mandiri:</label>
                        <input type="text" id="mandiri_account_no" name="mandiri_account_no"
                               value="{{ old('mandiri_account_no', $setting->mandiri_account_no) }}"
                               class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-mono font-bold text-brand-950 focus:border-brand-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="mandiri_account_name" class="block text-[11px] font-semibold text-brand-900 mb-1">Atas Nama (A.N):</label>
                        <input type="text" id="mandiri_account_name" name="mandiri_account_name"
                               value="{{ old('mandiri_account_name', $setting->mandiri_account_name) }}"
                               class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none">
                    </div>
                </div>
            </div>

            {{-- Info Tambahan (E-Wallet / Bank Lain) --}}
            <div>
                <label for="other_bank_info" class="block text-xs font-semibold text-brand-900 mb-1">
                    Catatan Bank Lain / E-Wallet (Opsional):
                </label>
                <textarea id="other_bank_info" name="other_bank_info" rows="2"
                          class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium focus:border-brand-500 focus:outline-none"
                          placeholder="mis. Menerima transfer via GoPay / OVO / ShopeePay">{{ old('other_bank_info', $setting->other_bank_info) }}</textarea>
            </div>
        </div>

        {{-- Section 3: Pengaturan Pengiriman & Operasional Toko --}}
        <div class="card p-6 space-y-5">
            <div class="flex items-center gap-2.5 border-b border-brand-100 pb-3">
                <span class="grid size-9 place-items-center rounded-xl bg-sky-600 text-white text-base font-bold shadow-xs">
                    🛵
                </span>
                <div>
                    <h2 class="text-sm font-extrabold text-brand-950">Pengiriman &amp; Operasional Kebun</h2>
                    <p class="text-xs text-brand-900/60">Atur ongkir kurir, jam pengiriman sayur, dan jam buka operasional toko kebun.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="courier_cost" class="block text-xs font-semibold text-brand-900 mb-1">
                        Biaya Ongkir Kurir (Rp):
                    </label>
                    <input type="number" id="courier_cost" name="courier_cost" min="0" step="500"
                           value="{{ old('courier_cost', (int) $setting->courier_cost) }}" required
                           class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-mono font-bold text-brand-950 focus:border-brand-500 focus:outline-none">
                    <p class="text-[10px] text-brand-900/60 mt-1">Set 0 untuk Gratis Ongkir. Bila diisi 10000, otomatis ditambahkan saat opsi Diantar Kurir dipilih.</p>
                </div>

                <div>
                    <label for="delivery_hours" class="block text-xs font-semibold text-brand-900 mb-1">
                        Jam Pengiriman Kurir:
                    </label>
                    <input type="text" id="delivery_hours" name="delivery_hours"
                           value="{{ old('delivery_hours', $setting->delivery_hours ?? '05.00 – 10.00 WIB') }}" required
                           placeholder="mis. 05.00 – 10.00 WIB"
                           class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium text-brand-950 focus:border-brand-500 focus:outline-none">
                    <p class="text-[10px] text-brand-900/60 mt-1">Tampil di form checkout &amp; chatbot (order di luar jam ini dikirim besok pagi).</p>
                </div>

                <div>
                    <label for="operational_hours" class="block text-xs font-semibold text-brand-900 mb-1">
                        Jam Operasional Kebun:
                    </label>
                    <input type="text" id="operational_hours" name="operational_hours"
                           value="{{ old('operational_hours', $setting->operational_hours ?? 'Senin – Sabtu : 07.00 – 17.00 WIB') }}" required
                           placeholder="mis. Senin – Sabtu : 07.00 – 17.00 WIB"
                           class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs font-medium text-brand-950 focus:border-brand-500 focus:outline-none">
                    <p class="text-[10px] text-brand-900/60 mt-1">Tampil di landing page, footer, kontak kebun, dan info pickup.</p>
                </div>
            </div>
        </div>

        {{-- Section 4: Dokumen Profil Perusahaan (Company Profile PDF) --}}
        <div class="card p-6 space-y-5"
             x-data="{
                 pdfName: '',
                 onPdfChange(e) {
                     this.pdfName = e.target.files?.[0]?.name || '';
                 },
                 resetPdf() {
                     this.$refs.pdfInput.value = '';
                     this.pdfName = '';
                 }
             }">
            <div class="flex items-center gap-2.5 border-b border-brand-100 pb-3">
                <span class="grid size-9 place-items-center rounded-xl bg-purple-700 text-white text-base font-bold shadow-xs">
                    📄
                </span>
                <div>
                    <h2 class="text-sm font-extrabold text-brand-950">Dokumen Company Profile (PDF)</h2>
                    <p class="text-xs text-brand-900/60">File PDF ini yang otomatis diunduh oleh mitra/calon pembeli B2B saat klik tombol di landing page.</p>
                </div>
            </div>

            <div class="rounded-2xl border border-brand-200 bg-brand-50/40 p-4 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-xl bg-purple-100 text-purple-800 text-lg">
                            📑
                        </span>
                        <div>
                            <p class="text-xs font-bold text-brand-950">File Company Profile Aktif:</p>
                            <p class="text-[11px] text-brand-700 font-mono truncate max-w-xs sm:max-w-md">
                                {{ $setting->company_profile_pdf ? basename($setting->company_profile_pdf) : 'Company-Profile-Kebun-Sayur-Surabaya.pdf (Bawaan)' }}
                            </p>
                        </div>
                    </div>
                    <a href="{{ $setting->companyProfileUrl() }}" target="_blank"
                       class="btn-ghost !text-xs !py-2 !px-3 self-start sm:self-auto border border-brand-300 hover:border-brand-600 inline-flex items-center gap-1.5 bg-white shadow-2xs">
                        <span>Lihat / Unduh Dokumen</span>
                        <span>↗</span>
                    </a>
                </div>

                <div class="border-t border-brand-200/70 pt-3 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="company_profile_pdf" class="block text-xs font-bold text-brand-900">
                            Unggah Dokumen PDF Baru (Ganti File):
                        </label>
                        <button type="button" x-show="pdfName" @click="resetPdf()"
                                class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 hover:text-rose-800 transition-colors">
                            <span>✕ Batalkan file terpilih</span>
                        </button>
                    </div>
                    <input type="file" id="company_profile_pdf" name="company_profile_pdf" x-ref="pdfInput"
                           @change="onPdfChange($event)"
                           accept="application/pdf"
                           class="block w-full text-xs text-brand-900 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-100 file:text-brand-800 hover:file:bg-brand-200">
                    <template x-if="pdfName">
                        <p class="text-[11px] text-brand-700 font-medium flex items-center gap-1.5">
                            <span>📎 File baru terpilih:</span>
                            <span class="font-bold underline truncate max-w-sm" x-text="pdfName"></span>
                        </p>
                    </template>
                    <p class="text-[10px] text-brand-900/60">Format wajib PDF, ukuran maksimal 10MB.</p>
                </div>
            </div>
        </div>

        {{-- Section 5: Pengaturan Lokasi & Google Maps --}}
        <div class="card p-6 space-y-5">
            <div>
                <h2 class="text-sm font-extrabold text-brand-950">Lokasi & Google Maps</h2>
                <p class="text-xs text-brand-900/60">URL embed tampil sebagai peta di landing page. URL arah tampil di tombol "Petunjuk Arah".</p>
            </div>

            <div class="space-y-4">
                {{-- Maps Embed URL --}}
                <div>
                    <label for="maps_embed_url" class="block text-xs font-bold text-brand-900 mb-1.5">
                        URL Embed Google Maps
                        <span class="font-normal text-brand-900/60 ml-1">(dari Google Maps → Bagikan → Sematkan peta → salin src="...")</span>
                    </label>
                    <textarea id="maps_embed_url" name="maps_embed_url" rows="3"
                              placeholder="https://www.google.com/maps/embed?pb=..."
                              class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-xs text-brand-950 placeholder:text-brand-900/40 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all font-mono">{{ old('maps_embed_url', $setting->maps_embed_url) }}</textarea>
                    @error('maps_embed_url')
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Maps Directions URL --}}
                <div>
                    <label for="maps_directions_url" class="block text-xs font-bold text-brand-900 mb-1.5">
                        URL Petunjuk Arah Google Maps
                        <span class="font-normal text-brand-900/60 ml-1">(link pendek maps.app.goo.gl atau maps.google.com)</span>
                    </label>
                    <input type="url" id="maps_directions_url" name="maps_directions_url"
                           value="{{ old('maps_directions_url', $setting->maps_directions_url) }}"
                           placeholder="https://maps.app.goo.gl/..."
                           class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-xs text-brand-950 placeholder:text-brand-900/40 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all">
                    @error('maps_directions_url')
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <button type="submit" class="btn-primary !text-xs !py-3 !px-6 shadow-md flex items-center gap-2">
                <span>Simpan Perubahan Pengaturan</span>
                <span>→</span>
            </button>
        </div>
    </form>
</div>
@endsection
