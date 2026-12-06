import './bootstrap';

import Alpine from 'alpinejs';
import intersect from '@alpinejs/intersect';
import collapse from '@alpinejs/collapse';
import persist from '@alpinejs/persist';

Alpine.plugin(intersect);
Alpine.plugin(collapse);
Alpine.plugin(persist);

window.Alpine = Alpine;

/* ============================================================
   UTILITAS
   ============================================================ */

const prefersReducedMotion = () =>
    document.documentElement.dataset.reduceMotion === 'true' ||
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Nada "ding" singkat sebagai WAV di memori.
 *
 * Dipakai sebagai cadangan ketika AudioContext dibekukan browser di tab
 * background. Elemen <audio> yang sudah diputar sekali saat interaksi
 * pengguna tetap boleh berbunyi walau tab sedang tidak aktif.
 */
let cachedDingUrl = null;

function dingDataUrl() {
    if (cachedDingUrl) return cachedDingUrl;

    try {
        const sampleRate = 22050;
        const duration = 0.32;
        const total = Math.floor(sampleRate * duration);
        const buffer = new ArrayBuffer(44 + total * 2);
        const view = new DataView(buffer);
        const stringAt = (offset, text) => {
            for (let i = 0; i < text.length; i += 1) view.setUint8(offset + i, text.charCodeAt(i));
        };

        stringAt(0, 'RIFF');
        view.setUint32(4, 36 + total * 2, true);
        stringAt(8, 'WAVE');
        stringAt(12, 'fmt ');
        view.setUint32(16, 16, true);
        view.setUint16(20, 1, true);
        view.setUint16(22, 1, true);
        view.setUint32(24, sampleRate, true);
        view.setUint32(28, sampleRate * 2, true);
        view.setUint16(32, 2, true);
        view.setUint16(34, 16, true);
        stringAt(36, 'data');
        view.setUint32(40, total * 2, true);

        for (let i = 0; i < total; i += 1) {
            const t = i / sampleRate;
            const freq = 880 + 440 * Math.min(t / 0.12, 1);
            const sample = Math.sin(2 * Math.PI * freq * t) * Math.exp(-t * 7) * 0.5;
            view.setInt16(44 + i * 2, sample * 0x7fff, true);
        }

        let binary = '';
        const bytes = new Uint8Array(buffer);
        for (let i = 0; i < bytes.length; i += 1) binary += String.fromCharCode(bytes[i]);

        cachedDingUrl = `data:audio/wav;base64,${btoa(binary)}`;
    } catch (exception) {
        cachedDingUrl = '';
    }

    return cachedDingUrl;
}

/**
 * Token CSRF dari <meta name="csrf-token">.
 * Diperlukan karena endpoint admin memakai middleware `web` (sesi + CSRF),
 * sehingga dashboard tidak butuh token Sanctum terpisah.
 */
const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/**
 * Timer yang tetap berdetak saat tab di background / browser diminimize.
 * `setInterval` di main thread di-throttle Chrome hingga 1 menit pada tab
 * tersembunyi, sehingga notifikasi Windows & suara bisa telat. Web Worker
 * tidak terkena throttle yang sama; bila Worker tidak tersedia, pakai
 * setInterval biasa sebagai fallback.
 */
function createBackgroundHeartbeat(intervalMs, onTick) {
    try {
        const source = `let timer=null;onmessage=function(e){if(e.data==='start'&&timer===null){timer=setInterval(function(){postMessage('tick')},${Number(intervalMs)})}else if(e.data==='stop'){clearInterval(timer);timer=null}};`;
        const url = URL.createObjectURL(new Blob([source], { type: 'text/javascript' }));
        const worker = new Worker(url);
        worker.onmessage = () => onTick();
        worker.postMessage('start');

        return {
            stop() {
                worker.postMessage('stop');
                worker.terminate();
                URL.revokeObjectURL(url);
            },
        };
    } catch (exception) {
        const handle = setInterval(onTick, intervalMs);

        return { stop: () => clearInterval(handle) };
    }
}

/** Pembungkus fetch agar semua pemanggilan API seragam dan konsisten error. */
const API = {
    async request(method, url, body) {
        const options = {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        };

        if (method !== 'GET') {
            options.headers['X-CSRF-TOKEN'] = csrfToken();
        }

        if (body !== undefined) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        const response = await fetch(url, options);

        // 401 = belum masuk, 419 = sesi/token kedaluwarsa -> kembali ke halaman masuk.
        if (response.status === 401 || response.status === 419) {
            window.location.href = '/login';
            throw new Error('Sesi berakhir');
        }

        if (!response.ok) {
            let detail = null;

            try {
                detail = await response.json();
            } catch (exception) {
                /* respons bukan JSON */
            }

            const error = new Error(`HTTP ${response.status}`);
            error.status = response.status;
            error.payload = detail;
            throw error;
        }

        return response.status === 204 ? null : response.json();
    },
    get: (url) => API.request('GET', url),
    post: (url, body = {}) => API.request('POST', url, body),
    delete: (url) => API.request('DELETE', url),
};

/**
 * Identitas pelanggan web. Karena tidak ada login, kita memakai token acak
 * yang disimpan di browser. Token inilah yang mengikat riwayat percakapan
 * di database, sehingga percakapan tetap ada setelah halaman di-refresh.
 */
const CHAT_SESSION_KEY = 'ks-chat-session';

function chatSessionToken() {
    let token = localStorage.getItem(CHAT_SESSION_KEY);

    if (!token) {
        const random = (crypto?.randomUUID?.() ?? `${Date.now().toString(36)}${Math.random().toString(36).slice(2)}`)
            .replace(/-/g, '')
            .slice(0, 24);

        token = `web-${random}`;
        localStorage.setItem(CHAT_SESSION_KEY, token);
    }

    return token;
}

const clockNow = () => {
    const d = new Date();
    const h = String(d.getHours()).padStart(2, '0');
    const m = String(d.getMinutes()).padStart(2, '0');
    return `${h}.${m}`;
};

const CHART = {
    brand: '#008236',
    brandSoft: 'rgba(0, 130, 54, 0.12)',
    accent: '#7ccf00',
    info: '#0369a1',
    warning: '#b45309',
    danger: '#be123c',
    grid: 'rgba(2, 44, 21, 0.08)',
    label: '#0d542b',
};

/* Chart.js dimuat dinamis: halaman tanpa grafik tidak mengunduhnya. */
const loadChart = () => import('chart.js/auto');

const baseChartOptions = () => ({
    responsive: true,
    maintainAspectRatio: false,
    animation: { duration: prefersReducedMotion() ? 0 : 700 },
    plugins: {
        legend: {
            labels: { color: CHART.label, font: { family: 'Plus Jakarta Sans', size: 12 }, usePointStyle: true },
        },
    },
});

const money = (value) => Number(value || 0).toLocaleString('id-ID');

/* ============================================================
   PREFERENSI GERAK
   ============================================================ */

Alpine.store('motion', {
    reduced: Alpine.$persist(false).as('ks-reduce-motion'),
    init() {
        this.apply();
    },
    apply() {
        document.documentElement.dataset.reduceMotion = this.reduced ? 'true' : 'false';
    },
    toggle() {
        this.reduced = !this.reduced;
        this.apply();
    },
});

/* ============================================================
   ANTREAN ADMIN — satu sumber data untuk lonceng topbar,
   badge sidebar, toast, suara, dan notifikasi Windows.

   Nilai awal dirender server (agar tampilan pertama sudah benar
   tanpa kedip). Setelah itu store ini polling sendiri di SEMUA
   halaman panel, bukan hanya Kotak Masuk, sehingga notif tidak
   "beku" sampai halaman di-refresh.
   ============================================================ */

const NOTIF_PREFS_KEY = 'ks-notif-prefs';

const defaultNotifPrefs = () => ({ muted: false, volume: 0.8 });

