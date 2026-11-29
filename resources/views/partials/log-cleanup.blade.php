{{--
    Partial: Panel Hapus Log (Soft Delete) — Khusus Pemilik
    Props (via @include):
      - $logRoute   : nama route untuk DELETE (mis. 'log.orders.destroy')
      - $logLabel   : label tipe log (mis. 'pesanan')
      - $logItems   : collection/array item — harus punya ->id dan ->created_at (atau ->spent_at untuk expense)
      - $logDateCol : nama kolom tanggal untuk filter ('created_at' atau 'spent_at')
--}}
@if (auth()->user()->isPemilik())
<div class="card p-5"
     x-data="{
         dari: '',
         sampai: '',
         selected: [],
         showModal: false,
         get filtered() {
             return {{ Js::from($logItems->map(fn($i) => [
                 'id'      => $i->id,
                 'tanggal' => ($logDateCol === 'spent_at' ? optional($i->spent_at)->format('Y-m-d') : optional($i->created_at)->format('Y-m-d')) ?? '',
             ])) }}.filter(item => {
                 if (!this.dari && !this.sampai) return true;
                 const d = item.tanggal;
                 if (this.dari && d < this.dari) return false;
                 if (this.sampai && d > this.sampai) return false;
                 return true;
             });
         },
         get allChecked() {
             return this.filtered.length > 0 && this.filtered.every(i => this.selected.includes(i.id));
         },
         toggleAll() {
             if (this.allChecked) {
                 this.selected = this.selected.filter(id => !this.filtered.map(i => i.id).includes(id));
             } else {
                 this.filtered.forEach(i => { if (!this.selected.includes(i.id)) this.selected.push(i.id); });
             }
         },
         toggleOne(id) {
             if (this.selected.includes(id)) {
                 this.selected = this.selected.filter(x => x !== id);
             } else {
                 this.selected.push(id);
             }
         }
     }">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-sm font-extrabold text-brand-950">🗑️ Hapus Log {{ ucfirst($logLabel) }}</h3>
            <p class="text-xs text-brand-900/60 mt-0.5">Filter rentang tanggal → centang baris → hapus. Hanya pemilik yang bisa melakukan ini.</p>
        </div>
    </div>

    {{-- Filter Tanggal --}}
    <div class="flex flex-wrap items-end gap-3 mb-4">
        <div>
            <label class="block text-xs font-bold text-brand-900 mb-1">Dari Tanggal</label>
            <input type="date" x-model="dari"
                   class="rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs focus:border-brand-500 focus:outline-none">
        </div>
        <div>
            <label class="block text-xs font-bold text-brand-900 mb-1">Sampai Tanggal</label>
            <input type="date" x-model="sampai"
                   class="rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs focus:border-brand-500 focus:outline-none">
        </div>
        <button type="button" @click="dari = ''; sampai = ''; selected = []"
                class="text-xs text-brand-600 hover:underline py-2">Reset Filter</button>
    </div>

    {{-- Tabel Pilih --}}
    <div class="overflow-x-auto rounded-xl border border-brand-100">
        <table class="w-full text-xs text-left">
            <thead class="bg-brand-50 text-brand-900/70 uppercase tracking-wide">
                <tr>
                    <th class="px-3 py-2 w-8">
                        <input type="checkbox" :checked="allChecked" @change="toggleAll()"
                               class="rounded border-brand-300 text-brand-600 focus:ring-brand-500">
                    </th>
                    <th class="px-3 py-2">Tanggal</th>
                    <th class="px-3 py-2">ID</th>
                    <th class="px-3 py-2">{{ $logExtraHeader ?? 'Keterangan' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-brand-100">
                <template x-if="filtered.length === 0">
                    <tr><td colspan="4" class="px-3 py-4 text-center text-brand-900/50">Tidak ada data di rentang tanggal ini.</td></tr>
                </template>
                @foreach ($logItems as $item)
                <tr x-show="filtered.some(f => f.id === {{ $item->id }})"
                    :class="selected.includes({{ $item->id }}) ? 'bg-rose-50' : 'hover:bg-brand-50/50'"
                    class="transition-colors">
                    <td class="px-3 py-2">
                        <input type="checkbox"
                               :checked="selected.includes({{ $item->id }})"
                               @change="toggleOne({{ $item->id }})"
                               class="rounded border-brand-300 text-brand-600 focus:ring-brand-500">
                    </td>
                    <td class="px-3 py-2 font-mono text-brand-700">
                        {{ $logDateCol === 'spent_at' ? optional($item->spent_at)->format('d/m/Y') : $item->created_at->format('d/m/Y H:i') }}
                    </td>
                    <td class="px-3 py-2 text-brand-900/60">#{{ $item->id }}</td>
                    <td class="px-3 py-2">{{ $item->{$logDescCol ?? 'id'} ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Tombol Hapus --}}
    <div class="mt-3 flex items-center justify-between">
        <p class="text-xs text-brand-900/60" x-text="selected.length + ' item dipilih'"></p>
        <button type="button"
                :disabled="selected.length === 0"
                @click="showModal = true"
                :class="selected.length === 0 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-rose-700 active:scale-95'"
                class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white transition-all shadow-xs">
            🗑️ Hapus yang Dipilih (<span x-text="selected.length"></span>)
        </button>
    </div>

    {{-- Modal Konfirmasi --}}
    <div x-show="showModal" x-transition
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
         @click.self="showModal = false">
        <div class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-2xl space-y-4">
            <div class="text-center">
                <span class="text-4xl">⚠️</span>
                <h3 class="mt-2 text-base font-extrabold text-slate-900">Konfirmasi Hapus Log</h3>
                <p class="mt-1 text-xs text-slate-600">
                    <span x-text="selected.length"></span> log {{ $logLabel }} akan dihapus secara permanen dari tampilan. Tindakan ini tidak dapat dibatalkan dari panel.
                </p>
            </div>

            <form method="POST" action="{{ route($logRoute) }}" id="form-hapus-log-{{ $logRoute }}">
                @csrf
                @method('DELETE')
                <template x-for="id in selected" :key="id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <div class="flex gap-2 mt-4">
                    <button type="button" @click="showModal = false"
                            class="flex-1 rounded-xl border border-brand-200 py-2.5 text-xs font-semibold text-brand-900 hover:bg-brand-50 transition-all">
                        Batal
                    </button>
                    <button type="submit"
                            class="flex-1 rounded-xl bg-rose-600 py-2.5 text-xs font-bold text-white hover:bg-rose-700 active:scale-95 transition-all">
                        Ya, Hapus Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
