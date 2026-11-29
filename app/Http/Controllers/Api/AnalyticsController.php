<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Intent;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Analitik untuk Pemilik/Manajer.
 *
 * SEMUA angka dihitung dari tabel `conversations` dan `messages`,
 * bukan data contoh. Jadi begitu chatbot dipakai, laporannya ikut hidup.
 */
class AnalyticsController extends Controller
{
    /** Nama hari pendek Bahasa Indonesia tanpa bergantung locale sistem. */
    private const HARI = [
        'Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam',
        'Fri' => 'Jum', 'Sat' => 'Sab', 'Sun' => 'Min',
    ];

    /**
     * Resolusi rentang tanggal dari request (bisa 'dari' & 'sampai' atau 'days').
     */
    public function resolveDateRange(Request $request): array
    {
        if ($request->filled('dari')) {
            try {
                $dari = Carbon::parse($request->query('dari'))->startOfDay();
            } catch (\Throwable) {
                $dari = now()->subDays(6)->startOfDay();
            }

            try {
                $sampai = Carbon::parse($request->query('sampai', $request->query('dari')))->endOfDay();
            } catch (\Throwable) {
                $sampai = now()->endOfDay();
            }

            if ($dari->gt($sampai)) {
                $temp = $dari;
                $dari = $sampai->copy()->startOfDay();
                $sampai = $temp->copy()->endOfDay();
            }

            return [$dari, $sampai];
        }

        $days = max(1, min(90, (int) $request->query('days', 7)));
        $dari = now()->subDays($days - 1)->startOfDay();
        $sampai = now()->endOfDay();

        return [$dari, $sampai];
    }

    /**
     * GET /api/analytics/summary
     */
    public function summary(Request $request): JsonResponse
    {
        [$dari, $sampai] = $this->resolveDateRange($request);
        return response()->json($this->buildSummary($dari, $sampai));
    }

    /**
     * GET /api/analytics/export — unduh laporan CSV dari data yang sama.
     */
    public function export(Request $request): StreamedResponse
    {
        [$dari, $sampai] = $this->resolveDateRange($request);
        $data = $this->buildSummary($dari, $sampai);
        $namaBerkas = 'laporan-cs-kebun-sayur-'.$data['periode']['dari'].'-sd-'.$data['periode']['sampai'].'.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');

            // BOM agar Excel membaca UTF-8 dengan benar.
            fwrite($out, "\xEF\xBB\xBF");

            $dariFormatted = Carbon::parse($data['periode']['dari'])->translatedFormat('d F Y');
            $sampaiFormatted = Carbon::parse($data['periode']['sampai'])->translatedFormat('d F Y');

            fputcsv($out, ['LAPORAN ANALITIK LAYANAN PELANGGAN & ASISTEN AI'], ';');
            fputcsv($out, ['PT. KEBUN SAYUR SURABAYA'], ';');
            fputcsv($out, ['Periode Laporan', $dariFormatted.' s/d '.$sampaiFormatted.' ('.$data['periode']['hari'].' Hari)'], ';');
            fputcsv($out, ['Ambang Batas Kepercayaan (Confidence Threshold)', ($data['ambang_confidence'] * 100).'%'], ';');
            fputcsv($out, ['Waktu Unduh', now()->translatedFormat('d F Y H:i').' WIB'], ';');
            fputcsv($out, [], ';');

            // Bagian KPI
            fputcsv($out, ['--- RINGKASAN INDIKATOR UTAMA (KPI) ---'], ';');
            fputcsv($out, ['Indikator', 'Nilai', 'Keterangan'], ';');

            $kpiMap = [
                'total_percakapan' => ['Total Sesi Percakapan', $data['kpi']['total_percakapan'].' Sesi', 'Semua sesi obrolan yang masuk'],
                'pesan_pelanggan' => ['Pesan dari Pelanggan', $data['kpi']['pesan_pelanggan'].' Pesan', 'Pertanyaan/input yang dikirim pelanggan'],
                'dijawab_bot' => ['Pesan Dijawab Otomatis (Bot)', $data['kpi']['dijawab_bot'].' Pesan', 'Dijawab tuntas oleh asisten AI'],
                'dieskalasi' => ['Dialihkan ke CS Manusia', $data['kpi']['dieskalasi'].' Sesi', 'Pelanggan minta bantuan staf atau bot ragu'],
                'tingkat_penyelesaian_bot' => ['Tingkat Penyelesaian Bot', $data['kpi']['tingkat_penyelesaian_bot'].'%', 'Target operasional minimal 60%'],
                'rata_confidence' => ['Rata-rata Skor Akurasi (Confidence)', ($data['kpi']['rata_confidence'] !== null ? round($data['kpi']['rata_confidence'] * 100, 1).'%' : '-'), 'Tingkat keyakinan model terhadap intent'],
                'rata_response_ms' => ['Rata-rata Kecepatan Respon', ($data['kpi']['rata_response_ms'] !== null ? number_format($data['kpi']['rata_response_ms'] / 1000, 2, ',', '.').' Detik' : '-'), 'Waktu bot merespon pesan'],
            ];

            foreach ($kpiMap as $item) {
                fputcsv($out, [$item[0], $item[1], $item[2]], ';');
            }
            fputcsv($out, [], ';');