Alpine.store('queue', {
    items: [],
    count: 0,
    ordersCount: 0,
    query: '',
    toasts: [],
    sound_url: '',
    prefs: defaultNotifPrefs(),
    desktopPermission: typeof Notification !== 'undefined' ? Notification.permission : 'unsupported',
    hydrated: false,
    booted: false,
    ownInbox: false,
    ticks: 0,
    timer: null,
    audioCtx: null,
    toastSeq: 0,
    baseTitle: '',
    titleFlash: null,

    /** Isi nilai awal dari render server (tanpa memicu notifikasi). */
    seed(payload) {
        this.items = payload?.items ?? [];
        this.sound_url = payload?.sound_url ?? '';
        this.count = Number(payload?.count) || 0;
        this.ordersCount = Number(payload?.orders_count) || 0;
        this.hydrated = true;
        this.preloadSound();
    },

    /** Dipanggil sekali oleh layout admin setelah seed(). */
    boot(options = {}) {
        if (this.booted) return;
        this.booted = true;
        this.ownInbox = Boolean(options.ownInbox);
        this.baseTitle = document.title;
        this.loadPrefs();
        this.bindLifecycle();
        this.bindAudioUnlock();

        // Jangan memanggil unlockAudio() di sini: belum ada gesture pengguna,
        // jadi play() akan ditolak dan bisa mengacaukan status prime.
        // Cukup siapkan file & buffer agar bunyi pertama instan.
        this.preloadSound();

        // Detak notifikasi selalu hidup — termasuk di halaman Kotak Masuk dan
        // saat tab dipindah ke aplikasi lain / browser diminimize.
        this.startHeartbeat();
    },

    /**
     * Polling ringkasan notifikasi tiap 3 detik memakai Web Worker.
     * Di halaman Kotak Masuk saat tab terlihat, komponen `inbox` yang sudah
     * polling detail; store ini hanya mengambil alih ketika tab disembunyikan.
     */
    startHeartbeat() {
        if (this._heartbeat) return;

        this._heartbeat = createBackgroundHeartbeat(3000, () => {
            if (this.ownInbox && !document.hidden && document.hasFocus()) return;
            this.refresh();
        });
    },

    stopHeartbeat() {
        if (this._heartbeat) {
            this._heartbeat.stop();
            this._heartbeat = null;
        }
    },

    /**
     * Browser memblokir audio sebelum ada interaksi pengguna. Begitu admin
     * menyentuh/menekan tombol pertama kali, AudioContext dibuka sehingga
     * notifikasi berikutnya (termasuk saat tab di background) berbunyi.
     */
    bindAudioUnlock() {
        if (this._audioUnlockBound) return;
        this._audioUnlockBound = true;

        const unlock = () => {
            // Jangan lepas listener: browser bisa membekukan AudioContext
            // lagi setelah tab lama tidak aktif, dan klik berikutnya harus
            // bisa membangunkannya kembali.
            if (this.audioReady()) return;
            this.unlockAudio();
        };

        document.addEventListener('pointerdown', unlock, { passive: true });
        document.addEventListener('keydown', unlock);
        document.addEventListener('touchstart', unlock, { passive: true });
    },

    /** Nada notifikasi sesuai preferensi admin (0–1). */
    notifVolume() {
        return Math.min(Math.max(Number(this.prefs.volume) || 0, 0), 1);
    },

    /**
     * Semua jalur audio siap dipakai tanpa gestur tambahan?
     * Dipakai agar listener unlock tidak memicu ulang pemancingan yang bisa
     * memotong bunyi notifikasi yang sedang berbunyi.
     */
    audioReady() {
        const ctxReady = Boolean(this.audioCtx) && this.audioCtx.state === 'running';
        const fallbackReady = Boolean(this._fallbackPrimed);
        const customReady = !this.sound_url || Boolean(this._customPrimed);

        return ctxReady && fallbackReady && customReady;
    },

    unlockAudio() {
        this.resumeContext(150);

        // Setelah ada interaksi, unduh & dekode nada notifikasi supaya bunyi
        // pertama tidak terlambat beberapa milidetik.
        this.preloadSound();
        this.loadSoundBuffer();
        this.primeAudioElements();
    },

    /** Coba bangunkan AudioContext tanpa menggantung di tab background. */
    async resumeContext(batas = 150) {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;

            this.audioCtx = this.audioCtx || new Ctx();
            if (this.audioCtx.state === 'running') return;

            await Promise.race([
                this.audioCtx.resume().catch(() => {}),
                new Promise((resolve) => setTimeout(resolve, batas)),
            ]);
        } catch (exception) {
            /* audio tidak tersedia */
        }
    },

    /**
     * Putar elemen audio sekali dalam gesture pengguna (volume 0), lalu
     * hentikan. Ini memberi izin autoplay sehingga elemen yang sama tetap
     * boleh berbunyi walau tab sedang di background.
     */
    primeAudioElements() {
        this.primeOne(this.ensureFallbackAudio(), (siap) => {
            this._fallbackPrimed = siap;
        });

        if (this.sound_url) {
            this.primeOne(this._audioEl, (siap) => {
                this._customPrimed = siap;
            });
        }
    },

    primeOne(audio, selesai) {
        if (!audio || !audio.paused) return;

        try {
            audio._priming = true;
            audio.volume = 0;

            const promise = audio.play();
            const finish = () => {
                // Bila pemutaran nyata sudah mengambil alih elemen ini,
                // jangan dijeda oleh proses priming.
                if (!audio._priming) return;

                audio._priming = false;
                audio.pause();
                audio.currentTime = 0;
                audio.volume = this.notifVolume();
                selesai(true);
            };

            if (promise && typeof promise.then === 'function') {
                promise
                    .then(finish)
                    .catch(() => {
                        audio._priming = false;
                        audio.volume = this.notifVolume();
                    });
            } else {
                finish();
            }
        } catch (exception) {
            audio._priming = false;
            audio.volume = this.notifVolume();
        }
    },

    /** Elemen <audio> untuk nada ding cadangan (tanpa AudioContext). */
    ensureFallbackAudio() {
        if (!this._fallbackAudio) {
            try {
                this._fallbackAudio = new Audio(dingDataUrl());
                this._fallbackAudio.preload = 'auto';
            } catch (exception) {
                this._fallbackAudio = null;
            }
        }

        return this._fallbackAudio;
    },

    /**
     * Siapkan elemen <audio> untuk nada custom. File mulai diunduh sejak awal
     * agar notifikasi pertama tidak menunggu jaringan.
     */
    preloadSound() {
        if (!this.sound_url) {
            // Nada custom dihapus: buang sisa elemen/buffer lama.
            if (this._audioEl) {
                try {
                    this._audioEl.pause();
                } catch (exception) {
                    /* abaikan */
                }
            }

            this._audioEl = null;
            this._audioElSrc = null;
            this._soundBuffer = null;
            this._soundBufferSrc = null;
            this._customPrimed = false;
            return;
        }

        try {
            if (!this._audioEl || this._audioElSrc !== this.sound_url) {
                this._audioEl = new Audio(this.sound_url);
                this._audioEl.preload = 'auto';
                this._audioEl.load();
                this._audioElSrc = this.sound_url;

                // Elemen baru perlu dipancing lagi pada interaksi berikutnya
                // agar izin autoplay-nya berlaku di tab background.
                this._customPrimed = false;
            }
        } catch (exception) {
            /* audio tidak tersedia */
        }
    },

    /**
     * Dekode nada custom ke AudioBuffer. Buffer yang sudah siap diputar
     * instan lewat Web Audio tanpa jeda unduh/decode.
     */
    async loadSoundBuffer() {
        if (!this.sound_url || this._soundBufferSrc === this.sound_url) return;

        // Jangan mengulang unduhan tiap polling bila file gagal dimuat.
        if (this._soundBufferTriedSrc === this.sound_url
            && Date.now() - (this._soundBufferTriedAt || 0) < 60000) {
            return;
        }

        this._soundBufferTriedSrc = this.sound_url;
        this._soundBufferTriedAt = Date.now();

        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;

            this.audioCtx = this.audioCtx || new Ctx();

            const response = await fetch(this.sound_url, { credentials: 'same-origin' });
            if (!response.ok) return;

            const buffer = await response.arrayBuffer();
            this._soundBuffer = await this.audioCtx.decodeAudioData(buffer);
            this._soundBufferSrc = this.sound_url;
        } catch (exception) {
            /* jatuh ke elemen audio / nada bawaan */
        }
    },

    bindLifecycle() {
        if (this._lifecycleBound) return;
        this._lifecycleBound = true;

        const segera = () => {
            if (document.hidden || this.ownInbox) return;
            this.refresh(true);
        };

        document.addEventListener('visibilitychange', segera);
        window.addEventListener('focus', segera);
    },

    /**
     * Ambil ringkasan notifikasi. Saat tab tersembunyi tetap dipanggil
     * (lebih jarang) supaya notifikasi Windows tetap bisa muncul.
     */
    async refresh(force = false) {
        this.ticks += 1;

        try {
            const data = await API.get('/api/notifications');
            this.items = data.items ?? this.items;
            if (data.sound_url && data.sound_url !== this.sound_url) {
                this.sound_url = data.sound_url;
                this.preloadSound();
            }
            this.applyCounts(Number(data.count) || 0, Number(data.orders_count) || 0);
        } catch (exception) {
            /* abaikan: gangguan jaringan sesaat */
        }
    },

    /**
     * @param {number} count  jumlah percakapan berstatus menunggu_admin (seluruhnya)
     * @param {Array}  rows   daftar percakapan dari API (untuk 3 item pertama)
     * @param {number} ordersCount jumlah pesanan baru/menunggu konfirmasi
     */
    set(count, rows, ordersCount = 0) {
        this.items = (rows ?? [])
            .filter((conversation) => conversation.status === 'menunggu_admin')
            .slice(0, 3)
            .map((conversation) => ({
                id: conversation.id,
                name: conversation.customer?.name ?? 'Pelanggan',
                intent: conversation.last_intent,
                confidence: conversation.last_confidence,
                status: conversation.status,
            }));

        this.applyCounts(Number(count) || 0, Number(ordersCount) || 0);
    },

    applyCounts(nextCount, nextOrders) {
        const prevCount = this.count;
        const prevOrders = this.ordersCount;

        this.count = nextCount;
        this.ordersCount = nextOrders;
        this.syncTitle();

        if (!this.hydrated) {
            this.hydrated = true;
            return;
        }

        if (nextCount > prevCount) {
            const selisih = nextCount - prevCount;
            const nama = this.items?.[0]?.name ?? 'Pelanggan';

            this.notify({
                kind: 'chat',
                title: selisih > 1 ? `${selisih} Chat Menunggu Admin` : 'Chat Baru Menunggu Admin',
                body: selisih > 1
                    ? `${nama} dan ${selisih - 1} pelanggan lain menunggu balasan admin.`
                    : `${nama} menunggu balasan admin.`,
                url: '/dashboard',
            });
        }

        if (nextOrders > prevOrders) {
            const selisih = nextOrders - prevOrders;

            this.notify({
                kind: 'order',
                title: 'Pesanan Baru Masuk',
                body: selisih > 1
                    ? `Ada ${selisih} pesanan menunggu konfirmasi kasir.`
                    : 'Ada pesanan baru menunggu konfirmasi kasir.',
                url: '/kasir/pesanan',
            });
        }
    },

    /**
     * Tanda notifikasi pada judul tab browser, mis. "(2) Detail Transaksi —
     * Kebun Sayur". Terlihat bahkan saat tab dipersempit atau jendela lain
     * sedang aktif.
     */
    syncTitle() {
        const total = (Number(this.count) || 0) + (Number(this.ordersCount) || 0);
        const base = this.baseTitle || 'Kebun Sayur';

        document.title = total > 0 ? `(${total}) ${base}` : base;
    },

    /** Kedipkan judul tab sebentar saat notifikasi baru masuk. */
    flashTitle() {
        if ((Number(this.count) || 0) + (Number(this.ordersCount) || 0) <= 0) return;

        if (this.titleFlash) {
            clearInterval(this.titleFlash);
            this.titleFlash = null;
        }

        let langkah = 0;
        const base = this.baseTitle || 'Kebun Sayur';
        const total = (Number(this.count) || 0) + (Number(this.ordersCount) || 0);

        this.titleFlash = setInterval(() => {
            langkah += 1;

            if (langkah > 6) {
                clearInterval(this.titleFlash);
                this.titleFlash = null;
                this.syncTitle();
                return;
            }

            document.title = langkah % 2 === 0
                ? `(${total}) ${base}`
                : `🔔 Notifikasi Baru — ${base}`;
        }, 700);
    },

    notify(payload) {
        const terlihat = !document.hidden && document.hasFocus();

        if (terlihat) {
            this.pushToast(payload);
        } else {
            this.showDesktop(payload);
        }

        // Bunyi diputar pada DUA kondisi (kecuali di-mute). Saat tab di
        // background ini memastikan nada custom Pengaturan Toko tetap
        // terdengar walau Notif Windows juga aktif.
        this.playSound();
        this.flashTitle();
    },

    pushToast(payload) {
        const id = ++this.toastSeq;
        this.toasts.push({ ...payload, id });

        setTimeout(() => this.dismissToast(id), 6000);
    },

    dismissToast(id) {
        this.toasts = this.toasts.filter((toast) => toast.id !== id);
    },

    showDesktop(payload) {
        // Baca izin terbaru: admin mungkin baru mengaktifkannya di tab lain.
        const izin = typeof Notification !== 'undefined' ? Notification.permission : 'unsupported';
        this.desktopPermission = izin;

        if (izin !== 'granted') return;

        try {
            const iconHref = document.querySelector('link[rel="icon"]')?.href || '';

            // Windows/Chrome menolak toast tanpa suara bila ikon berupa SVG
            // data URI; pakai ikon hanya jika berupa berkas gambar asli.
            const icon = iconHref && !iconHref.startsWith('data:image/svg') ? iconHref : undefined;

            const notif = new Notification(payload.title, {
                // Tag unik per notifikasi + renotify agar Windows TIDAK
                // menimpa notif lama secara diam-diam (yang membuat suara
                // bawaan OS tidak berbunyi).
                tag: `ks-${payload.kind}-${Date.now()}`,
                renotify: true,
                silent: false,
                requireInteraction: false,
                body: payload.body,
                icon,
            });

            notif.onclick = () => {
                window.focus();
                notif.close();
                window.location.href = payload.url;
            };
        } catch (exception) {
            /* sebagian browser memblokir tanpa HTTPS */
        }
    },

    async playSound() {
        if (this.prefs.muted) return;

        const volume = this.notifVolume();
        if (!(volume > 0)) return;

        // Chat + pesanan baru bisa naik pada polling yang sama. Batasi agar
        // hanya satu nada bersih yang berbunyi, tidak saling terpotong.
        const sekarang = Date.now();
        if (sekarang - (this._lastSoundAt || 0) < 400) return;
        this._lastSoundAt = sekarang;

        // 1) Buffer custom yang sudah didekode. Hanya di tab terlihat, karena
        //    resume() di tab background bisa tertunda oleh throttle timer
        //    (bikin bunyi telat). Di background langsung pakai elemen audio.
        if (this._soundBuffer && !document.hidden) {
            if (!this.audioCtx || this.audioCtx.state !== 'running') {
                await this.resumeContext(150);
            }

            if (this.audioCtx?.state === 'running' && this.playBuffer(this._soundBuffer, volume)) {
                return;
            }
        }

        // 2) Elemen audio custom yang sudah di-preload & di-prime.
        if (this.sound_url && this._audioEl && this.playElementNow(this._audioEl, volume)) {
            return;
        }

        // 3) Elemen custom baru (instance lama bisa macet setelah 'ended').
        if (this.sound_url) {
            try {
                const fresh = new Audio(this.sound_url);
                fresh.volume = volume;
                await fresh.play();
                return;
            } catch (exception) {
                /* jatuh ke nada ding */
            }
        }

        // 4) Nada ding cadangan lewat elemen audio (tidak butuh AudioContext,
        //    tetap berbunyi walau context dibekukan browser).
        if (this.playElementNow(this.ensureFallbackAudio(), volume)) {
            return;
        }

        // 5) Web Audio, bila masih bisa dijalankan.
        await this.beep(volume);
    },

    /**
     * Putar elemen audio dari awal. Mengembalikan true bila play() berhasil
     * dipanggil (tidak menunggu promise selesai agar tidak menambah delay).
     */
    playElementNow(audio, volume = 0.8) {
        if (!audio) return false;

        try {
            // Tandai agar proses priming yang masih berjalan tidak menjeda
            // pemutaran nyata ini.
            audio._priming = false;
            audio.pause();
            audio.currentTime = 0;
            audio.volume = Math.min(Math.max(volume, 0), 1);

            const promise = audio.play();

            if (promise && typeof promise.then === 'function') {
                promise.catch(() => {
                    // Elemen bisa menolak diputar ulang di background (mis.
                    // setelah 'ended'); pakai nada ding sebagai jaring aman.
                    if (audio !== this._fallbackAudio) {
                        this.playElementNow(this.ensureFallbackAudio(), volume);
                    }
                });
            }

            return true;
        } catch (exception) {
            return false;
        }
    },

    playBuffer(buffer, volume = 0.8) {
        try {
            const ctx = this.audioCtx;
            if (!ctx || ctx.state !== 'running') return false;

            const source = ctx.createBufferSource();
            const gain = ctx.createGain();

            source.buffer = buffer;
            gain.gain.setValueAtTime(volume, ctx.currentTime);
            source.connect(gain).connect(ctx.destination);
            source.start();

            return true;
        } catch (exception) {
            return false;
        }
    },

    async beep(volume = 0.8) {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;

            this.audioCtx = this.audioCtx || new Ctx();
            const ctx = this.audioCtx;

            if (ctx.state === 'suspended') {
                // Jangan menggantung: di tab background resume() bisa tertunda
                // sampai tab dibuka. Beri waktu singkat lalu menyerah.
                await Promise.race([
                    ctx.resume().catch(() => {}),
                    new Promise((resolve) => setTimeout(resolve, 150)),
                ]);
            }

            if (ctx.state !== 'running') return;

            const now = ctx.currentTime;
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();

            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, now);
            osc.frequency.exponentialRampToValueAtTime(1320, now + 0.12);

            gain.gain.setValueAtTime(0.0001, now);
            gain.gain.exponentialRampToValueAtTime(Math.max(0.02, volume * 0.22), now + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.5);

            osc.connect(gain).connect(ctx.destination);
            osc.start(now);
            osc.stop(now + 0.55);
        } catch (exception) {
            /* audio tidak tersedia */
        }
    },

    /**
     * Tes nada notifikasi dari dropdown lonceng. Klik ini adalah gesture
     * pengguna, jadi langsung putar elemen/buffer yang sudah disiapkan —
     * tanpa menunggu unduh & decode (tidak ada delay).
     */
    testSound() {
        this._lastSoundAt = 0;

        const volume = this.notifVolume();

        // 1) Buffer custom sudah siap & AudioContext aktif -> instan.
        if (this._soundBuffer && this.audioCtx?.state === 'running'
            && this.playBuffer(this._soundBuffer, volume)) {
            return;
        }

        // 2) Elemen custom yang sudah di-preload -> putar seketika.
        if (this.sound_url && this.playElementNow(this._audioEl, volume)) {
            // Sambil berbunyi, bangunkan context & siapkan buffer untuk
            // pemutaran berikutnya.
            this.resumeContext(150).then(() => this.loadSoundBuffer());
            return;
        }

        // 3) Nada bawaan (ding) langsung dari data URI di memori.
        if (this.playElementNow(this.ensureFallbackAudio(), volume)) {
            return;
        }

        // 4) Terakhir: Web Audio.
        this.beep(volume);
    },

    setMuted(muted) {
        this.prefs.muted = Boolean(muted);
        this.savePrefs();
    },

    setVolume(volume) {
        this.prefs.volume = Math.min(Math.max(Number(volume) || 0, 0), 1);
        this.savePrefs();
    },

    async enableDesktop() {
        if (typeof Notification === 'undefined') return;

        try {
            const permission = await Notification.requestPermission();
            this.desktopPermission = permission;

            if (permission === 'granted') {
                this.showDesktop({
                    kind: 'test',
                    title: 'Notifikasi Windows Aktif',
                    body: 'Anda akan menerima pemberitahuan chat & pesanan baru di pojok kanan bawah.',
                    url: '/dashboard',
                });
            }
        } catch (exception) {
            /* izin ditolak / diblokir */
        }
    },

    get desktopLabel() {
        if (this.desktopPermission === 'unsupported') return 'Notif Windows tidak didukung browser ini';
        if (this.desktopPermission === 'granted') return 'Notif Windows: Aktif';
        if (this.desktopPermission === 'denied') return 'Notif Windows diblokir browser';

        return 'Aktifkan Notif Windows';
    },

    loadPrefs() {
        try {
            const saved = JSON.parse(localStorage.getItem(NOTIF_PREFS_KEY) || '{}');
            this.prefs = { ...defaultNotifPrefs(), ...saved };
        } catch (exception) {
            this.prefs = defaultNotifPrefs();
        }
    },

    savePrefs() {
        try {
            localStorage.setItem(NOTIF_PREFS_KEY, JSON.stringify(this.prefs));
        } catch (exception) {
            /* localStorage penuh / diblokir */
        }
    },
});

