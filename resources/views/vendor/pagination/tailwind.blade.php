@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-slate-200/80 pt-6">

        {{-- Info Jumlah Data --}}
        <div>
            <p class="text-xs text-slate-500 font-medium text-center sm:text-left">
                Menampilkan
                <span class="font-bold text-slate-800">{{ $paginator->firstItem() ?? 0 }}</span>
                sampai
                <span class="font-bold text-slate-800">{{ $paginator->lastItem() ?? 0 }}</span>
                dari total
                <span class="font-bold text-[#00652C]">{{ $paginator->total() }}</span>
                konten
            </p>
        </div>

        {{-- Pagination Buttons Bar: [ « Sebelumnya ] [ 1 ] [ 2 ] ... [ Berikutnya » ] --}}
        <div class="flex items-center gap-1.5 flex-wrap justify-center">

            {{-- Tombol « Sebelumnya --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-400 cursor-not-allowed shadow-2xs select-none">
                    <span>&laquo;</span>
                    <span>Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:border-[#00652C]/30 hover:text-[#00652C] active:scale-95 transition-all shadow-2xs">
                    <span>&laquo;</span>
                    <span>Sebelumnya</span>
                </a>
            @endif

            {{-- Angka-angka Nomor Halaman --}}
            @foreach ($elements as $element)
                {{-- Separator Tiga Titik (...) --}}
                @if (is_string($element))
                    <span class="grid min-w-[36px] h-9 place-items-center px-2 text-xs font-bold text-slate-400 select-none">
                        {{ $element }}
                    </span>
                @endif

                {{-- Array Halaman --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="grid min-w-[36px] h-9 place-items-center px-3 rounded-xl bg-[#00652C] border border-[#00652C] text-xs font-extrabold text-white shadow-xs select-none">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" class="grid min-w-[36px] h-9 place-items-center px-3 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:border-[#00652C]/30 hover:text-[#00652C] active:scale-95 transition-all shadow-2xs">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Tombol Berikutnya » --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:border-[#00652C]/30 hover:text-[#00652C] active:scale-95 transition-all shadow-2xs">
                    <span>Berikutnya</span>
                    <span>&raquo;</span>
                </a>
            @else
                <span aria-disabled="true" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-400 cursor-not-allowed shadow-2xs select-none">
                    <span>Berikutnya</span>
                    <span>&raquo;</span>
                </span>
            @endif

        </div>

    </nav>
@endif
