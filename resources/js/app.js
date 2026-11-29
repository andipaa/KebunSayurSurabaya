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
 * Token CSRF dari <meta name="csrf-token">.
 * Diperlukan karena endpoint admin memakai middleware `web` (sesi + CSRF),
 * sehingga dashboard tidak butuh token Sanctum terpisah.
 */
const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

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
            throw new Error(`HTTP ${response.status}`);
        }

        return response.status === 204 ? null : response.json();
    },
    get: (url) => API.request('GET', url),
    post: (url, body = {}) => API.request('POST', url, body),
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
   badge sidebar, dan filter pencarian.

   Nilai awalnya dirender server (agar tampilan pertama sudah benar
   tanpa kedip), lalu diperbarui oleh polling kotak masuk. Tanpa
   store ini, lonceng di topbar hanya akurat saat halaman di-refresh.
   ============================================================ */

Alpine.store('queue', {
    items: [],
    count: 0,
    ordersCount: 0,
    query: '',

    seed(payload) {
        this.items = payload?.items ?? [];
        this.count = Number(payload?.count) || 0;
        this.ordersCount = Number(payload?.orders_count) || 0;
    },

    /**
     * @param {number} count  jumlah percakapan berstatus menunggu_admin (seluruhnya)
     * @param {Array}  rows   daftar percakapan dari API (untuk 3 item pertama)
     * @param {number} ordersCount jumlah pesanan baru/menunggu konfirmasi
     */
    set(count, rows, ordersCount = 0) {
        this.count = Number(count) || 0;
        if (ordersCount !== undefined && ordersCount !== null) {
            this.ordersCount = Number(ordersCount) || 0;
        }

        this.items = (rows ?? [])
            .filter((conversation) => conversation.status === 'menunggu_admin')
            .slice(0, 3)
            .map((conversation) => ({
                id: conversation.id,
                name: conversation.customer?.name ?? 'Pelanggan',
                intent: conversation.last_intent,
                confidence: conversation.last_confidence,
            }));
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

        this.$watch('open', (isOpen) => {
            if (isOpen) {
                this.loadHistory();
                this.startPolling();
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
            const list = (data.messages ?? []).filter((message) => message.id > this.lastId);

            if (list.length === 0) return;

            list.forEach((message) => {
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
            this.syncStatus(data.conversation);
            this.scrollToEnd();
        } catch (exception) {
            /* diamkan: polling tidak boleh mengganggu pengguna */
        }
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

    async init() {
        await this.loadConversations();
        this.startPolling();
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

    get threshold() {
        return 0.7;
    },

    /** Bagikan antrean ke store global agar lonceng topbar & badge sidebar ikut hidup. */
    syncQueue(data) {
        this.$store.queue.set(data.meta?.menunggu_admin ?? 0, data.data ?? [], data.meta?.orders_active ?? 0);
    },

    async loadConversations() {
        try {
            const data = await API.get('/api/conversations');
            this.conversations = data.data ?? [];
            this.meta = data.meta ?? {};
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
            this.syncQueue(data);
        } catch (exception) {
            /* abaikan */
        }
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

            // Sukses: kosongkan keranjang, tutup drawer, dan buka chatbot
            this.clear();
            this.open = false;

            window.dispatchEvent(new CustomEvent('open-chat'));
        } catch (e) {
            this.error = e.message || 'Terjadi kesalahan saat memproses pesanan.';
        } finally {
            this.submitting = false;
        }
    }
});

Alpine.start();