/* ============================================================
   ANGKA KPI DENGAN ANIMASI COUNT-UP
   Dua cara pakai:
     counter(1284)                      -> animasi sekali saat dimuat
     counter() + x-effect="animateTo(x)" -> animasi saat data API tiba
   ============================================================ */

Alpine.data('counter', function (initial = null, _duration = 700, decimals = 0) {
    return {
        value: 0,
        target: 0,
        started: false,
        decimals: decimals,

        init() {
            if (initial !== null) this.animateTo(initial, decimals);
        },

        animateTo(next, decimals = this.decimals) {
            next = Number(next) || 0;
            this.decimals = decimals;

            if (this.started && this.target === next) return;

            this.target = next;
            this.started = true;

            if (prefersReducedMotion()) {
                this.value = next;
                return;
            }

            const from = this.value;
            const start = performance.now();
            const duration = 700;

            const step = (now) => {
                const progress = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3); // ease-out cubic
                this.value = from + (next - from) * eased;

                if (progress < 1) requestAnimationFrame(step);
                else this.value = next;
            };

            requestAnimationFrame(step);
        },

        display() {
            return this.value.toLocaleString('id-ID', {
                minimumFractionDigits: this.decimals,
                maximumFractionDigits: this.decimals,
            });
        },
    };
});