            // Bagian Intent
            fputcsv($out, ['--- TOPIK PERTANYAAN PALING SERING (INTENT) ---'], ';');
            fputcsv($out, ['Topik Pertanyaan (Label)', 'Kode Sistem', 'Jumlah Pertanyaan', 'Rata-rata Akurasi', 'Status Evaluasi'], ';');
            foreach ($data['intents'] as $baris) {
                fputcsv($out, [
                    $baris['label'],
                    $baris['intent'],
                    $baris['jumlah'].' Pesan',
                    round($baris['rata_confidence'] * 100, 1).'%',
                    $baris['status'],
                ], ';');
            }
            fputcsv($out, [], ';');

            // Bagian Kanal
            fputcsv($out, ['--- DISTRIBUSI KANAL PERCAKAPAN ---'], ';');
            fputcsv($out, ['Kanal / Media Masuk', 'Jumlah Percakapan'], ';');
            foreach ($data['kanal'] as $baris) {
                fputcsv($out, [strtoupper($baris['kanal']), $baris['jumlah'].' Percakapan'], ';');
            }
            fputcsv($out, [], ';');

            // Bagian Tren Harian
            fputcsv($out, ['--- TREN AKTIVITAS HARIAN ---'], ';');
            fputcsv($out, ['Hari / Tanggal', 'Dijawab Otomatis Bot', 'Dialihkan ke Staf CS'], ';');
            foreach ($data['tren']['labels'] as $index => $label) {
                fputcsv($out, [
                    $label,
                    ($data['tren']['dijawab_bot'][$index] ?? 0).' Pesan',
                    ($data['tren']['dieskalasi'][$index] ?? 0).' Sesi',
                ], ';');
            }

            fclose($out);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Satu sumber perhitungan, dipakai bersama oleh JSON dan CSV.
     */
    public function buildSummary(Carbon $dari, Carbon $sampai): array
    {
        $since = $dari->copy()->startOfDay();
        $until = $sampai->copy()->endOfDay();
        $threshold = (float) config('services.ai.confidence_threshold', 0.7);

        $totalPercakapan = Conversation::whereBetween('created_at', [$since, $until])->count();
        $pesanPelanggan = Message::fromCustomer()->whereBetween('created_at', [$since, $until])->count();
        $dijawabBot = Message::fromBot()->whereBetween('created_at', [$since, $until])->count();

        $dieskalasi = Conversation::whereBetween('created_at', [$since, $until])
            ->whereIn('status', [Conversation::STATUS_WAITING, Conversation::STATUS_HANDLED])
            ->count();

        $rataConfidence = Message::fromBot()->whereBetween('created_at', [$since, $until])->avg('confidence');
        $rataResponse = Message::fromBot()
            ->whereBetween('created_at', [$since, $until])
            ->whereNotNull('response_ms')
            ->avg('response_ms');

        $tingkatPenyelesaian = $totalPercakapan > 0
            ? round((($totalPercakapan - $dieskalasi) / $totalPercakapan) * 100, 1)
            : 0.0;

        $labelIntent = Intent::pluck('label', 'name');

        $intents = Message::fromBot()
            ->whereBetween('created_at', [$since, $until])
            ->whereNotNull('intent')
            ->selectRaw('intent, COUNT(*) as jumlah, AVG(confidence) as rata_confidence')
            ->groupBy('intent')
            ->orderByDesc('jumlah')
            ->get()
            ->map(fn ($row) => [
                'intent' => $row->intent,
                'label' => $labelIntent[$row->intent] ?? $row->intent,
                'jumlah' => (int) $row->jumlah,
                'rata_confidence' => round((float) $row->rata_confidence, 2),
                'status' => ((float) $row->rata_confidence) < $threshold ? 'Perlu Admin' : 'Tinggi',
            ])
            ->values()
            ->all();

        $kanal = Conversation::whereBetween('created_at', [$since, $until])
            ->selectRaw('channel, COUNT(*) as jumlah')
            ->groupBy('channel')
            ->orderByDesc('jumlah')
            ->get()
            ->map(fn ($row) => ['kanal' => (string) $row->channel, 'jumlah' => (int) $row->jumlah])
            ->values()
            ->all();

        $selisihHari = (int) $since->diffInDays($until);
        $jumlahLangkah = min(30, max(0, $selisihHari));

        $labels = [];
        $trenBot = [];
        $trenEskalasi = [];

        for ($i = $jumlahLangkah; $i >= 0; $i--) {
            $tanggal = $until->copy()->subDays($i);
            $labels[] = self::HARI[$tanggal->format('D')] ?? $tanggal->format('d/m');

            $trenBot[] = Message::fromBot()->whereDate('created_at', $tanggal->toDateString())->count();
            $trenEskalasi[] = Conversation::whereDate('created_at', $tanggal->toDateString())
                ->whereIn('status', [Conversation::STATUS_WAITING, Conversation::STATUS_HANDLED])
                ->count();
        }

        return [
            'periode' => [
                'hari' => $selisihHari + 1,
                'dari' => $since->toDateString(),
                'sampai' => $until->toDateString(),
            ],
            'ambang_confidence' => $threshold,
            'kpi' => [
                'total_percakapan' => $totalPercakapan,
                'pesan_pelanggan' => $pesanPelanggan,
                'dijawab_bot' => $dijawabBot,
                'dieskalasi' => $dieskalasi,
                'tingkat_penyelesaian_bot' => $tingkatPenyelesaian,
                'rata_confidence' => $rataConfidence !== null ? round((float) $rataConfidence, 2) : null,
                'rata_response_ms' => $rataResponse !== null ? (int) round((float) $rataResponse) : null,
            ],
            'tren' => [
                'labels' => $labels,
                'dijawab_bot' => $trenBot,
                'dieskalasi' => $trenEskalasi,
            ],
            'intents' => $intents,
            'kanal' => $kanal,
        ];
    }
}
