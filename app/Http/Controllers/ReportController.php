<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Hitung data rangkuman laporan keuangan & kasir berdasarkan rentang tanggal.
     */
    private function buildReportData(Carbon $dari, Carbon $sampai): array
    {
        $mulai = $dari->copy()->startOfDay();
        $selesai = $sampai->copy()->endOfDay();

        $transaksiQuery = Order::paid()->with('items');
        if ($mulai->isSameDay($selesai)) {
            $transaksiQuery->whereDate('created_at', $mulai->toDateString());
        } else {
            $transaksiQuery->whereBetween('created_at', [$mulai, $selesai]);
        }
        $transaksi = $transaksiQuery->get();

        $omzet = (float) $transaksi->sum('total');
        $jumlah = $transaksi->count();

        // Pengeluaran Kas (Outcome) pada rentang tanggal terpilih
        $pengeluaranQuery = Expense::with('user');
        if ($mulai->isSameDay($selesai)) {
            $pengeluaranQuery->whereDate('spent_at', $mulai->toDateString());
        } else {
            $pengeluaranQuery->whereDate('spent_at', '>=', $mulai->toDateString())
                ->whereDate('spent_at', '<=', $selesai->toDateString());
        }

        $pengeluaranList = $pengeluaranQuery
            ->orderByDesc('spent_at')
            ->orderByDesc('id')
            ->get();

        $totalPengeluaran = (float) $pengeluaranList->sum('amount');
        $kasBersih = $omzet - $totalPengeluaran;

        $perMetode = $transaksi
            ->groupBy('payment_method')
            ->map(fn ($grup, $metode) => [
                'metode' => ucfirst((string) $metode),
                'jumlah' => $grup->count(),
                'total' => (float) $grup->sum('total'),
            ])
            ->sortByDesc('total')
            ->values();

        // Semua produk terjual pada periode ini
        $semuaTerjual = OrderItem::query()
            ->whereIn('order_id', $transaksi->pluck('id'))
            ->selectRaw('product_name, unit, SUM(qty) as total_qty, SUM(subtotal) as total_omzet')
            ->groupBy('product_name', 'unit')
            ->orderByDesc('total_qty')
            ->get();

        // Top 5 Sayur Terlaris + Kelompokkan sisanya ke 'Sayur Lainnya'
        $top5 = $semuaTerjual->take(5);
        $sisa = $semuaTerjual->slice(5);

        $top5WithOthers = collect($top5);
        if ($sisa->isNotEmpty()) {
            $top5WithOthers->push((object) [
                'product_name' => 'Sayur Lainnya (' . $sisa->count() . ' jenis)',
                'unit' => 'campur',
                'total_qty' => (float) $sisa->sum('total_qty'),
                'total_omzet' => (float) $sisa->sum('total_omzet'),
            ]);
        }

        $chartSayur = [
            'labels' => $top5WithOthers->pluck('product_name')->all(),
            'qty' => $top5WithOthers->map(fn ($item) => round((float) $item->total_qty, 2))->values()->all(),
            'omzet' => $top5WithOthers->map(fn ($item) => (float) $item->total_omzet)->values()->all(),
            'unit' => $top5WithOthers->pluck('unit')->values()->all(),
        ];

        $stokMenipis = Product::query()
            ->where('is_active', true)
            ->lowStock()
            ->orderBy('stock')
            ->get();

        // Tren 7 hari terakhir sampai tanggal akhir periode: Omzet vs Pengeluaran (Arus Kas)
        $tren = collect(range(6, 0))->map(function (int $mundur) use ($selesai) {
            $tgl = $selesai->copy()->subDays($mundur);
            $omzetHari = (float) Order::paid()->whereDate('created_at', $tgl)->sum('total');
            $pengeluaranHari = (float) Expense::whereDate('spent_at', $tgl)->sum('amount');

            return [
                'tanggal' => $tgl->copy(),
                'jumlah' => Order::paid()->whereDate('created_at', $tgl)->count(),
                'omzet' => $omzetHari,
                'pengeluaran' => $pengeluaranHari,
                'kas_bersih' => $omzetHari - $pengeluaranHari,
            ];
        });

        $omzetMaks = max(1, (float) $tren->max('omzet'), (float) $tren->max('pengeluaran'));

        $chartArusKas = [
            'labels' => $tren->map(fn ($t) => $t['tanggal']->format('d/m'))->all(),
            'pemasukan' => $tren->pluck('omzet')->all(),
            'pengeluaran' => $tren->pluck('pengeluaran')->all(),
            'kas_bersih' => $tren->pluck('kas_bersih')->all(),
        ];

        return [
            'dari' => $mulai,
            'sampai' => $selesai,
            'isSatuHari' => $mulai->isSameDay($selesai),
            'omzet' => $omzet,
            'totalPengeluaran' => $totalPengeluaran,
            'kasBersih' => $kasBersih,
            'jumlah' => $jumlah,
            'rataRata' => $jumlah > 0 ? $omzet / $jumlah : 0.0,
            'perMetode' => $perMetode,
            'produkTerlaris' => $semuaTerjual,
            'top5WithOthers' => $top5WithOthers,
            'chartSayur' => $chartSayur,
            'chartArusKas' => $chartArusKas,
            'pengeluaranList' => $pengeluaranList,
            'stokMenipis' => $stokMenipis,
            'tren' => $tren,
            'omzetMaks' => $omzetMaks,
            'jumlahDibatalkan' => Order::where('status', Order::STATUS_CANCELLED)
                ->whereBetween('created_at', [$mulai, $selesai])
                ->count(),
            'totalProduk' => Product::count(),
            'nilaiStok' => (float) Product::query()->sum(DB::raw('price * stock')),
        ];
    }

    private function resolveDateRange(Request $request): array
    {
        $dariInput = $request->query('dari', $request->query('tanggal', today()->toDateString()));
        $sampaiInput = $request->query('sampai', $dariInput);

        try {
            $dari = Carbon::parse($dariInput)->startOfDay();
        } catch (\Throwable) {
            $dari = today()->startOfDay();
        }

        try {
            $sampai = Carbon::parse($sampaiInput)->endOfDay();
        } catch (\Throwable) {
            $sampai = $dari->copy()->endOfDay();
        }

        // Jika user memasukkan tanggal terbalik (dari > sampai), tukar otomatis
        if ($dari->gt($sampai)) {
            $temp = $dari;
            $dari = $sampai->copy()->startOfDay();
            $sampai = $temp->copy()->endOfDay();
        }

        return [$dari, $sampai];
    }

    public function index(Request $request): View
    {
        [$dari, $sampai] = $this->resolveDateRange($request);
        $data = $this->buildReportData($dari, $sampai);

        return view('reports.index', array_merge($data, [
            'hari' => $dari, // kompatibilitas blade lama
        ]));
    }

    /**
     * Tampilan pratinjau cetak A4 dokumen resmi & cetak PDF.
     */
    public function print(Request $request): View
    {
        [$dari, $sampai] = $this->resolveDateRange($request);
        $data = $this->buildReportData($dari, $sampai);

        return view('reports.print', $data);
    }

    /**
     * Ekspor spreadsheet CSV laporan keuangan & kasir.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        [$dari, $sampai] = $this->resolveDateRange($request);
        $data = $this->buildReportData($dari, $sampai);

        $namaBerkas = 'laporan-keuangan-kebun-sayur-' . $dari->format('Ymd') . '-sd-' . $sampai->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');

            // BOM UTF-8
            fwrite($out, "\xEF\xBB\xBF");

            $dariTeks = $data['dari']->translatedFormat('d F Y');
            $sampaiTeks = $data['sampai']->translatedFormat('d F Y');

            fputcsv($out, ['LAPORAN KEUANGAN KASIR & ARUS KAS'], ';');
            fputcsv($out, ['PT. KEBUN SAYUR SURABAYA'], ';');
            fputcsv($out, ['Periode', $dariTeks . ' s/d ' . $sampaiTeks], ';');
            fputcsv($out, ['Waktu Cetak', now()->translatedFormat('d F Y H:i') . ' WIB'], ';');
            fputcsv($out, ['Operator', auth()->user()->name ?? 'Kasir / Pemilik'], ';');
            fputcsv($out, [], ';');

            // 1. Ringkasan Arus Kas
            fputcsv($out, ['--- RINGKASAN ARUS KAS (NET CASHFLOW) ---'], ';');
            fputcsv($out, ['Indikator', 'Nominal (Rp)', 'Keterangan'], ';');
            fputcsv($out, ['Pemasukan (Omzet Penjualan)', 'Rp ' . number_format($data['omzet'], 0, ',', '.'), $data['jumlah'] . ' Transaksi Selesai & Lunas'], ';');
            fputcsv($out, ['Pengeluaran Kas Toko', 'Rp ' . number_format($data['totalPengeluaran'], 0, ',', '.'), count($data['pengeluaranList']) . ' Catatan Operasional / Suplai'], ';');
            fputcsv($out, ['Kas Bersih (Net Cashflow)', 'Rp ' . number_format($data['kasBersih'], 0, ',', '.'), $data['kasBersih'] >= 0 ? 'Surplus / Untung Bersih' : 'Defisit Kas'], ';');
            fputcsv($out, ['Rata-rata Transaksi', 'Rp ' . number_format($data['rataRata'], 0, ',', '.'), 'Rata-rata per struk'], ';');
            fputcsv($out, ['Transaksi Dibatalkan', $data['jumlahDibatalkan'], 'Pesanan void/batal'], ';');
            fputcsv($out, [], ';');

            // 2. Metode Bayar
            fputcsv($out, ['--- RINCIAN PEMASUKAN PER METODE BAYAR ---'], ';');
            fputcsv($out, ['Metode Pembayaran', 'Jumlah Transaksi', 'Total Omzet (Rp)'], ';');
            foreach ($data['perMetode'] as $m) {
                fputcsv($out, [$m['metode'], $m['jumlah'] . ' Transaksi', 'Rp ' . number_format($m['total'], 0, ',', '.')], ';');
            }
            fputcsv($out, [], ';');

            // 3. Produk Sayur Terjual
            fputcsv($out, ['--- REKAP PENJUALAN SAYUR TERLARIS ---'], ';');
            fputcsv($out, ['Nama Sayuran', 'Total Kuantitas Terjual', 'Total Omzet (Rp)'], ';');
            foreach ($data['produkTerlaris'] as $p) {
                $qtyStr = ($p->total_qty % 1 === 0 ? (int)$p->total_qty : $p->total_qty) . ' ' . $p->unit;
                fputcsv($out, [$p->product_name, $qtyStr, 'Rp ' . number_format($p->total_omzet, 0, ',', '.')], ';');
            }
            fputcsv($out, [], ';');

            // 4. Rincian Pengeluaran
            fputcsv($out, ['--- RINCIAN PENGELUARAN KAS TOKO ---'], ';');
            fputcsv($out, ['Tanggal', 'Kategori', 'Keterangan', 'Pencatat', 'Jumlah (Rp)'], ';');
            foreach ($data['pengeluaranList'] as $e) {
                fputcsv($out, [
                    $e->spent_at ? $e->spent_at->format('d/m/Y') : '-',
                    $e->categoryLabel(),
                    $e->description,
                    $e->user?->name ?? 'Kasir',
                    'Rp ' . number_format($e->amount, 0, ',', '.'),
                ], ';');
            }

            fclose($out);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