/* ============================================================
   WIDGET CHATBOT PELANGGAN — kini berbicara ke backend Laravel
   ============================================================ */

Alpine.data('chatbot', () => ({
    open: false,
    loading: false,
    sending: false,
    historyLoaded: false,
    status: null,
    input: '',
    error: '',
    messages: [],
    sessionToken: '',
    lastId: 0,
    pollHandle: null,
    quickReplies: [
        { label: '🛒 Pesan Sayur', text: 'Saya mau pesan sayur' },
        { label: '🥬 Cek Stok Hari Ini', text: 'stok sayur hari ini apa saja yang tersedia?' },
        { label: '📍 Lokasi Kebun', text: 'lokasi kebun sayur di mana?' },
        { label: '⏰ Jam Buka Kasir', text: 'jam buka kasir jam berapa?' },
    ],

    init() {
        this.sessionToken = chatSessionToken();

        window.addEventListener('open-chat', (event) => {
            const draft = event?.detail?.message;
            if (typeof draft === 'string' && draft.trim()) {
                this.input = draft;
            }
            this.launch();
        });
        window.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && this.open) this.close();
        });

        // Pesanan yang dibuat lewat keranjang memakai sesi chat yang sama.
        // Segarkan isi widget agar ringkasan pesanan langsung terlihat.
        window.addEventListener('ks-chat-refresh', () => {
            if (this.historyLoaded) this.refreshNew();
            else if (this.open) this.loadHistory();
        });

        this.$watch('open', (isOpen) => {
            if (isOpen) {
                this.loadHistory();
                this.startPolling();
                if (this.historyLoaded) this.refreshNew();
            } else {
                this.stopPolling();
            }
        });
    },

    launch() {
        this.open = true;
        this.$nextTick(() => this.scrollToEnd());
    },

    close() {
        this.open = false;
    },

    toggle() {
        this.open ? this.close() : this.launch();
    },

    /** Muat riwayat dari database: bukti percakapan tidak hilang saat refresh. */
    async loadHistory() {
        if (this.historyLoaded) return;
        this.historyLoaded = true;
        this.loading = true;
        this.error = '';

        try {
            const data = await API.get(`/api/chat/${this.sessionToken}`);
            const list = data.messages ?? [];

            this.messages = list.map((message) => this.mapMessage(message));
            this.trackLastId(list);
            this.syncStatus(data.conversation);

            if (this.messages.length === 0) {
                this.messages.push({
                    kind: 'bot',
                    text: 'Selamat datang di Kebun Sayur! Saya Asisten AI yang siap membantu 24/7. Anda bisa tanya stok, harga, jam buka, atau cara order.',
                    time: clockNow(),
                });
            }
        } catch (exception) {
            this.loading = false;
            this.error = 'Tidak dapat memuat riwayat percakapan. Coba muat ulang halaman.';
        } finally {
            this.loading = false;
            this.scrollToEnd();
        }
    },

    /** Ambil hanya pesan baru (mis. balasan Admin) tanpa mengacak tampilan. */
    async refreshNew() {
        try {
            const data = await API.get(`/api/chat/${this.sessionToken}`);

            if (!data.conversation) {
                this.handleConversationGone();
                return;
            }

            const list = data.messages ?? [];
            const baru = list.filter((message) => message.id > this.lastId);

            this.syncStatus(data.conversation);

            if (baru.length === 0) return;

            baru.forEach((message) => {
                // Cegah duplikasi pesan customer lokal
                if (message.sender === 'customer') {
                    const localUnassigned = this.messages.find(
                        (m) => m.kind === 'user' && !m.id && m.text === message.body
                    );
                    if (localUnassigned) {
                        localUnassigned.id = message.id;
                        localUnassigned.time = message.time ?? localUnassigned.time;
                        return;
                    }
                }
                this.messages.push(this.mapMessage(message));
            });
            this.trackLastId(list);
            this.scrollToEnd();
        } catch (exception) {
            /* diamkan: polling tidak boleh mengganggu pengguna */
        }
    },

    /**
     * Admin menghapus percakapan ini. Tandai chat selesai di sisi pelanggan
     * agar tidak nyangkut di banner "Menunggu Admin", lalu siap menerima
     * percakapan baru pada pesan berikutnya.
     */
    handleConversationGone() {
        if (this.status === 'selesai') return;

        this.status = 'selesai';
        this.lastId = 0;
        this.messages = [{
            kind: 'system',
            text: 'Percakapan sebelumnya telah ditutup oleh admin. Silakan mulai percakapan baru.',
            time: clockNow(),
        }];
        this.scrollToEnd();
    },

    mapMessage(message) {
        const kind = {
            customer: 'user',
            bot: 'bot',
            admin: 'agent',
            system: 'system',
        }[message.sender] ?? 'system';

        const body = message.body ?? '';
        let text = body;
        let image = null;

        // Ambil tag Markdown image ![alt](url) jika ada
        const imgMatch = body.match(/!\[.*?\]\((.*?)\)/);
        if (imgMatch) {
            image = imgMatch[1];
            text = body.replace(/!\[.*?\]\((.*?)\)/g, '').trim();
        } else if (message.meta && message.meta.image) {
            image = message.meta.image;
        } else if (message.intent === 'pembayaran' || (message.meta && message.meta.qris)) {
            // Otomatis lampirkan dummy QRIS bila balasan berkaitan dengan pembayaran/QRIS
            image = '/images/qris-dummy.svg';
        }

        return {
            id: message.id,
            kind,
            text,
            image,
            time: message.time ?? '',
            intent: message.intent,
            order_form: message.meta?.order_form ?? null,
            order_summary: message.meta?.order_summary ?? null,
            location_card: message.meta?.location_card ?? null,
        };
    },

    formatMessage(raw) {
        if (!raw) return '';
        const div = document.createElement('div');
        div.textContent = raw;
        let safe = div.innerHTML;

        // Bold: **text** -> <strong>text</strong>
        safe = safe.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');

        // URL auto-link: https://... -> clickable link
        const urlRegex = /(https?:\/\/[^\s<]+)/g;
        safe = safe.replace(urlRegex, (url) => {
            return `<a href="${url}" target="_blank" rel="noopener noreferrer" class="underline font-bold text-brand-700 hover:text-brand-900 inline-flex items-center gap-1">${url} <svg class="inline size-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg></a>`;
        });

        return safe;
    },

    trackLastId(list) {
        list.forEach((message) => {
            if (message.id && message.id > this.lastId) this.lastId = message.id;
        });
    },

    /**
     * Status percakapan diturunkan langsung dari server — bukan dikunci di
     * browser. Sebelumnya banner "menunggu Admin" bersifat lengket: setelah
     * Admin mengambil alih, pelanggan masih melihat pesan lama itu.
     */
    get waitingForAdmin() {
        return this.status === 'menunggu_admin';
    },

    get adminJoined() {
        return this.status === 'ditangani';
    },

    syncStatus(conversation) {
        if (!conversation) return;

        const sebelumnya = this.status;
        this.status = conversation.status;

        // Begitu naik ke Admin, percepat polling agar balasan manusia cepat masuk.
        if (sebelumnya !== this.status && this.open) this.startPolling();
    },

    async send(text) {
        const value = (text ?? this.input).trim();
        if (!value || this.sending) return;

        this.error = '';
        this.input = '';
        this.sending = true;

        this.messages.push({ kind: 'user', text: value, time: clockNow() });
        this.scrollToEnd();

        try {
            const data = await API.post('/api/chat', {
                session_token: this.sessionToken,
                message: value,
                channel: 'web',
            });

            // Pasangkan ID pesan customer yang baru tersimpan agar tidak ditarik polling lagi
            if (data.customer_message) {
                const localUserMsg = this.messages.slice().reverse().find(
                    (m) => m.kind === 'user' && !m.id && m.text === value
                );
                if (localUserMsg) {
                    localUserMsg.id = data.customer_message.id;
                    localUserMsg.time = data.customer_message.time ?? localUserMsg.time;
                }
                if (data.customer_message.id > this.lastId) {
                    this.lastId = data.customer_message.id;
                }
            }

            if (data.reply) {
                this.messages.push(this.mapMessage(data.reply));
                if (data.reply.id > this.lastId) this.lastId = data.reply.id;
            }

            this.syncStatus(data.conversation);
        } catch (exception) {
            this.error = 'Pesan gagal terkirim. Periksa koneksi Anda lalu coba lagi.';
        } finally {
            this.sending = false;
            this.scrollToEnd();
        }
    },

    async uploadImage(event) {
        const file = event.target.files?.[0];
        if (!file || this.sending) return;

        // Reset input agar bisa upload file yang sama jika perlu
        event.target.value = '';

        this.error = '';
        this.sending = true;

        const previewUrl = URL.createObjectURL(file);
        const tempMsg = {
            kind: 'user',
            text: 'Mengirim bukti pembayaran…',
            image: previewUrl,
            time: clockNow()
        };
        this.messages.push(tempMsg);
        this.scrollToEnd();

        try {
            const formData = new FormData();
            formData.append('session_token', this.sessionToken);
            formData.append('image', file);
            if (this.input.trim()) {
                formData.append('caption', this.input.trim());
                this.input = '';
            }

            const response = await fetch('/api/chat/upload', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });

            if (!response.ok) {
                throw new Error(`Upload error: ${response.status}`);
            }

            const data = await response.json();

            if (data.customer_message) {
                tempMsg.id = data.customer_message.id;
                tempMsg.text = data.customer_message.body;
                tempMsg.image = data.customer_message.meta?.image ?? previewUrl;
                if (data.customer_message.id > this.lastId) this.lastId = data.customer_message.id;
            }

            if (data.reply) {
                this.messages.push(this.mapMessage(data.reply));
                if (data.reply.id > this.lastId) this.lastId = data.reply.id;
            }

            this.syncStatus(data.conversation);
        } catch (exception) {
            this.error = 'Gagal mengunggah gambar. Pastikan format gambar JPG/PNG dan di bawah 5MB.';
            tempMsg.text += ' (Gagal terkirim)';
        } finally {
            this.sending = false;
            this.scrollToEnd();
        }
    },

    async submitOrder(orderData, parentMsg) {
        if (this.sending) return;

        this.error = '';
        this.sending = true;

        try {
            const payload = {
                session_token: this.sessionToken,
                items: Array.isArray(orderData.items) ? orderData.items.map(it => ({
                    product_id: Number(it.product_id),
                    quantity: Number(it.quantity || it.qty || 1),
                })) : [
                    {
                        product_id: Number(orderData.product_id),
                        quantity: Number(orderData.quantity || 1),
                    }
                ],
                customer_name: orderData.customer_name?.trim(),
                phone: orderData.phone?.trim(),
                shipping_type: orderData.shipping_type === 'pickup' ? 'pickup' : 'kurir',
                shipping_address: orderData.shipping_address?.trim(),
                payment_method: orderData.payment_method,
                note: orderData.note?.trim() || null,
            };

            const response = await fetch('/api/chat/order', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Gagal membuat pesanan.');
            }

            // Tandai form ini sudah terkirim agar tidak dobel submit
            if (parentMsg) {
                parentMsg.order_submitted = true;
            }

            // Pesan customer
            this.messages.push({
                kind: 'user',
                text: `Saya memesan sayur dengan nomor pesanan baru.\nAlamat: ${payload.shipping_address}`,
                time: clockNow(),
            });

            // Pesan bot dengan ringkasan order
            if (data.reply) {
                this.messages.push(this.mapMessage(data.reply));
                if (data.reply.id > this.lastId) this.lastId = data.reply.id;
            }

            this.syncStatus(data.conversation);

            // Samakan perilaku dengan checkout keranjang: langsung buka
            // WhatsApp toko berisi rincian pesanan. Tombol WA di kartu
            // ringkasan tetap ada sebagai cadangan bila popup diblokir.
            if (data.wa_link) {
                window.open(data.wa_link, '_blank', 'noopener');
            }
        } catch (exception) {
            this.error = exception.message || 'Gagal memproses pesanan. Periksa kelengkapan form.';
        } finally {
            this.sending = false;
            this.scrollToEnd();
        }
    },

    copyText(text, event) {
        if (!text) return;
        navigator.clipboard?.writeText(text).then(() => {
            if (event && event.target) {
                const ori = event.target.innerText;
                event.target.innerText = '✓ Tersalin!';
                setTimeout(() => {
                    event.target.innerText = ori;
                }, 1800);
            }
        });
    },

    /**
     * Polling untuk mengambil balasan Admin (tanpa websocket).
     * 4 detik saat percakapan sudah di antrean/ditangani Admin, 15 detik saat
     * normal, dan berhenti total ketika tab tidak terlihat.
     */
    startPolling() {
        this.stopPolling();

        // 2 detik saat percakapan sudah di antrean/ditangani Admin agar interaksi terasa live
        const interval = this.waitingForAdmin || this.adminJoined ? 2000 : 15000;

        this.pollHandle = setInterval(() => {
            if (document.hidden) return;
            this.refreshNew();
        }, interval);
    },

    stopPolling() {
        if (this.pollHandle) {
            clearInterval(this.pollHandle);
            this.pollHandle = null;
        }
    },

    destroy() {
        this.stopPolling();
    },

    scrollToEnd() {
        this.$nextTick(() => {
            const box = this.$refs.log;
            if (box) box.scrollTo({ top: box.scrollHeight, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
        });
    },
}));

