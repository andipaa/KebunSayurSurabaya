@extends('layouts.admin')

@section('title', 'Kotak Masuk Customer Service')

@section('content')
    <div class="mx-auto max-w-7xl space-y-6" x-data="inbox">

        {{-- Judul --}}
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Kotak Masuk Customer Service</h1>
                <p class="mt-1 max-w-2xl text-sm text-brand-900/70">
                    Halaman ini murni untuk bekerja: semua percakapan di bawah dibaca langsung dari database,
                    lengkap dengan intent dan confidence dari Asisten AI.
                    @if (auth()->user()?->isPemilik())
                        Ringkasan performa dan tren 7 hari ada di halaman <span class="font-semibold">Analitik</span>.
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="chip">
                    <span class="size-1.5 rounded-full bg-accent-500 motion-safe:animate-pulse"></span>
                    Asisten AI aktif
                </span>
                <span class="chip">Ambang eskalasi: confidence &lt; 0,70</span>
            </div>
        </div>

        <div>
            {{-- KOTAK MASUK --}}
            <section aria-label="Daftar percakapan">
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between gap-3 border-b border-brand-100 px-4 py-3">
                        <h2 class="font-bold text-brand-950">Percakapan Terbaru</h2>
                        <span class="text-xs text-brand-900/70" role="status">
                            <span x-show="loading">Memuat…</span>
                            <span x-show="!loading" x-cloak x-text="visible.length + ' percakapan'"></span>
                        </span>
                    </div>

                    {{-- Toolbar pilih & hapus banyak --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-brand-100 bg-brand-50/40 px-4 py-2">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-[11px] font-semibold text-brand-900/80">
                            <input type="checkbox"
                                   class="size-4 cursor-pointer rounded border-brand-300 text-brand-700 focus:ring-brand-500"
                                   :checked="allVisibleSelected"
                                   :disabled="visible.length === 0"
                                   @change="toggleSelectAll($event.target.checked)">
                            <span>Pilih semua</span>
                            <span x-show="selected.length > 0" x-cloak class="font-bold text-brand-800" x-text="`(${selected.length} dipilih)`"></span>
                        </label>

                        <button type="button" @click="deleteSelected()"
                                x-show="selected.length > 0" x-cloak
                                :disabled="deleting"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-danger/30 bg-white px-2.5 py-1.5 text-[11px] font-bold text-danger transition-colors hover:bg-danger/10 disabled:opacity-50">
                            <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M3 6h18" /><path d="M8 6V4h8v2" /><path d="M19 6l-1 14H6L5 6" /><path d="M10 11v6" /><path d="M14 11v6" />
                            </svg>
                            <span x-text="deleting ? 'Menghapus…' : `Hapus Terpilih (${selected.length})`"></span>
                        </button>
                    </div>

                    <div class="grid lg:grid-cols-[minmax(0,260px)_1fr]">
                        {{-- Daftar percakapan --}}
                        <ul class="divide-y divide-brand-100 border-b border-brand-100 lg:border-b-0 lg:border-r" aria-label="Daftar percakapan">
                            <template x-if="loading">
                                <li role="status" class="space-y-3 p-4">
                                    <span class="sr-only">Memuat daftar percakapan</span>
                                    <template x-for="n in 4" :key="n">
                                        <div class="space-y-2">
                                            <div class="skeleton h-3 w-1/2"></div>
                                            <div class="skeleton h-3 w-3/4"></div>
                                        </div>
                                    </template>
                                </li>
                            </template>

                            <template x-if="!loading && visible.length === 0">
                                <li class="p-6 text-center text-sm text-brand-900/70">
                                    <span x-show="($store.queue.query ?? '').trim() !== ''" x-cloak>
                                        Tidak ada percakapan yang cocok dengan pencarian itu.
                                    </span>
                                    <span x-show="($store.queue.query ?? '').trim() === ''" x-cloak>
                                        Belum ada percakapan. Coba kirim pesan lewat widget chatbot di halaman publik.
                                    </span>
                                </li>
                            </template>

                            <template x-if="!loading && visible.length > 0">
                                <li>
                                    <template x-for="c in visible" :key="c.id">
                                        <div class="flex items-start gap-2 py-3 pl-3 pr-4 transition-colors duration-150"
                                             :class="activeId === c.id ? 'bg-brand-50' : 'hover:bg-brand-50/60'">
                                            <label class="mt-2 grid size-5 shrink-0 cursor-pointer place-items-center" @click.stop>
                                                <input type="checkbox"
                                                       class="size-4 cursor-pointer rounded border-brand-300 text-brand-700 focus:ring-brand-500"
                                                       :checked="selected.includes(c.id)"
                                                       @change="toggleSelect(c.id)"
                                                       :aria-label="'Pilih percakapan ' + (c.customer.name || 'pelanggan')">
                                            </label>
                                            <button type="button" @click="select(c.id)"
                                                    class="flex w-full min-w-0 items-start gap-3 text-left">
                                                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-100 text-sm font-bold text-brand-950"
                                                      x-text="(c.customer.name || 'P').charAt(0)"></span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="flex items-center justify-between gap-2">
                                                        <span class="truncate text-sm font-semibold text-brand-950" x-text="c.customer.name"></span>
                                                        <span class="shrink-0 text-[11px] text-brand-900/60" x-text="c.time"></span>
                                                    </span>
                                                    <span class="mt-0.5 block truncate text-xs text-brand-900/70" x-text="c.last_intent || '—'"></span>
                                                    <span class="mt-1.5 inline-flex flex-wrap items-center gap-1.5">
                                                        <span class="chip !py-0.5 !text-[11px] inline-flex items-center gap-1">
                                                            <svg x-show="c.status === 'bot'" viewBox="0 0 24 24" class="size-3" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                                <rect x="3.5" y="7" width="17" height="12" rx="3.5" /><path d="M12 7V3.5" />
                                                            </svg>
                                                            <svg x-show="c.status === 'menunggu_admin'" viewBox="0 0 24 24" class="size-3 text-warning" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                                <path d="M18 8a6 6 0 1 0-12 0c0 7-3 8-3 8h18s-3-1-3-8" /><path d="M13.7 21a2 2 0 0 1-3.4 0" />
                                                            </svg>
                                                            <svg x-show="c.status === 'ditangani'" viewBox="0 0 24 24" class="size-3 text-brand-700" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" />
                                                            </svg>
                                                            <svg x-show="c.status === 'selesai'" viewBox="0 0 24 24" class="size-3 text-success" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                                <path d="m5 13 4 4L19 7" />
                                                            </svg>
                                                            <span x-text="c.status_label"></span>
                                                        </span>
                                                        <span x-show="c.last_confidence !== null" class="text-[11px] font-semibold"
                                                              :class="isLow(c.last_confidence) ? 'text-warning' : 'text-success'"
                                                              x-text="'conf ' + (c.last_confidence ?? 0).toFixed(2)"></span>
                                                    </span>
                                                </span>
                                            </button>
                                        </div>
                                    </template>
                                </li>
                            </template>
                        </ul>

                        {{-- Ruang percakapan --}}
                        <div class="grid xl:grid-cols-[1fr_minmax(0,220px)]">
                            <div class="flex flex-col">
                                <template x-if="loading">
                                    <div role="status" class="flex-1 space-y-3 p-4">
                                        <span class="sr-only">Memuat riwayat percakapan</span>
                                        <div class="skeleton h-8 w-2/3"></div>
                                        <div class="skeleton ml-auto h-8 w-1/2"></div>
                                        <div class="skeleton h-8 w-3/5"></div>
                                    </div>
                                </template>

                                <template x-if="!loading && active">
                                    <div class="flex flex-col">
                                        <div class="border-b border-brand-100 px-4 py-3">
                                            <p class="text-sm font-bold text-brand-950" x-text="active.customer.name"></p>
                                            <p class="text-xs text-brand-900/70">
                                                <span x-text="active.channel"></span> ·
                                                <span x-text="active.message_count + ' pesan'"></span>
                                            </p>
                                        </div>

                                        {{-- role=log = live region untuk pesan baru --}}
                                        <div role="log" aria-live="polite" aria-relevant="additions text"
                                             class="max-h-80 min-h-56 space-y-3 overflow-y-auto bg-brand-50/50 p-4">
                                            <template x-for="(m, idx) in messages" :key="m.id ?? idx">
                                                <div>
                                                    {{-- Pesan Pelanggan (POV Admin: di KIRI) --}}
                                                    <template x-if="m.sender === 'customer'">
                                                        <div class="w-fit max-w-[80%] motion-safe:animate-[var(--animate-message-in)]">
                                                            <div class="space-y-2 rounded-2xl rounded-bl-sm border border-brand-200/60 bg-white px-3.5 py-2.5 text-sm text-brand-950 shadow-xs">
                                                                <template x-if="m.meta && m.meta.image">
                                                                    <div class="overflow-hidden rounded-xl border border-brand-200 bg-brand-50 p-2 text-center">
                                                                        <a :href="m.meta.image" target="_blank" rel="noopener noreferrer" class="group block">
                                                                            <img :src="m.meta.image" alt="Lampiran Pelanggan" class="max-h-56 rounded-lg object-contain transition-transform group-hover:scale-105">
                                                                        </a>
                                                                        <div class="mt-2 flex items-center justify-center gap-2 border-t border-brand-100 pt-1.5 text-[11px]">
                                                                            <a :href="m.meta.image" target="_blank" rel="noopener noreferrer" class="font-semibold text-brand-700 hover:underline">
                                                                                Lihat Penuh ↗
                                                                            </a>
                                                                            <span class="text-brand-300">·</span>
                                                                            <a :href="'/unduh-berkas?path=' + encodeURIComponent(m.meta.image)" class="font-semibold text-emerald-700 hover:underline flex items-center gap-1">
                                                                                <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2">
                                                                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                                                    <polyline points="7 10 12 15 17 10"></polyline>
                                                                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                                                                </svg>
                                                                                Unduh
                                                                            </a>
                                                                        </div>
                                                                    </div>
                                                                </template>
                                                                <p class="whitespace-pre-line" x-text="m.body"></p>
                                                            </div>
                                                            <p class="mt-0.5 text-[10px] text-brand-900/50">
                                                                <span x-text="active.customer.name || 'Pelanggan'"></span> · <span x-text="m.time"></span>
                                                            </p>
                                                        </div>
                                                    </template>

                                                    {{-- Pesan Bot AI (POV Admin: di KIRI) --}}
                                                    <template x-if="m.sender === 'bot'">
                                                        <div class="w-fit max-w-[80%] motion-safe:animate-[var(--animate-message-in)]">
                                                            <div class="space-y-2 rounded-2xl rounded-bl-sm bg-brand-100/70 px-3.5 py-2.5 text-sm text-brand-950 shadow-xs">
                                                                <p class="whitespace-pre-line" x-text="m.body"></p>
                                                                <template x-if="m.meta && m.meta.image">
                                                                    <div class="overflow-hidden rounded-xl border border-brand-200 bg-white p-2 text-center">
                                                                        <img :src="m.meta.image" alt="Lampiran Bot" class="max-h-48 rounded-lg object-contain">
                                                                        <div class="mt-1.5 flex items-center justify-center gap-2 border-t border-brand-100 pt-1 text-[11px]">
                                                                            <a :href="m.meta.image" target="_blank" rel="noopener noreferrer" class="font-semibold text-brand-700 hover:underline">Lihat Penuh ↗</a>
                                                                            <span class="text-brand-300">·</span>
                                                                            <a :href="'/unduh-berkas?path=' + encodeURIComponent(m.meta.image)" class="font-semibold text-emerald-700 hover:underline">Unduh ⬇</a>
                                                                        </div>
                                                                    </div>
                                                                </template>
                                                            </div>
                                                            <p class="mt-0.5 text-[10px] text-brand-900/60">
                                                                Asisten AI · <span x-text="m.time"></span>
                                                                <span x-show="m.intent" x-text="' · ' + m.intent"></span>
                                                            </p>
                                                        </div>
                                                    </template>

                                                    {{-- Balasan Admin CS (POV Admin: di KANAN) --}}
                                                    <template x-if="m.sender === 'admin'">
                                                        <div class="ml-auto w-fit max-w-[80%] motion-safe:animate-[var(--animate-message-in)]">
                                                            <div class="space-y-2 rounded-2xl rounded-br-sm bg-brand-700 px-3.5 py-2.5 text-sm text-white shadow-sm">
                                                                <template x-if="m.meta && m.meta.image">
                                                                    <div class="overflow-hidden rounded-xl border border-brand-500 bg-white/10 p-2 text-center">
                                                                        <a :href="m.meta.image" target="_blank" rel="noopener noreferrer" class="block">
                                                                            <img :src="m.meta.image" alt="Lampiran Terkirim" class="max-h-56 rounded-lg object-contain">
                                                                        </a>
                                                                        <div class="mt-1.5 flex items-center justify-center gap-2 border-t border-brand-500/50 pt-1 text-[11px]">
                                                                            <a :href="m.meta.image" target="_blank" rel="noopener noreferrer" class="font-semibold text-brand-100 hover:underline">Lihat Penuh ↗</a>
                                                                            <span class="text-brand-300">·</span>
                                                                            <a :href="'/unduh-berkas?path=' + encodeURIComponent(m.meta.image)" class="font-semibold text-white hover:underline">Unduh ⬇</a>
                                                                        </div>
                                                                    </div>
                                                                </template>
                                                                <p class="whitespace-pre-line" x-text="m.body"></p>
                                                            </div>
                                                            <p class="mt-0.5 text-right text-[10px] text-brand-900/50">
                                                                Anda · <span x-text="m.time"></span>
                                                            </p>
                                                        </div>
                                                    </template>

                                                    {{-- Catatan sistem (di TENGAH) --}}
                                                    <template x-if="m.sender === 'system'">
                                                        <div class="my-2 flex justify-center motion-safe:animate-[var(--animate-message-in)]">
                                                            <div class="inline-flex max-w-[90%] items-center gap-2 rounded-full border border-amber-200 bg-amber-50 px-3.5 py-1 text-center shadow-2xs">
                                                                <span class="text-[10px]">ℹ</span>
                                                                <p class="text-[11px] font-semibold text-amber-900" x-text="m.body"></p>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>

                                        {{-- Staf (Admin/Kasir/Pemilik) membalas ke pelanggan --}}
                                        <div class="border-t border-brand-100 bg-white p-3">
                                            {{-- Pratinjau gambar yang akan dikirim staf --}}
                                            <template x-if="replyImagePreview">
                                                <div class="mb-2 flex items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 p-2 w-fit">
                                                    <img :src="replyImagePreview" alt="Lampiran" class="h-16 w-16 rounded-lg object-cover">
                                                    <div class="space-y-1">
                                                        <span class="block text-xs font-semibold text-brand-900">Foto siap dikirim</span>
                                                        <button type="button" @click="removeImage()"
                                                                class="rounded bg-danger/10 px-2 py-0.5 text-[11px] font-bold text-danger hover:bg-danger/20">
                                                            Hapus ✕
                                                        </button>
                                                    </div>
                                                </div>
                                            </template>

                                            <form @submit.prevent="sendReply()" class="flex items-end gap-2">
                                                <input type="file" x-ref="adminFileInput" @change="onSelectImage($event)"
                                                       accept="image/jpeg,image/png,image/jpg,image/webp" class="hidden">
                                                <button type="button" @click="$refs.adminFileInput.click()"
                                                        :disabled="sending"
                                                        class="rounded-xl border border-brand-200 bg-brand-50 p-2.5 text-brand-900 transition-colors hover:bg-brand-100 disabled:opacity-50"
                                                        title="Lampirkan Gambar/Foto (QRIS/Struk/Sayur)">
                                                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2">
                                                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                                        <polyline points="21 15 16 10 5 21"></polyline>
                                                    </svg>
                                                </button>

                                                <label for="admin-reply" class="sr-only">Balas pesan</label>
                                                <textarea id="admin-reply" x-model="draft" rows="1"
                                                          @keydown.enter.prevent="sendReply()"
                                                          placeholder="Tulis balasan… (Enter untuk kirim)"
                                                          class="field-sizing-content max-h-28 flex-1 resize-none rounded-xl border border-brand-200 bg-brand-50 px-3 py-2.5 text-sm placeholder:text-brand-900/50 focus:border-brand-500 focus:bg-white focus:outline-none"></textarea>
                                                <button type="submit" class="btn-primary !px-3 !py-2.5"
                                                        x-bind:disabled="sending || (draft.trim() === '' && !replyImage)" aria-label="Kirim balasan">
                                                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                        <path d="M4 12 20 4l-4 16-4-6-8-2Z" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            {{-- Panel detail: intent & confidence (hanya untuk admin) --}}
                            <aside class="border-t border-brand-100 p-4 xl:border-l xl:border-t-0" aria-label="Detail percakapan">
                                <template x-if="loading">
                                    <div role="status" class="space-y-3">
                                        <span class="sr-only">Memuat detail</span>
                                        <div class="skeleton h-3 w-1/2"></div>
                                        <div class="skeleton h-3 w-3/4"></div>
                                        <div class="skeleton h-9 w-full"></div>
                                    </div>
                                </template>

                                <template x-if="!loading && active">
                                    <div class="space-y-4">
                                        <div>
                                            <p class="text-xs font-semibold text-brand-900/70">Pelanggan</p>
                                            <p class="text-sm font-bold text-brand-950" x-text="active.customer.name"></p>
                                            <p class="text-xs text-brand-900/70" x-text="'via ' + active.channel"></p>
                                            <p class="text-xs text-brand-900/70" x-show="active.customer.phone" x-text="active.customer.phone"></p>
                                        </div>

                                        <div>
                                            <p class="text-xs font-semibold text-brand-900/70">Status</p>
                                            <span class="chip mt-1 inline-flex items-center gap-1.5">
                                                <svg x-show="active.status === 'bot'" viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <rect x="3.5" y="7" width="17" height="12" rx="3.5" /><path d="M12 7V3.5" />
                                                </svg>
                                                <svg x-show="active.status === 'menunggu_admin'" viewBox="0 0 24 24" class="size-3.5 text-warning" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path d="M18 8a6 6 0 1 0-12 0c0 7-3 8-3 8h18s-3-1-3-8" /><path d="M13.7 21a2 2 0 0 1-3.4 0" />
                                                </svg>
                                                <svg x-show="active.status === 'ditangani'" viewBox="0 0 24 24" class="size-3.5 text-brand-700" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" />
                                                </svg>
                                                <svg x-show="active.status === 'selesai'" viewBox="0 0 24 24" class="size-3.5 text-success" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path d="m5 13 4 4L19 7" />
                                                </svg>
                                                <span x-text="active.status_label"></span>
                                            </span>
                                            <p class="mt-1 text-xs text-brand-900/70" x-show="active.assigned_admin" x-text="'Ditangani: ' + (active.assigned_admin ?? '')"></p>
                                        </div>

                                        <div>
                                            <p class="text-xs font-semibold text-brand-900/70">Intent terdeteksi</p>
                                            <p class="text-sm font-semibold text-brand-950" x-text="active.last_intent || '—'"></p>
                                        </div>

                                        <div>
                                            <p class="text-xs font-semibold text-brand-900/70">Confidence score</p>
                                            <template x-if="active.last_confidence !== null">
                                                <div>
                                                    <div class="mt-1 flex items-center gap-2">
                                                        <p class="text-sm font-extrabold"
                                                           :class="isLow(active.last_confidence) ? 'text-warning' : 'text-success'"
                                                           x-text="active.last_confidence.toFixed(2)"></p>
                                                        <span class="text-[11px] font-medium"
                                                              :class="isLow(active.last_confidence) ? 'text-warning' : 'text-success'"
                                                              x-text="isLow(active.last_confidence) ? 'di bawah ambang 0,70' : 'di atas ambang 0,70'"></span>
                                                    </div>
                                                    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-brand-100">
                                                        <div class="h-full rounded-full transition-[width] duration-300 ease-[var(--ease-productive)]"
                                                             :class="isLow(active.last_confidence) ? 'bg-warning' : 'bg-success'"
                                                             :style="'width:' + Math.round(active.last_confidence * 100) + '%'"></div>
                                                    </div>
                                                </div>
                                            </template>
                                            <p class="mt-1 text-xs text-brand-900/70" x-show="active.last_confidence === null">Belum ada balasan Asisten.</p>
                                        </div>

                                        <div class="space-y-2">
                                            <button type="button" @click="takeover()"
                                                    x-bind:disabled="active.status === 'ditangani' || active.status === 'selesai'"
                                                    class="btn-primary w-full">
                                                <span x-text="active.status === 'ditangani' ? 'Sudah Ditangani' : 'Ambil Alih Percakapan'"></span>
                                            </button>

                                            @if (auth()->user()?->isKasir() || auth()->user()?->isPemilik())
                                                {{-- Menautkan chat ke transaksi: kasir tidak perlu mengetik ulang nama. --}}
                                                <a :href="'/kasir?conversation=' + active.id" class="btn-ghost w-full">Buat Pesanan</a>
                                            @endif

                                            {{-- Tanpa ini, percakapan di antrean tidak punya jalan keluar selain diambil alih. --}}
                                            <button type="button" @click="closeConversation()"
                                                    x-show="active.status === 'menunggu_admin' || active.status === 'ditangani'"
                                                    x-cloak
                                                    class="w-full rounded-xl border border-brand-200 px-3 py-2.5 text-sm font-semibold text-brand-900 transition-colors duration-150 hover:bg-brand-50">
                                                Tandai Selesai
                                            </button>

                                            {{-- Hapus permanen: riwayat chat dibersihkan, data pesanan tetap aman. --}}
                                            <button type="button" @click="deleteConversation()"
                                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-danger/30 px-3 py-2.5 text-sm font-semibold text-danger transition-colors duration-150 hover:bg-danger/10">
                                                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path d="M3 6h18" /><path d="M8 6V4h8v2" /><path d="M19 6l-1 14H6L5 6" /><path d="M10 11v6" /><path d="M14 11v6" />
                                                </svg>
                                                Hapus Percakapan
                                            </button>
                                        </div>
                                        <p class="text-[11px] leading-relaxed text-brand-900/60">
                                            Confidence ditampilkan hanya di panel admin — tidak pernah dikirim ke pelanggan.
                                        </p>
                                    </div>
                                </template>
                            </aside>
                        </div>
                    </div>
                </div>

                {{-- Toast --}}
                <div class="fixed bottom-5 right-5 z-50" aria-live="polite">
                    <div x-show="toast" x-cloak
                         x-transition:enter="transition ease-[var(--ease-expressive)] duration-200"
                         x-transition:enter-start="opacity-0 translate-y-3"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition duration-150"
                         x-transition:leave-end="opacity-0 translate-y-3"
                         class="flex items-center gap-2 rounded-xl bg-brand-800 px-4 py-3 text-sm font-semibold text-white shadow-lg">
                        <svg viewBox="0 0 24 24" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="m5 13 4 4L19 7" />
                        </svg>
                        <span x-text="toast"></span>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
