@extends('layouts.admin')

@section('title', 'FAQ & Intent')

@section('content')
    @php
        $payloads = $intents->mapWithKeys(fn ($intent) => [
            $intent->id => [
                'id' => $intent->id,
                'name' => $intent->name,
                'label' => $intent->label,
                'description' => $intent->description,
                'keywords' => implode(', ', $intent->keywords ?? []),
                'sample_utterances' => implode("\n", $intent->sample_utterances ?? []),
                'response_template' => $intent->response_template,
                'answer_source' => $intent->answerSource()->value,
                'is_active' => (bool) $intent->is_active,
            ],
        ]);

        // Pilihan sumber jawaban untuk dropdown. Dihasilkan dari enum agar
        // label & penjelasannya hanya hidup di satu tempat (App\Enums\AnswerSource).
        $sumberOpsi = collect(\App\Enums\AnswerSource::cases())
            ->map(fn ($case) => [
                'value' => $case->value,
                'label' => $case->label(),
                'hint' => $case->hint(),
            ])
            ->all();
    @endphp

    <script type="application/json" id="intent-data">{!! json_encode($payloads) !!}</script>

    <div class="mx-auto max-w-7xl space-y-6"
         x-data="{
            editingId: null,
            rows: {},
            form: { name: '', label: '', description: '', keywords: '', sample_utterances: '', response_template: '', answer_source: 'templat', is_active: true },
            init() {
                this.rows = JSON.parse(document.getElementById('intent-data').textContent);
            },
            blank() {
                return { name: '', label: '', description: '', keywords: '', sample_utterances: '', response_template: '', answer_source: 'templat', is_active: true };
            },
            startCreate() {
                this.editingId = null;
                this.form = this.blank();
                this.focusForm();
            },
            startEdit(id) {
                const row = this.rows[id];
                if (!row) return;
                this.editingId = id;
                this.form = { ...this.blank(), ...row };
                this.focusForm();
            },
            cancel() {
                this.editingId = null;
                this.form = this.blank();
            },
            focusForm() {
                this.$nextTick(() => this.$refs.panel?.scrollIntoView({
                    behavior: document.documentElement.dataset.reduceMotion === 'true' ? 'auto' : 'smooth',
                    block: 'nearest',
                }));
            },
         }">

        {{-- Judul --}}
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">FAQ &amp; Intent</h1>
                <p class="mt-1 max-w-2xl text-sm text-brand-900/70">
                    Di sinilah Admin CS menambah dan memperbaiki jawaban Asisten AI tanpa menyentuh kode.
                    Kolom <span class="font-semibold">Sumber Jawaban</span> menentukan apakah kalimat diambil dari
                    database atau disusun AI — jadi alamat, jam buka, dan ongkir tidak pernah dikarang.
                </p>
            </div>
            <button type="button" @click="startCreate()" class="btn-primary">
                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                Tambah Intent
            </button>
        </div>

        {{-- Pesan hasil aksi --}}
        @if (session('status'))
            <p role="status" class="card flex items-center gap-2 border-brand-200 bg-brand-50 p-4 text-sm font-semibold text-brand-900">
                <svg viewBox="0 0 24 24" class="size-5 shrink-0 text-success" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m5 13 4 4L19 7" /></svg>
                {{ session('status') }}
            </p>
        @endif

        @if ($errors->any())
            <div role="alert" class="card border-danger/30 bg-rose-50 p-4">
                <p class="text-sm font-semibold text-danger">Periksa kembali isian berikut:</p>
                <ul class="mt-1 list-inside list-disc text-sm text-danger">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-3">

            {{-- DAFTAR INTENT --}}
            <section class="card overflow-hidden lg:col-span-2" aria-label="Daftar intent">
                <div class="flex items-center justify-between gap-3 border-b border-brand-100 px-4 py-3">
                    <h2 class="font-bold text-brand-950">Daftar Intent</h2>
                    <span class="chip">{{ $intents->count() }} intent</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[620px] text-left text-sm">
                        <caption class="sr-only">Daftar intent beserta kata kunci, sumber jawaban, dan statusnya</caption>
                        <thead class="bg-brand-50 text-xs uppercase tracking-wide text-brand-900/70">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Intent</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Kata Kunci</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Sumber Jawaban</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-brand-100">
                            @foreach ($intents as $intent)
                                @php $source = $intent->answerSource(); @endphp
                                <tr class="align-top transition-colors duration-150 hover:bg-brand-50/60">
                                    <th scope="row" class="px-4 py-3">
                                        <span class="block font-semibold text-brand-950">{{ $intent->label }}</span>
                                        <span class="mt-0.5 block font-mono text-[11px] text-brand-900/60">{{ $intent->name }}</span>
                                        <span class="mt-1 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $intent->is_active ? 'bg-brand-100 text-brand-950' : 'bg-rose-50 text-danger' }}">
                                            {{ $intent->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </th>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            @forelse (array_slice($intent->keywords ?? [], 0, 5) as $keyword)
                                                <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-medium text-brand-900">{{ $keyword }}</span>
                                            @empty
                                                <span class="text-xs text-brand-900/50">—</span>
                                            @endforelse
                                            @if (count($intent->keywords ?? []) > 5)
                                                <span class="text-[11px] text-brand-900/60">+{{ count($intent->keywords) - 5 }} lagi</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span @class([
                                            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold',
                                            'bg-brand-100 text-brand-950' => $source === \App\Enums\AnswerSource::Produk,
                                            'bg-white text-brand-950 ring-1 ring-brand-300' => $source === \App\Enums\AnswerSource::Templat,
                                            'bg-brand-50 text-brand-900' => $source === \App\Enums\AnswerSource::Ai,
                                            'bg-amber-50 text-warning' => $source === \App\Enums\AnswerSource::Admin,
                                        ])>
                                            <svg viewBox="0 0 24 24" class="size-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                @switch($source)
                                                    @case(\App\Enums\AnswerSource::Produk)
                                                        <ellipse cx="12" cy="6" rx="8" ry="3" /><path d="M4 6v12c0 1.7 3.6 3 8 3s8-1.3 8-3V6" />
                                                        @break
                                                    @case(\App\Enums\AnswerSource::Templat)
                                                        <path d="M6 3h8l4 4v14H6z" /><path d="M14 3v5h4M9 13h6M9 17h6" />
                                                        @break
                                                    @case(\App\Enums\AnswerSource::Ai)
                                                        <path d="m12 4 1.9 4.6L18.5 10l-4.6 1.4L12 16l-1.9-4.6L5.5 10l4.6-1.4z" />
                                                        @break
                                                    @default
                                                        <path d="M12 8v5m0 3h.01" />
                                                @endswitch
                                            </svg>
                                            {{ $source->label() }}
                                        </span>
                                        @if ($source === \App\Enums\AnswerSource::Templat && $intent->usableTemplate() === null)
                                            <span class="mt-1.5 block text-[11px] text-warning">
                                                Templat masih kosong — AI yang akan menjawab.
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2">
                                            <button type="button" @click="startEdit({{ $intent->id }})"
                                                    class="rounded-lg border border-brand-200 px-2.5 py-1.5 text-xs font-semibold text-brand-900 hover:bg-brand-50">
                                                Ubah
                                            </button>

                                            <form method="POST" action="{{ route('intents.destroy', $intent) }}"
                                                  onsubmit="return confirm('Hapus intent {{ $intent->label }}? Tindakan ini tidak bisa dibatalkan.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-lg border border-danger/30 px-2.5 py-1.5 text-xs font-semibold text-danger hover:bg-rose-50">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-brand-100 px-4 py-3 text-xs leading-relaxed text-brand-900/70">
                    Empat sumber jawaban: <span class="font-semibold">Database produk</span> (angka dari tabel
                    <span class="font-mono">products</span>), <span class="font-semibold">Templat tetap</span> (kalimat dari
                    database, dipakai apa adanya), <span class="font-semibold">Disusun AI</span>, dan
                    <span class="font-semibold">Selalu ke Admin</span>. Kata kunci selalu bisa kamu ubah, tetapi fakta
                    (harga, stok, alamat) tidak pernah berasal dari AI.
                </p>
            </section>

            {{-- FORMULIR --}}
            <section class="card h-fit p-4 lg:sticky lg:top-24" x-ref="panel" aria-label="Formulir intent"
                     x-data="{ open: true }">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-bold text-brand-950" x-text="editingId ? 'Ubah Intent' : 'Intent Baru'"></h2>
                    <button type="button" x-show="editingId !== null" x-cloak @click="cancel()"
                            class="text-xs font-semibold text-brand-700 hover:text-brand-800">Batal ubah</button>
                </div>

                <form method="POST" :action="editingId ? '/faq-intent/' + editingId : '/faq-intent'" class="mt-4 space-y-3.5">
                    @csrf
                    <input type="hidden" name="_method" :value="editingId ? 'PUT' : 'POST'">

                    <div>
                        <label for="name" class="block text-xs font-semibold text-brand-900">Nama mesin</label>
                        <input id="name" name="name" type="text" required x-model="form.name"
                               pattern="[a-z0-9_]+" placeholder="cek_stok"
                               class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 font-mono text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                        <p class="mt-1 text-[11px] text-brand-900/60">Huruf kecil, angka, garis bawah. Tidak boleh sama dengan intent lain.</p>
                    </div>

                    <div>
                        <label for="label" class="block text-xs font-semibold text-brand-900">Label tampilan</label>
                        <input id="label" name="label" type="text" required x-model="form.label"
                               placeholder="Cek Stok"
                               class="mt-1 w-full rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none">
                    </div>

                    <div>
                        <label for="description" class="block text-xs font-semibold text-brand-900">Deskripsi</label>
                        <textarea id="description" name="description" rows="2" x-model="form.description"
                                  class="mt-1 w-full resize-none rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none"
                                  placeholder="Untuk apa intent ini?"></textarea>
                    </div>

                    <div>
                        <label for="keywords" class="block text-xs font-semibold text-brand-900">Kata kunci</label>
                        <textarea id="keywords" name="keywords" rows="3" x-model="form.keywords"
                                  class="mt-1 w-full resize-none rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none"
                                  placeholder="stok, tersedia, ready, masih ada"></textarea>
                        <p class="mt-1 text-[11px] text-brand-900/60">Pisahkan dengan koma. Dipakai saat internet mati (mesin cadangan).</p>
                        <div class="mt-1.5 flex flex-wrap gap-1" x-show="form.keywords.trim() !== ''">
                            <template x-for="k in form.keywords.split(',')" :key="k">
                                <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-medium text-brand-900"
                                      x-show="k.trim() !== ''" x-text="k.trim()"></span>
                            </template>
                        </div>
                    </div>

                    <div class="rounded-xl border border-brand-200 bg-brand-50/70 p-3" x-data="{ opsi: @js($sumberOpsi) }">
                        <label for="answer_source" class="block text-xs font-semibold text-brand-900">Sumber jawaban</label>
                        <select id="answer_source" name="answer_source" x-model="form.answer_source" required
                                class="mt-1 w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                            <template x-for="o in opsi" :key="o.value">
                                <option :value="o.value" x-text="o.label"></option>
                            </template>
                        </select>
                        <p class="mt-1 text-[11px] leading-relaxed text-brand-900/70"
                           x-text="opsi.find(o => o.value === form.answer_source)?.hint ?? ''"></p>
                    </div>

                    <div>
                        <label for="response_template" class="block text-xs font-semibold text-brand-900">Templat jawaban</label>
                        <textarea id="response_template" name="response_template" rows="3" x-model="form.response_template"
                                  class="mt-1 w-full resize-none rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none"
                                  placeholder="Balasan tetap untuk intent ini…"></textarea>
                        <p class="mt-1 text-[11px] text-brand-900/60">
                            Dipakai apa adanya bila sumber jawaban
                            <span class="font-semibold">Templat tetap</span> — AI tidak boleh mengubahnya.
                            Untuk sumber <span class="font-semibold">Disusun AI</span>, isian ini hanya contoh gaya bahasa.
                        </p>
                    </div>

                    <div>
                        <label for="sample_utterances" class="block text-xs font-semibold text-brand-900">Contoh kalimat pelanggan</label>
                        <textarea id="sample_utterances" name="sample_utterances" rows="3" x-model="form.sample_utterances"
                                  class="mt-1 w-full resize-none rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-sm focus:border-brand-500 focus:bg-white focus:outline-none"
                                  placeholder="Bayam masih ada?&#10;Stok wortel berapa?"></textarea>
                        <p class="mt-1 text-[11px] text-brand-900/60">Satu kalimat per baris. Disiapkan untuk impor ke Dialogflow nanti.</p>
                    </div>

                    <label class="flex items-center gap-2 text-xs font-semibold text-brand-900">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                               class="size-4 rounded border-brand-300 text-brand-700 focus:ring-brand-500">
                        Aktifkan intent ini
                    </label>

                    <div class="flex items-center gap-2 pt-1">
                        <button type="submit" class="btn-primary flex-1"
                                x-text="editingId ? 'Simpan Perubahan' : 'Tambah Intent'"></button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