/* ============================================================
   KOTAK MASUK ADMIN CS — membaca database lewat API
   ============================================================ */

Alpine.data('inbox', () => ({
    loading: true,
    sending: false,
    toast: '',
    activeId: null,
    conversations: [],
    messages: [],
    meta: {},
    draft: '',
    replyImage: null,
    replyImagePreview: null,
    pollHandle: null,
    ticks: 0,
    selected: [],
    deleting: false,

    async init() {
        await this.loadConversations();
        this.startPolling();
        this.bindLifecycle();
    },

    /** Segarkan daftar & isi percakapan seketika saat tab admin aktif kembali. */
    bindLifecycle() {
        this._lifecycle = () => {
            if (document.hidden) return;
            this.silentRefresh();
            if (this.activeId) this.loadMessages(this.activeId);
        };

        document.addEventListener('visibilitychange', this._lifecycle);
        window.addEventListener('focus', this._lifecycle);
    },

    /**
     * Polling cerdas (L3 tanpa websocket):
     *   - 2 detik saat ada percakapan aktif atau antrean menunggu admin (terasa live)
     *   - 6 detik saat santai (dilewati 2 tik)
     *   - berhenti total saat tab tidak terlihat (hemat beban server)
     */
    startPolling() {
        this.stopPolling();

        this.pollHandle = setInterval(async () => {
            if (document.hidden) return;

            const urgent = this.activeId || this.conversations.some((c) => c.status === 'menunggu_admin');
            this.ticks += 1;

            if (! urgent && this.ticks % 3 !== 0) return;

            await this.silentRefresh();

            if (this.activeId) await this.loadMessages(this.activeId);
        }, 2000);
    },

    stopPolling() {
        if (this.pollHandle) {
            clearInterval(this.pollHandle);
            this.pollHandle = null;
        }
    },

    destroy() {
        this.stopPolling();

        if (this._lifecycle) {
            document.removeEventListener('visibilitychange', this._lifecycle);
            window.removeEventListener('focus', this._lifecycle);
            this._lifecycle = null;
        }
    },

    get active() {
        return this.conversations.find((conversation) => conversation.id === this.activeId) ?? null;
    },

    /**
     * Daftar percakapan setelah disaring oleh kotak pencarian di topbar.
     * Pencarian sebelumnya tidak tersambung ke apa pun; sekarang benar-benar
     * menyaring daftar berdasarkan nama pelanggan, intent, atau status.
     */
    get visible() {
        const keyword = (this.$store.queue.query ?? '').trim().toLowerCase();

        if (keyword === '') return this.conversations;

        return this.conversations.filter((conversation) => [
            conversation.customer?.name,
            conversation.last_intent,
            conversation.status_label,
        ].some((field) => (field ?? '').toLowerCase().includes(keyword)));
    },

    /**
     * Semua percakapan yang terlihat (setelah pencarian) sudah dipilih?
     */
    get allVisibleSelected() {
        return this.visible.length > 0 && this.visible.every((c) => this.selected.includes(c.id));
    },

    get threshold() {
        return 0.7;
    },

    /** Bagikan antrean ke store global agar lonceng topbar & badge sidebar ikut hidup. */
    syncQueue(data) {
        if (data.meta?.sound_url !== undefined) {
            this.$store.queue.sound_url = data.meta.sound_url || '';
        }

        this.$store.queue.set(data.meta?.menunggu_admin ?? 0, data.data ?? [], data.meta?.orders_active ?? 0);
    },

    async loadConversations() {
        try {
            const data = await API.get('/api/conversations');
            this.conversations = data.data ?? [];
            this.meta = data.meta ?? {};
            this.pruneSelection();
            this.syncQueue(data);

            if (!this.activeId && this.conversations.length > 0) {
                await this.select(this.conversations[0].id);
            }
        } catch (exception) {
            this.toast = 'Gagal memuat daftar percakapan.';
        } finally {
            this.loading = false;
        }
    },

    async silentRefresh() {
        try {
            const data = await API.get('/api/conversations');
            this.conversations = data.data ?? [];
            this.meta = data.meta ?? {};
            this.pruneSelection();
            this.syncQueue(data);
        } catch (exception) {
            /* abaikan */
        }
    },

    pruneSelection() {
        const ids = new Set(this.conversations.map((conversation) => conversation.id));
        this.selected = this.selected.filter((id) => ids.has(id));
    },

    toggleSelect(id) {
        if (this.selected.includes(id)) {
            this.selected = this.selected.filter((item) => item !== id);
        } else {
            this.selected = [...this.selected, id];
        }
    },

    toggleSelectAll(checked) {
        this.selected = checked ? this.visible.map((conversation) => conversation.id) : [];
    },

    async select(id) {
        this.activeId = id;
        await this.loadMessages(id);
    },

    async loadMessages(id) {
        try {
            const data = await API.get(`/api/conversations/${id}`);
            this.messages = data.messages ?? [];
        } catch (exception) {
            this.toast = 'Gagal memuat isi percakapan.';
        }
    },

    async takeover() {
        if (!this.activeId) return;

        try {
            const data = await API.post(`/api/conversations/${this.activeId}/takeover`);
            this.messages = data.messages ?? [];
            this.replaceConversation(data.conversation);
            this.notify(data.notice ?? 'Percakapan berhasil diambil alih.');
        } catch (exception) {
            this.notify('Gagal mengambil alih percakapan.');
        }
    },

    /**
     * Menutup percakapan tanpa perlu membalas. Tanpa ini, percakapan yang sudah
     * masuk antrean Admin tidak punya jalan keluar selain diambil alih.
     */
    async closeConversation() {
        if (!this.activeId) return;

        try {
            const data = await API.post(`/api/conversations/${this.activeId}/close`);
            this.messages = data.messages ?? [];
            this.replaceConversation(data.conversation);
            this.notify(data.notice ?? 'Percakapan ditandai selesai.');
        } catch (exception) {
            this.notify('Gagal menutup percakapan.');
        }
    },

    /**
     * Hapus percakapan yang dicentang sekaligus. Sebelum dihapus, percakapan
     * ditandai selesai di server; data pesanan yang tertaut tetap aman.
     */
    async deleteSelected() {
        if (this.selected.length === 0 || this.deleting) return;

        const ids = [...this.selected];
        const jumlah = ids.length;

        if (!window.confirm(`Hapus ${jumlah} percakapan terpilih?\n\nRiwayat chat akan dihapus dari Kotak Masuk dan percakapan ditandai selesai. Data pesanan tetap aman.`)) {
            return;
        }

        this.deleting = true;

        try {
            await API.request('DELETE', '/api/conversations', { ids });
            this.afterDeleted(ids, `${jumlah} percakapan dihapus & ditandai selesai.`);
        } catch (exception) {
            this.notify('Gagal menghapus percakapan terpilih.');
        } finally {
            this.deleting = false;
        }
    },

    /**
     * Hapus satu percakapan aktif (tombol di panel detail).
     */
    async deleteConversation() {
        if (!this.activeId || this.deleting) return;

        const nama = this.active?.customer?.name ?? 'pelanggan ini';

        if (!window.confirm(`Hapus percakapan dengan ${nama}?\n\nRiwayat chat akan dihapus dari Kotak Masuk dan percakapan ditandai selesai. Data pesanan tetap aman.`)) {
            return;
        }

        const id = this.activeId;
        this.deleting = true;

        try {
            const data = await API.delete(`/api/conversations/${id}`);
            this.afterDeleted([id], data?.notice ?? 'Percakapan berhasil dihapus.');
        } catch (exception) {
            this.notify('Gagal menghapus percakapan.');
        } finally {
            this.deleting = false;
        }
    },

    /** Bersihkan daftar & pilih percakapan berikutnya setelah penghapusan. */
    async afterDeleted(ids, pesan) {
        const terhapus = new Set(ids);

        this.conversations = this.conversations.filter((conversation) => !terhapus.has(conversation.id));
        this.selected = this.selected.filter((id) => !terhapus.has(id));

        if (terhapus.has(this.activeId)) {
            this.activeId = null;
            this.messages = [];
        }

        if (!this.activeId && this.conversations.length > 0) {
            await this.select(this.conversations[0].id);
        }

        // Sinkronkan badge lonceng & sidebar dari server (angka global).
        await this.$store.queue.refresh(true);

        this.notify(pesan);
    },

    onSelectImage(event) {
        const file = event.target.files?.[0];
        if (!file) return;
        this.replyImage = file;
        this.replyImagePreview = URL.createObjectURL(file);
    },

    removeImage() {
        this.replyImage = null;
        this.replyImagePreview = null;
        const fileInput = document.querySelector('input[x-ref="adminFileInput"]');
        if (fileInput) fileInput.value = '';
    },

    async sendReply() {
        const value = this.draft.trim();
        if ((!value && !this.replyImage) || this.sending || !this.activeId) return;

        this.sending = true;

        try {
            let data;
            if (this.replyImage) {
                const formData = new FormData();
                if (value) formData.append('message', value);
                formData.append('image', this.replyImage);

                const res = await fetch(`/api/conversations/${this.activeId}/messages`, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
                    },
                    body: formData,
                });

                if (!res.ok) throw new Error('Failed to send message with image');
                data = await res.json();
            } else {
                data = await API.post(`/api/conversations/${this.activeId}/messages`, { message: value });
            }

            this.messages = data.messages ?? [];
            this.replaceConversation(data.conversation);
            this.draft = '';
            this.removeImage();
        } catch (exception) {
            this.notify('Balasan gagal terkirim.');
        } finally {
            this.sending = false;
        }
    },

    replaceConversation(updated) {
        if (!updated) return;

        const index = this.conversations.findIndex((conversation) => conversation.id === updated.id);
        if (index >= 0) this.conversations.splice(index, 1, updated);
    },

    isLow(confidence) {
        return confidence !== null && confidence < this.threshold;
    },

    notify(text) {
        this.toast = text;
        setTimeout(() => (this.toast = ''), 3200);
    },
}));

