@extends('layouts.admin')

@section('title', 'Pengaturan Toko')

@section('content')
<div class="mx-auto max-w-4xl space-y-6"
     x-data="{
        q: '',
        kartu: {
            logo: 'logo brand usaha gambar identitas',
            wa: 'nomor whatsapp wa kontak konfirmasi pesanan chat',
            suara: 'suara notifikasi nada audio bunyi alarm mp3 wav bell notif',
            font: 'font tipografi huruf tulisan heading judul teks web',
            qris: 'qris merchant nmid scan pembayaran kode',
            rekening: 'rekening bank bca mandiri transfer ewallet gopay ovo shopeepay dana',
            kirim: 'ongkir kurir pengiriman jam operasional delivery pickup',
            pdf: 'pdf company profile dokumen perusahaan unduh',
            maps: 'maps lokasi alamat google peta arah kunjungan'
        },
        cocok(kunci) {
            const kata = (this.kartu[kunci] || '').toLowerCase();
            const cari = this.q.trim().toLowerCase();
            if (cari === '') return true;
            return cari.split(/\s+/).every((potongan) => kata.includes(potongan));
        },
        get adaHasil() {
            return Object.keys(this.kartu).some((kunci) => this.cocok(kunci));
        },
        pilih(kunci) {
            this.q = this.kartu[kunci] || '';
        }
     }">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Pengaturan Toko</h1>
            <p class="text-sm text-brand-900/70">
                Kelola identitas toko: logo, nomor WhatsApp, nada notifikasi, QRIS, rekening bank, ongkir, dokumen profil, dan lokasi. Gunakan kolom pencarian untuk menemukan pengaturan dengan cepat.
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

    {{-- Pencarian pengaturan: filter kartu secara instan tanpa reload. --}}
    <div class="card p-4 space-y-3" x-cloak>
        <div class="relative">
            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-brand-900/40">
                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" /><path d="m20 20-3.2-3.2" />
                </svg>
            </span>
            <input type="search" x-model="q" placeholder="Cari pengaturan… (mis. logo, whatsapp, qris, rekening, ongkir, suara notif)"
                   class="w-full rounded-xl border border-brand-200 bg-white py-2.5 pl-10 pr-10 text-sm font-medium text-brand-950 placeholder:text-brand-900/40 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all"
                   aria-label="Cari pengaturan toko">
            <button type="button" x-show="q.trim() !== ''" @click="q = ''"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 grid size-6 place-items-center rounded-lg text-brand-900/50 hover:bg-brand-50 hover:text-brand-900"
                    aria-label="Hapus pencarian">✕</button>
        </div>

        <div class="flex flex-wrap gap-1.5">
            <template x-for="(kata, kunci) in kartu" :key="kunci">
                <button type="button" @click="pilih(kunci)"
                        :class="q === kata ? 'bg-brand-700 text-white border-brand-700' : 'bg-brand-50 text-brand-800 border-brand-200 hover:bg-brand-100'"
                        class="rounded-full border px-2.5 py-1 text-[11px] font-semibold capitalize transition-colors"
                        x-text="kunci === 'wa' ? 'WhatsApp' : (kunci === 'kirim' ? 'Pengiriman' : kunci)"></button>
            </template>
        </div>

        <p x-show="!adaHasil" class="rounded-xl bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800">
            Tidak ada pengaturan yang cocok dengan "<span x-text="q"></span>". Coba kata kunci lain.
        </p>
    </div>

    <form method="POST" action="{{ route('payment-settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Section 0: Logo Toko / Brand --}}
        <div class="card p-6 space-y-5" x-show="cocok('logo')" x-data="{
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

        {{-- Section 0d: Font & Tipografi Web --}}
        <div class="card p-6 space-y-5" x-show="cocok('font')"
             x-data="{
                sansPresets: @js($fontSansPresets),
                displayPresets: @js($fontDisplayPresets),
                fontSans: @js(old('font_sans', $setting->font_sans ?: \App\Models\PaymentSetting::DEFAULT_FONT_SANS)),
                fontDisplay: @js(old('font_display', $setting->font_display ?: \App\Models\PaymentSetting::DEFAULT_FONT_DISPLAY)),
                sansChoice: '',
                displayChoice: '',
                followSans: @js((bool) $setting->font_display_follow_sans),
                scopePublic: @js((bool) $setting->font_scope_public),
                scopeAdmin: @js((bool) $setting->font_scope_admin),
                scopePrint: @js((bool) $setting->font_scope_print),
                initFonts() {
                    this.sansChoice = this.sansPresets.includes(this.fontSans) ? this.fontSans : '__custom__';
                    this.displayChoice = this.displayPresets.includes(this.fontDisplay) ? this.fontDisplay : '__custom__';
                },
                pickSans(pilihan) {
                    this.fontSans = pilihan === '__custom__' ? '' : pilihan;
                },
                pickDisplay(pilihan) {
                    this.fontDisplay = pilihan === '__custom__' ? '' : pilihan;
                },
                slug(nama) {
                    return (nama || '').trim().toLowerCase()
                        .replace(/[^a-z0-9 -]/g, '')
                        .replace(/\s+/g, '-');
                },
                preview() {
                    const sans = this.slug(this.fontSans);
                    const display = this.followSans ? '' : this.slug(this.fontDisplay);
                    const families = [];

                    if (sans) families.push(sans + ':400,600,800');
                    if (display && display !== sans) families.push(display + ':600,700');

                    let link = document.getElementById('ks-font-preview');

                    if (families.length === 0) {
                        if (link) link.remove();
                        return;
                    }

                    if (!link) {
                        link = document.createElement('link');
                        link.id = 'ks-font-preview';
                        link.rel = 'stylesheet';
                        document.head.appendChild(link);
                    }

                    link.href = 'https://fonts.bunny.net/css?family=' + families.join('|') + '&display=swap';
                },
                resetFont() {
                    this.fontSans = @js(\App\Models\PaymentSetting::DEFAULT_FONT_SANS);
                    this.fontDisplay = @js(\App\Models\PaymentSetting::DEFAULT_FONT_DISPLAY);
                    this.sansChoice = this.fontSans;
                    this.displayChoice = this.fontDisplay;
                    this.followSans = false;
                    this.scopePublic = true;
                    this.scopeAdmin = false;
                    this.scopePrint = false;
                    this.preview();
                }
             }"
             x-init="initFonts(); $watch('sansChoice', (v) => pickSans(v)); $watch('displayChoice', (v) => pickDisplay(v)); $watch('fontSans', () => preview()); $watch('fontDisplay', () => preview()); $watch('followSans', () => preview()); preview();">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-brand-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <span class="grid size-9 place-items-center rounded-xl bg-sky-600 text-white text-base font-bold shadow-xs">
                        Aa
                    </span>
                    <div>
                        <h2 class="text-sm font-extrabold text-brand-950">Font &amp; Tipografi Web</h2>
                        <p class="text-xs text-brand-900/60">
                            Pilih gaya huruf untuk web toko. Pratinjau di bawah langsung berubah saat dipilih.
                        </p>
                    </div>
                </div>
                <button type="button" @click="resetFont()"
                        class="rounded-lg border border-brand-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-brand-800 hover:bg-brand-50">
                    ↺ Reset ke Default
                </button>
            </div>

            <input type="hidden" name="font_form" value="1">

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="font_sans" class="block text-xs font-bold text-brand-900 mb-1.5">
                        Font Teks Utama:
                    </label>
                    <select id="font_sans" x-model="sansChoice"
                            class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm font-medium text-brand-950 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all">
                        @foreach ($fontSansPresets as $font)
                            <option value="{{ $font }}">{{ $font }}{{ $font === \App\Models\PaymentSetting::DEFAULT_FONT_SANS ? ' — Default' : '' }}</option>
                        @endforeach
                        <option value="__custom__">Lainnya — ketik nama font sendiri…</option>
                    </select>

                    <input type="text" x-show="sansChoice === '__custom__'" x-cloak
                           x-model="fontSans" maxlength="60"
                           placeholder="mis. Space Grotesk"
                           class="mt-2 w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm font-medium text-brand-950 placeholder:text-brand-900/40 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all">
                    <input type="hidden" name="font_sans" :value="fontSans">

                    <p class="mt-1.5 text-[11px] text-brand-900/60">
                        Pilih dari daftar. Belum ada font favorit? Pilih <strong>Lainnya</strong> lalu ketik namanya
                        (mis. <code class="font-mono">Space Grotesk</code>).
                    </p>
                    @error('font_sans')
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="font_display" class="block text-xs font-bold text-brand-900 mb-1.5">
                        Font Judul / Heading <span class="font-normal text-brand-900/50">(opsional)</span>:
                    </label>
                    <select id="font_display" x-model="displayChoice" :disabled="followSans"
                            class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm font-medium text-brand-950 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all disabled:cursor-not-allowed disabled:bg-brand-50 disabled:opacity-60">
                        @foreach ($fontDisplayPresets as $font)
                            <option value="{{ $font }}">{{ $font }}{{ $font === \App\Models\PaymentSetting::DEFAULT_FONT_DISPLAY ? ' — Default' : '' }}</option>
                        @endforeach
                        <option value="__custom__">Lainnya — ketik nama font sendiri…</option>
                    </select>

                    <input type="text" x-show="displayChoice === '__custom__' && !followSans" x-cloak
                           x-model="fontDisplay" maxlength="60"
                           placeholder="mis. Sora"
                           class="mt-2 w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm font-medium text-brand-950 placeholder:text-brand-900/40 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all">
                    <input type="hidden" name="font_display" :value="fontDisplay" :disabled="followSans">

                    <label class="mt-2 inline-flex items-center gap-2 text-[11px] font-semibold text-brand-900/70">
                        <input type="checkbox" name="font_display_follow_sans" value="1" x-model="followSans"
                               class="size-4 rounded border-brand-300 text-brand-700 focus:ring-brand-500">
                        Judul ikut font teks utama
                    </label>
                    <p class="mt-1.5 text-[11px] text-brand-900/60">
                        Dipakai untuk judul besar di halaman depan &amp; katalog.
                    </p>
                    @error('font_display')
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Pratinjau langsung --}}
            <div class="grid gap-3 md:grid-cols-2">
                <div class="rounded-2xl border border-brand-200 bg-white p-4 space-y-2"
                     :style="`font-family: '${fontSans || 'Plus Jakarta Sans'}', ui-sans-serif, system-ui, sans-serif`">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-brand-900/50">Pratinjau Teks Utama</p>
                    <p class="text-sm text-brand-900/80">Sayur segar dipanen setiap pagi dari kebun Wonocolo, Surabaya.</p>
                    <p class="text-lg font-extrabold text-brand-950">Bayam Segar · Rp5.000 / pack</p>
                </div>
                <div class="rounded-2xl border border-brand-200 bg-brand-50/50 p-4 space-y-2"
                     :style="`font-family: '${followSans ? (fontSans || 'Plus Jakarta Sans') : (fontDisplay || fontSans || 'Fraunces')}', Georgia, serif`">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-brand-900/50">Pratinjau Judul</p>
                    <p class="text-xl font-bold text-brand-950">Panen Segar Langsung dari Kebun</p>
                    <p class="text-xs text-brand-900/70">Judul dipakai di halaman depan &amp; katalog web publik.</p>
                </div>
            </div>

            {{-- Area penerapan --}}
            <div class="rounded-2xl border border-brand-200 bg-brand-50/40 p-4 space-y-2">
                <p class="text-xs font-bold text-brand-900">Terapkan font ke area:</p>
                <label class="flex items-start gap-2.5 text-xs text-brand-900/80">
                    <input type="checkbox" name="font_scope_public" value="1" x-model="scopePublic"
                           class="mt-0.5 size-4 rounded border-brand-300 text-brand-700 focus:ring-brand-500">
                    <span>
                        <strong class="text-brand-950">Web Publik</strong> — Landing, Katalog, dan halaman Login.
                    </span>
                </label>
                <label class="flex items-start gap-2.5 text-xs text-brand-900/80">
                    <input type="checkbox" name="font_scope_admin" value="1" x-model="scopeAdmin"
                           class="mt-0.5 size-4 rounded border-brand-300 text-brand-700 focus:ring-brand-500">
                    <span>
                        <strong class="text-brand-950">Panel Kasir &amp; Admin</strong> — Kotak Masuk, POS, Kelola Pesanan, Stok, dll.
                    </span>
                </label>
                <label class="flex items-start gap-2.5 text-xs text-brand-900/80">
                    <input type="checkbox" name="font_scope_print" value="1" x-model="scopePrint"
                           class="mt-0.5 size-4 rounded border-brand-300 text-brand-700 focus:ring-brand-500">
                    <span>
                        <strong class="text-brand-950">Halaman Cetak</strong> — Laporan keuangan, analitik, dan struk.
                    </span>
                </label>
                <p class="pt-1 text-[11px] text-brand-900/60">
                    Disarankan hanya mencentang <strong>Web Publik</strong> agar tabel dan angka di panel kasir tetap rapi.
                </p>
            </div>
        </div>

        {{-- Section 0b: Nomor WhatsApp Toko --}}
        <div class="card p-6 space-y-4" x-show="cocok('wa')">
            <div class="flex items-center gap-2.5 border-b border-brand-100 pb-3">
                <span class="grid size-9 place-items-center rounded-xl bg-emerald-600 text-white text-base font-bold shadow-xs">
                    💬
                </span>
                <div>
                    <h2 class="text-sm font-extrabold text-brand-950">Nomor WhatsApp Toko</h2>
                    <p class="text-xs text-brand-900/60">Nomor ini menerima konfirmasi pesanan dari pelanggan melalui tombol WhatsApp di halaman checkout dan chatbot.</p>
                </div>
            </div>

            <div>
                <label for="wa_number" class="block text-xs font-bold text-brand-900 mb-1.5">
                    Nomor WhatsApp (format 08xx atau 628xx):
                </label>
                <input type="text" id="wa_number" name="wa_number"
                       value="{{ old('wa_number', $setting->wa_number) }}"
                       placeholder="08135795482"
                       inputmode="tel"
                       class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm font-medium text-brand-950 placeholder:text-brand-900/40 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all">
                @error('wa_number')
                    <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-[11px] text-brand-900/60">
                    Contoh: <code class="font-mono">08135795482</code> atau <code class="font-mono">628135795482</code>. Sistem otomatis menormalkan nomor ke format internasional.
                </p>
            </div>
        </div>

        {{-- Section 0c: Nada Notifikasi Panel --}}
        <div class="card p-6 space-y-4" x-show="cocok('suara')"
             x-data="{
                soundName: '',
                removeSound: false,
                defaultSoundName: @js($setting->notifSoundName() ?: 'Nada bawaan (ding)'),
                soundPreview: @js($setting->notifSoundUrl()),
                onSoundChange(e) {
                    const file = e.target.files?.[0];
                    if (!file) return;
                    this.soundName = file.name;
                    this.removeSound = false;
                    if (this.soundPreview && this.soundPreview.startsWith('blob:')) {
                        URL.revokeObjectURL(this.soundPreview);
                    }
                    this.soundPreview = URL.createObjectURL(file);
                },
                resetSound() {
                    this.soundName = '';
                    this.removeSound = true;
                    this.soundPreview = '';
                    if (this.$refs.soundInput) this.$refs.soundInput.value = '';
                },
                testSound() {
                    if (!this.soundPreview) return;

                    // Putar ulang elemen <audio> yang sudah ada di halaman
                    // (sudah di-preload) supaya tidak ada delay karena
                    // membuat Audio() baru + decode ulang tiap klik.
                    const audio = this.$refs.previewAudio || this.$el.querySelector('audio');

                    if (!audio) {
                        new Audio(this.soundPreview).play().catch(() => {});
                        return;
                    }

                    if (audio.getAttribute('src') !== this.soundPreview) {
                        audio.src = this.soundPreview;
                        audio.load();
                    }

                    try {
                        audio.pause();
                        audio.currentTime = 0;
                        audio.volume = 0.85;
                        const played = audio.play();
                        if (played && typeof played.catch === 'function') {
                            played.catch(() => {});
                        }
                    } catch (e) {
                        /* biarkan; pengguna bisa memakai kontrol audio */
                    }
                }
             }">
            <div class="flex items-center gap-2.5 border-b border-brand-100 pb-3">
                <span class="grid size-9 place-items-center rounded-xl bg-amber-500 text-white text-base font-bold shadow-xs">
                    🔔
                </span>
                <div>
                    <h2 class="text-sm font-extrabold text-brand-950">Nada Notifikasi Panel</h2>
                    <p class="text-xs text-brand-900/60">
                        Bunyi ini diputar di panel admin/kasir saat ada chat masuk ke antrean admin atau pesanan baru. Kosongkan untuk memakai nada bawaan.
                    </p>
                </div>
            </div>

            <div class="rounded-2xl border border-brand-200 bg-brand-50/40 p-4 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-xl bg-amber-100 text-amber-700 text-lg">🎵</span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-brand-950">Nada Aktif:</p>
                            <p class="max-w-xs truncate font-mono text-[11px] text-brand-700 sm:max-w-md"
                               x-text="soundName || defaultSoundName"></p>
                        </div>
                    </div>
                    <button type="button" @click="testSound()" :disabled="!soundPreview"
                            class="btn-ghost !text-xs !py-2 !px-3 self-start border border-brand-300 bg-white disabled:opacity-40 sm:self-auto">
                        ▶ Tes Bunyi
                    </button>
                </div>

                <template x-if="soundPreview">
                    <audio x-ref="previewAudio" :src="soundPreview" preload="auto" controls class="h-9 w-full max-w-sm"></audio>
                </template>

                <div class="space-y-1.5 border-t border-brand-200/70 pt-3">
                    <div class="flex items-center justify-between gap-2">
                        <label for="notif_sound" class="block text-xs font-bold text-brand-900">
                            Unggah Nada Baru (MP3 / WAV / OGG / M4A):
                        </label>
                        <button type="button" x-show="soundPreview || removeSound" @click="resetSound()"
                                class="text-[11px] font-bold text-rose-600 hover:text-rose-800">
                            ✕ Hapus nada
                        </button>
                    </div>
                    <input type="file" id="notif_sound" name="notif_sound" x-ref="soundInput"
                           @change="onSoundChange($event)"
                           accept="audio/mpeg,audio/wav,audio/ogg,audio/mp4,audio/x-m4a,audio/webm"
                           class="block w-full text-xs text-brand-900 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-100 file:text-brand-800 hover:file:bg-brand-200">
                    <input type="hidden" name="remove_notif_sound" :value="removeSound ? '1' : '0'">
                    <template x-if="soundName">
                        <p class="text-[11px] font-medium text-brand-700">
                            📎 Terpilih: <span class="font-bold underline" x-text="soundName"></span>
                        </p>
                    </template>
                    <p class="text-[10px] text-brand-900/60">
                        Maksimal 2MB. Setelah disimpan, semua akun panel otomatis memakai nada ini.
                        Preferensi volume/mute tiap perangkat diatur lewat menu lonceng di topbar.
                    </p>
                </div>
            </div>
        </div>

        {{-- Section 1: QRIS Toko --}}
        <div class="card p-6 space-y-5" x-show="cocok('qris')">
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
        <div class="card p-6 space-y-5" x-show="cocok('rekening')">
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
        <div class="card p-6 space-y-5" x-show="cocok('kirim')">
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
        <div class="card p-6 space-y-5" x-show="cocok('pdf')"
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
        <div class="card p-6 space-y-5" x-show="cocok('maps')">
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