/* ============================================================
   PANEL ANALITIK (dipakai halaman pemilik)
   ============================================================ */

Alpine.data('analyticsPanel', () => ({
    loading: true,
    error: '',
    summary: null,
    exporting: false,
    progress: 0,
    trend: null,
    doughnut: null,
    bar: null,
    dari: (() => {
        const d = new Date();
        d.setDate(d.getDate() - 6);
        return d.toLocaleDateString('en-CA');
    })(),
    sampai: new Date().toLocaleDateString('en-CA'),

    async init() {
        await this.loadSummary();
    },

    async loadSummary() {
        this.loading = true;
        this.error = '';
        try {
            this.summary = await API.get(`/api/analytics/summary?dari=${this.dari}&sampai=${this.sampai}`);
        } catch (exception) {
            this.error = 'Gagal memuat data analitik.';
        } finally {
            this.loading = false;
        }

        // Render chart di nextTick setelah loading = false agar elemen canvas ter-render di DOM
        this.$nextTick(async () => {
            try {
                await this.renderCharts();
            } catch (err) {
                console.error('Gagal merender grafik analitik:', err);
            }
        });
    },

    setRange(preset) {
        const today = new Date();
        const formatDate = (d) => d.toLocaleDateString('en-CA');
        this.sampai = formatDate(today);
        if (preset === 'today') {
            this.dari = formatDate(today);
        } else if (preset === '7days') {
            const d = new Date();
            d.setDate(d.getDate() - 6);
            this.dari = formatDate(d);
        } else if (preset === '30days') {
            const d = new Date();
            d.setDate(d.getDate() - 29);
            this.dari = formatDate(d);
        } else if (preset === 'month') {
            const d = new Date(today.getFullYear(), today.getMonth(), 1);
            this.dari = formatDate(d);
        }
        this.loadSummary();
    },

    get kpi() {
        return this.summary?.kpi ?? {};
    },

    get intents() {
        return this.summary?.intents ?? [];
    },

    get kanal() {
        return this.summary?.kanal ?? [];
    },

    get rataResponse() {
        const ms = this.kpi.rata_response_ms;
        return ms === null || ms === undefined ? '—' : (ms / 1000).toFixed(1);
    },

    async renderCharts() {
        const { Chart } = await loadChart();

        // Hancurkan instance grafik sebelumnya bila ada untuk mencegah tumpang tindih
        if (this.trend) {
            this.trend.destroy();
            this.trend = null;
        }
        if (this.doughnut) {
            this.doughnut.destroy();
            this.doughnut = null;
        }
        if (this.bar) {
            this.bar.destroy();
            this.bar = null;
        }

        // Grafik tren harian
        if (this.$refs.trend) {
            const tren = this.summary?.tren ?? {};

            this.trend = new Chart(this.$refs.trend, {
                type: 'line',
                data: {
                    labels: tren.labels ?? [],
                    datasets: [
                        {
                            label: 'Dijawab Bot',
                            data: tren.dijawab_bot ?? [],
                            borderColor: CHART.brand,
                            backgroundColor: CHART.brandSoft,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 3,
                        },
                        {
                            label: 'Dieskalasi ke Admin',
                            data: tren.dieskalasi ?? [],
                            borderColor: CHART.warning,
                            backgroundColor: 'transparent',
                            borderDash: [5, 4],
                            tension: 0.4,
                            pointRadius: 3,
                        },
                    ],
                },
                options: {
                    ...baseChartOptions(),
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { labels: { color: CHART.label, usePointStyle: true } } },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: CHART.label } },
                        y: { beginAtZero: true, grid: { color: CHART.grid }, ticks: { color: CHART.label, precision: 0 } },
                    },
                },
            });
        }

        if (this.$refs.doughnut) {
            const intents = this.intents.slice(0, 5);
            const palette = [CHART.brand, CHART.accent, CHART.info, CHART.warning, CHART.danger];

            this.doughnut = new Chart(this.$refs.doughnut, {
                type: 'doughnut',
                data: {
                    labels: intents.map((row) => row.label),
                    datasets: [
                        {
                            data: intents.map((row) => row.jumlah),
                            backgroundColor: palette,
                            borderWidth: 0,
                        },
                    ],
                },
                options: {
                    ...baseChartOptions(),
                    cutout: '62%',
                    plugins: { legend: { position: 'bottom', labels: { color: CHART.label, usePointStyle: true } } },
                },
            });
        }

        if (this.$refs.bar) {
            this.bar = new Chart(this.$refs.bar, {
                type: 'bar',
                data: {
                    labels: this.kanal.map((row) => row.kanal),
                    datasets: [
                        {
                            label: 'Jumlah Percakapan',
                            data: this.kanal.map((row) => row.jumlah),
                            backgroundColor: CHART.brand,
                            borderRadius: 8,
                            maxBarThickness: 46,
                        },
                    ],
                },
                options: {
                    ...baseChartOptions(),
                    scales: {
                        x: { grid: { display: false }, ticks: { color: CHART.label } },
                        y: { beginAtZero: true, grid: { color: CHART.grid }, ticks: { color: CHART.label, precision: 0 } },
                    },
                },
            });
        }
    },

    async startExport() {
        if (this.exporting) return;

        this.exporting = true;
        this.progress = 0;

        // Ekspor sungguhan (unduh CSV ringkasan) + indikator progres.
        const tick = prefersReducedMotion() ? 100 : 6;

        const timer = setInterval(() => {
            this.progress = Math.min(this.progress + tick, 100);

            if (this.progress >= 100) {
                clearInterval(timer);
                this.downloadReport();
                setTimeout(() => (this.exporting = false), 1200);
            }
        }, 120);
    },

    /**
     * Berkas laporan dihasilkan di sisi server (Laravel), bukan di browser,
     * supaya angka yang diunduh identik dengan yang tampil di dashboard.
     */
    downloadReport() {
        window.location.href = `/api/analytics/export?dari=${this.dari}&sampai=${this.sampai}`;
    },

    openPrintPdf() {
        window.open(`/analitik/cetak-pdf?dari=${this.dari}&sampai=${this.sampai}&print=1`, '_blank');
    },
}));

/* ============================================================
   LAPORAN KASIR — Grafik Sayur Terlaris & Arus Kas
   ============================================================ */

Alpine.data('reportCharts', (sayurData = {}, arusKasData = {}) => ({
    mode: 'qty',
    sayurChart: null,
    cashflowChart: null,

    async init() {
        await this.renderCharts();
    },

    setMode(newMode) {
        this.mode = newMode;
        this.updateSayurChart();
    },

    async renderCharts() {
        const { Chart } = await loadChart();

        // 1. Grafik Donut Top 5 Sayur Terlaris (+ Sayur Lainnya)
        if (this.$refs.sayurChartRef && sayurData.labels && sayurData.labels.length > 0) {
            const colors = [
                '#008236', // brand green
                '#16a34a', // emerald
                '#84cc16', // lime
                '#0284c7', // sky
                '#f59e0b', // amber
                '#94a3b8', // slate/gray (lainnya)
            ];

            this.sayurChart = new Chart(this.$refs.sayurChartRef, {
                type: 'doughnut',
                data: {
                    labels: sayurData.labels,
                    datasets: [{
                        data: this.mode === 'qty' ? sayurData.qty : sayurData.omzet,
                        backgroundColor: colors.slice(0, sayurData.labels.length),
                        borderWidth: 2,
                        borderColor: '#ffffff',
                    }],
                },
                options: {
                    ...baseChartOptions(),
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: CHART.label,
                                font: { family: 'Plus Jakarta Sans', size: 11 },
                                usePointStyle: true,
                                padding: 10,
                            },
                        },
                        tooltip: {
                            callbacks: {
                                label: (context) => {
                                    const val = context.raw || 0;
                                    if (this.mode === 'qty') {
                                        return ` Terjual: ${val} item/pack`;
                                    }
                                    return ` Omzet: Rp${money(val)}`;
                                },
                            },
                        },
                    },
                },
            });
        }

        // 2. Grafik Bar Tren Arus Kas 7 Hari (Pemasukan vs Pengeluaran)
        if (this.$refs.cashflowChartRef && arusKasData.labels && arusKasData.labels.length > 0) {
            this.cashflowChart = new Chart(this.$refs.cashflowChartRef, {
                type: 'bar',
                data: {
                    labels: arusKasData.labels,
                    datasets: [
                        {
                            label: 'Pemasukan (Omzet)',
                            data: arusKasData.pemasukan,
                            backgroundColor: '#008236',
                            borderRadius: 6,
                        },
                        {
                            label: 'Pengeluaran Kas',
                            data: arusKasData.pengeluaran,
                            backgroundColor: '#e11d48',
                            borderRadius: 6,
                        },
                    ],
                },
                options: {
                    ...baseChartOptions(),
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: CHART.label, font: { size: 11 } } },
                        y: {
                            beginAtZero: true,
                            grid: { color: CHART.grid },
                            ticks: {
                                color: CHART.label,
                                font: { size: 11 },
                                callback: (v) => 'Rp' + (v >= 1000 ? (v / 1000).toFixed(0) + 'k' : v),
                            },
                        },
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: CHART.label,
                                font: { family: 'Plus Jakarta Sans', size: 11 },
                                usePointStyle: true,
                            },
                        },
                        tooltip: {
                            callbacks: {
                                label: (context) => ` ${context.dataset.label}: Rp${money(context.raw)}`,
                            },
                        },
                    },
                },
            });
        }
    },

    updateSayurChart() {
        if (!this.sayurChart) return;
        this.sayurChart.data.datasets[0].data = this.mode === 'qty' ? sayurData.qty : sayurData.omzet;
        this.sayurChart.update();
    },
}));

/* ============================================================
   LAYAR KASIR (POS) — keranjang belanja
   ============================================================ */

Alpine.data('pos', (produk = [], namaAwal = '', conversationId = null) => ({
    q: '',
    kategori: 'semua',
    cart: [],
    diskon: 0,
    dibayar: 0,
    metode: 'tunai',
    customerName: namaAwal || '',
    conversationId,
    catatan: '',

    get kategoriList() {
        return [...new Set(produk.map((p) => p.category))].sort();
    },

    get produkTersaring() {
        const kata = this.q.trim().toLowerCase();

        return produk.filter((p) => {
            const cocokKategori = this.kategori === 'semua' || p.category === this.kategori;
            const cocokKata = kata === ''
                || p.name.toLowerCase().includes(kata)
                || (p.sku ?? '').toLowerCase().includes(kata);

            return cocokKategori && cocokKata;
        });
    },

    get subtotal() {
        return this.cart.reduce((jumlah, item) => jumlah + item.price * (Number(item.qty) || 0), 0);
    },

    get total() {
        return Math.max(0, this.subtotal - (Number(this.diskon) || 0));
    },

    get kembalian() {
        return (Number(this.dibayar) || 0) - this.total;
    },

    init() {
        this.$watch('metode', (baru) => {
            if (baru === 'qris' || baru === 'transfer') {
                this.dibayar = this.total;
            }
        });
        this.$watch('cart', () => {
            if (this.metode === 'qris' || this.metode === 'transfer') {
                this.dibayar = this.total;
            }
        }, { deep: true });
    },

    tambah(p) {
        if (p.stock <= 0) return;

        const step = p.unit === 'gram' ? 100 : 1;
        const ada = this.cart.find((item) => item.id === p.id);

        if (ada) {
            if (Number(ada.qty) + step <= p.stock) ada.qty = Number(ada.qty) + step;
            return;
        }

        this.cart.push({ ...p, qty: step });
    },

    tambahQty(index) {
        const item = this.cart[index];
        if (!item) return;

        const step = item.unit === 'gram' ? 50 : 1;
        if (Number(item.qty) + step <= item.stock) {
            item.qty = Number(item.qty) + step;
        }
    },

    kurangi(index) {
        const item = this.cart[index];
        if (!item) return;

        const step = item.unit === 'gram' ? 50 : 1;
        const baru = Number(item.qty) - step;

        if (baru <= 0) {
            this.hapus(index);
            return;
        }

        item.qty = baru;
    },

    hapus(index) {
        this.cart.splice(index, 1);
    },

    kosongkan() {
        this.cart = [];
        this.diskon = 0;
        this.dibayar = 0;
    },

    rupiah(nilai) {
        return 'Rp' + new Intl.NumberFormat('id-ID').format(Math.round(Number(nilai) || 0));
    },

    angka(nilai) {
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(nilai) || 0);
    },
}));

/* Semua elemen [data-chat-launch] membuka widget chatbot */
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-chat-launch]')) {
        window.dispatchEvent(new CustomEvent('open-chat'));
    }
});

/* Store Keranjang Belanja Pelanggan (Terhubung ke Katalog Web & Chatbot) */
Alpine.store('cart', {
    items: [],
    open: false,
    customer_name: '',
    phone: '',
    shipping_type: 'kurir',
    courier_cost: 0,
    delivery_hours: '05.00 – 10.00 WIB',
    operational_hours: 'Senin – Sabtu : 07.00 – 17.00 WIB',
    shipping_address: '',
    payment_method: 'cod',
    note: '',
    submitting: false,
    error: '',
    success: false,
    wa_link: '',
    invoice_no: '',

    init() {
        try {
            const saved = localStorage.getItem('kebun_cart');
            if (saved) {
                this.items = JSON.parse(saved);
            }
        } catch (e) {}
    },

    save() {
        try {
            localStorage.setItem('kebun_cart', JSON.stringify(this.items));
        } catch (e) {}
    },

    get count() {
        return this.items.length;
    },

    get subtotal() {
        return this.items.reduce((sum, it) => sum + ((Number(it.price) || 0) * (Number(it.qty) || 0)), 0);
    },

    get ongkir() {
        return this.shipping_type === 'kurir' ? Number(this.courier_cost || 0) : 0;
    },

    get total() {
        return this.subtotal + this.ongkir;
    },

    getItem(productId) {
        return this.items.find(it => String(it.id) === String(productId));
    },

    getQty(productId) {
        const it = this.getItem(productId);
        return it ? Number(it.qty) : 0;
    },

    addItem(product, qty = 1) {
        const existing = this.getItem(product.id);
        const maxStock = Number(product.stock) || 999;
        if (existing) {
            existing.qty = Math.min(Number(existing.qty) + Number(qty), maxStock);
        } else {
            this.items.push({
                id: product.id,
                name: product.name,
                price: Number(product.price),
                unit: product.unit,
                stock: maxStock,
                image_url: product.image_url,
                qty: Math.min(Number(qty), maxStock),
            });
        }
        this.save();
    },

    updateQty(productId, newQty) {
        const it = this.getItem(productId);
        if (!it) return;
        const qty = Number(newQty);
        if (qty <= 0) {
            this.removeItem(productId);
        } else {
            it.qty = Math.min(qty, Number(it.stock) || 999);
            this.save();
        }
    },

    removeItem(productId) {
        this.items = this.items.filter(it => String(it.id) !== String(productId));
        this.save();
    },

    clear() {
        this.items = [];
        this.save();
    },

    toggle() {
        this.open = !this.open;
    },

    async checkout() {
        if (this.submitting) return;
        if (this.items.length === 0) {
            this.error = 'Keranjang belanja masih kosong.';
            return;
        }
        if (!this.customer_name.trim()) {
            this.error = 'Mohon isi nama lengkap penerima.';
            return;
        }
        if (!this.phone.trim()) {
            this.error = 'Mohon isi nomor telepon / WhatsApp.';
            return;
        }
        if (this.shipping_type === 'kurir' && !this.shipping_address.trim()) {
            this.error = 'Mohon isi alamat pengiriman di Surabaya.';
            return;
        }

        this.error = '';
        this.submitting = true;

        try {
            const token = chatSessionToken();
            const payload = {
                session_token: token,
                items: this.items.map(it => ({
                    product_id: Number(it.id),
                    quantity: Number(it.qty),
                })),
                customer_name: this.customer_name.trim(),
                phone: this.phone.trim(),
                shipping_type: this.shipping_type,
                shipping_address: this.shipping_type === 'pickup' ? 'Ambil Sendiri di Kebun Wonocolo' : this.shipping_address.trim(),
                payment_method: this.payment_method,
                note: this.note.trim() || null,
            };

            const response = await fetch('/api/chat/order', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Gagal memproses pesanan.');
            }

            // Sukses: kosongkan keranjang dan tampilkan panel konfirmasi di drawer.
            this.wa_link = data.wa_link || '';
            this.invoice_no = data.order?.invoice_no || '';
            this.success = true;

            this.clear();

            // Buka WhatsApp toko agar pelanggan cukup menekan "Kirim".
            // Dibuka di tab baru supaya halaman pesanan tidak hilang.
            if (this.wa_link) {
                window.open(this.wa_link, '_blank', 'noopener');
            }

            // Beri tahu widget chatbot bahwa ada pesanan baru pada sesi yang
            // sama, agar riwayat CSAI langsung sinkron tanpa reload halaman.
            window.dispatchEvent(new CustomEvent('ks-chat-refresh'));
        } catch (e) {
            this.error = e.message || 'Terjadi kesalahan saat memproses pesanan.';
        } finally {
            this.submitting = false;
        }
    },

    resetSuccess() {
        this.success = false;
        this.wa_link = '';
        this.invoice_no = '';
    }
});

/* ============================================================
   KELOLA PESANAN — tabel edit langsung (spreadsheet)
   ============================================================ */

Alpine.data('orderRow', (row) => ({
    id: row.id,
    invoice: row.invoice_no,
    waktu: row.waktu,
    customer_name: row.customer_name || '',
    phone: row.phone || '',
    shipping_type: row.shipping_type === 'pickup' ? 'pickup' : 'kurir',
    shipping_address: row.shipping_address || '',
    shipping_cost: Number(row.shipping_cost) || 0,
    discount: Number(row.discount) || 0,
    payment_method: row.payment_method || 'tunai',
    status: row.status,
    note: row.note || '',
    items: (row.items || []).map((item, index) => ({
        key: item.key || `i${index}`,
        id: item.id || null,
        product_id: item.product_id ? Number(item.product_id) : 0,
        product_name: item.product_name || '',
        unit: item.unit || 'gram',
        price: Number(item.price) || 0,
        qty: Number(item.qty) || 0,
    })),
    products: window.ksOrderProducts || [],
    saving: false,
    dirty: false,
    editing: false,
    state: '',
    error: '',
    seq: 0,
    original: null,

    init() {
        this.original = this.snapshot();
    },

    get subtotal() {
        const jumlah = this.items.reduce(
            (total, item) => total + (Number(item.price) || 0) * (Number(item.qty) || 0),
            0,
        );

        return Math.round(jumlah * 100) / 100;
    },

    get total() {
        const ongkir = this.shipping_type === 'pickup' ? 0 : (Number(this.shipping_cost) || 0);
        const total = this.subtotal + ongkir - (Number(this.discount) || 0);

        return Math.max(0, Math.round(total * 100) / 100);
    },

    get totalLabel() {
        return 'Rp' + this.total.toLocaleString('id-ID', { maximumFractionDigits: 0 });
    },

    /** Label tahap 3 mengikuti metode pemenuhan pesanan. */
    get shippedLabel() {
        return this.shipping_type === 'pickup' ? 'Siap Diambil di Kebun' : 'Sedang Dikirim';
    },

    /** Indikator posisi alur 4 tahap untuk baris ini. */
    get stageLabel() {
        const tahap = {
            menunggu_konfirmasi: 1,
            menunggu_pembayaran: 1,
            dikonfirmasi: 2,
            dikirim: 3,
            dibayar: 4,
        }[this.status];

        if (!tahap) {
            return 'Dibatalkan';
        }

        const alur = this.shipping_type === 'pickup' ? 'Ambil Sendiri' : 'Kurir';

        return `Tahap ${tahap}/4 · Alur ${alur}`;
    },

    /**
     * Enter di kolom mana pun dalam baris = simpan baris.
     * Tombol & link tetap menjalankan aksinya sendiri.
     */
    onRowEnter(event) {
        const el = event.target;
        const tag = (el.tagName || '').toLowerCase();

        if (tag === 'button' || tag === 'a') {
            return;
        }

        if (tag === 'input' && el.type === 'checkbox') {
            return;
        }

        event.preventDefault();

        if (!this.dirty || this.saving) {
            return;
        }

        if (tag === 'select') {
            // Tunggu x-model memperbarui nilai sebelum data dikirim.
            window.setTimeout(() => this.save(), 0);
            return;
        }

        this.save();
    },

    touch() {
        this.dirty = true;
        this.state = '';
        this.error = '';
    },

    /** Salinan kondisi baris saat ini, dipakai untuk "Batal edit". */
    snapshot() {
        return {
            customer_name: this.customer_name,
            phone: this.phone,
            shipping_type: this.shipping_type,
            shipping_address: this.shipping_address,
            shipping_cost: Number(this.shipping_cost) || 0,
            discount: Number(this.discount) || 0,
            payment_method: this.payment_method,
            status: this.status,
            note: this.note,
            items: this.items.map((item) => ({ ...item })),
        };
    },

    /** Kembalikan seluruh isi baris ke kondisi terakhir tersimpan. */
    resetEdit() {
        if (!this.original) return;

        const asal = this.original;

        this.customer_name = asal.customer_name;
        this.phone = asal.phone;
        this.shipping_type = asal.shipping_type;
        this.shipping_address = asal.shipping_address;
        this.shipping_cost = asal.shipping_cost;
        this.discount = asal.discount;
        this.payment_method = asal.payment_method;
        this.status = asal.status;
        this.note = asal.note;
        this.items = asal.items.map((item) => ({ ...item }));

        this.dirty = false;
        this.state = '';
        this.error = '';
    },

    addItem() {
        this.seq += 1;

        this.items.push({
            key: `new-${this.seq}`,
            id: null,
            product_id: 0,
            product_name: '',
            unit: 'gram',
            price: 0,
            qty: 100,
        });

        this.touch();
    },

    removeItem(index) {
        this.items.splice(index, 1);
        this.touch();
    },

    pickProduct(item) {
        const produk = this.products.find((p) => Number(p.id) === Number(item.product_id));
        const unitLama = item.unit;

        if (produk) {
            item.product_name = produk.name;
            item.unit = produk.unit;
            item.price = Number(produk.price) || 0;

            // Ganti satuan (gram <-> pack) = jumlah default ikut menyesuaikan,
            // supaya tidak ada "100 pack" atau "1 gram".
            if (unitLama !== produk.unit) {
                item.qty = produk.unit === 'gram' ? 100 : 1;
            }
        } else {
            item.product_name = '';
            item.unit = 'gram';
            item.price = 0;
        }

        this.touch();
    },

    async save() {
        if (this.saving) return;

        const nama = this.customer_name.trim();

        if (nama === '') {
            this.state = 'error';
            this.error = 'Nama pelanggan wajib diisi.';
            return;
        }

        const items = this.items.filter((item) => item.product_id && Number(item.qty) > 0);

        if (items.length === 0) {
            this.state = 'error';
            this.error = 'Isi minimal satu sayur dengan jumlah lebih dari 0.';
            return;
        }

        this.saving = true;
        this.state = '';
        this.error = '';

        try {
            const data = await API.request('PATCH', `/kasir/kelola-pesanan/${this.id}`, {
                customer_name: nama,
                phone: this.phone.trim() || null,
                shipping_type: this.shipping_type,
                shipping_address: this.shipping_address.trim() || null,
                shipping_cost: Number(this.shipping_cost) || 0,
                discount: Number(this.discount) || 0,
                payment_method: this.payment_method,
                status: this.status,
                note: this.note?.trim() || null,
                items: items.map((item) => ({
                    id: item.id || null,
                    product_id: Number(item.product_id),
                    qty: Number(item.qty),
                })),
            });

            if (data.order) {
                this.items = data.order.items.map((item) => ({
                    key: `i${item.id}`,
                    id: item.id,
                    product_id: item.product_id ? Number(item.product_id) : 0,
                    product_name: item.product_name,
                    unit: item.unit,
                    price: Number(item.price) || 0,
                    qty: Number(item.qty) || 0,
                }));
                this.shipping_cost = Number(data.order.shipping_cost) || 0;
                this.discount = Number(data.order.discount) || 0;
                this.status = data.order.status;
            }

            this.dirty = false;
            this.original = this.snapshot();
            this.state = 'saved';

            window.setTimeout(() => {
                if (this.state === 'saved') this.state = '';
            }, 2500);
        } catch (exception) {
            const errors = exception.payload?.errors;
            const pesan = errors ? Object.values(errors).flat()[0] : null;

            this.state = 'error';
            this.error = pesan || 'Gagal menyimpan pesanan. Coba lagi.';
        } finally {
            this.saving = false;
        }
    },
}));

/* Pilihan baris + hapus massal di halaman Kelola Pesanan. */
Alpine.store('orderManage', {
    selected: [],
    deleting: false,

    isSelected(id) {
        return this.selected.includes(id);
    },

    toggle(id) {
        if (this.isSelected(id)) {
            this.selected = this.selected.filter((item) => item !== id);
        } else {
            this.selected = [...this.selected, id];
        }
    },

    toggleAll(checked, ids) {
        this.selected = checked ? [...ids] : [];
    },

    allSelected(ids) {
        return ids.length > 0 && ids.every((id) => this.selected.includes(id));
    },

    clear() {
        this.selected = [];
    },

    async destroySelected() {
        if (this.selected.length === 0 || this.deleting) return;

        const jumlah = this.selected.length;

        const lanjut = window.confirm(
            `Hapus ${jumlah} pesanan terpilih?\n\n` +
            'Stok sayur akan dikembalikan dan pesanan hilang dari daftar & laporan. ' +
            'Data tetap tersimpan sebagai arsip.',
        );

        if (!lanjut) return;

        this.deleting = true;

        try {
            await API.request('DELETE', '/kasir/kelola-pesanan', { ids: this.selected });
            window.location.reload();
        } catch (exception) {
            this.deleting = false;
            window.alert('Gagal menghapus pesanan. Coba lagi.');
        }
    },
});

Alpine.start();
