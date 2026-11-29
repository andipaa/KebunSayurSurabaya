<?php

namespace App\Services\Ai\Providers;

use App\Models\Intent;
use App\Models\Product;
use App\Services\Ai\AiProvider;
use App\Services\Ai\AiReply;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Penyedia LLM berbasis endpoint yang kompatibel OpenAI
 * (apmix.ai, Groq, OpenRouter, Ollama, dsb).
 *
 * Catatan desain penting:
 *  - Model DIMINTA membalas JSON terstruktur agar kita memperoleh `intent`
 *    dan `confidence` — dua hal yang sebenarnya tidak diberikan LLM generatif.
 *  - Angka harga & stok SENGAJA TIDAK dimasukkan ke prompt, sehingga model
 *    secara struktural tidak mungkin mengarangnya. Datanya diambil dari
 *    tabel `products` oleh lapisan fulfillment.
 *  - `confidence` di sini adalah penilaian diri model, sehingga TIDAK
 *    sekalibrasi NLU khusus. Ini keterbatasan yang diakui, bukan bug.
 */
class LlmProvider implements AiProvider
{
    public function __construct(private readonly array $config) {}

    public function name(): string
    {
        return 'llm';
    }

    public function detect(string $message, array $context = []): AiReply
    {
        $baseUrl = rtrim((string) ($this->config['base_url'] ?? ''), '/');
        $apiKey = (string) ($this->config['api_key'] ?? '');

        if ($baseUrl === '' || $apiKey === '') {
            throw new RuntimeException('AI_BASE_URL atau AI_API_KEY belum diisi pada .env');
        }

        $startedAt = microtime(true);

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->timeout((int) ($this->config['timeout'] ?? 15))
            ->post($baseUrl.'/chat/completions', [
                'model' => $this->config['model'] ?? 'claude-sonnet-4-6-free',
                'temperature' => 0.1,
                'max_tokens' => 160,
                'messages' => [
                    ['role' => 'system', 'content' => $this->systemPrompt()],
                    ...$this->history($context),
                    ['role' => 'user', 'content' => $message],
                ],
            ]);

        $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);

        if ($response->failed()) {
            throw new RuntimeException(
                'Penyedia LLM menolak permintaan: HTTP '.$response->status().' — '.mb_substr($response->body(), 0, 300)
            );
        }

        $content = (string) data_get($response->json(), 'choices.0.message.content', '');

        if (trim($content) === '') {
            throw new RuntimeException('Balasan LLM kosong.');
        }

        $parsed = $this->parseJson($content);

        return new AiReply(
            intent: (string) ($parsed['intent'] ?? 'lain_lain'),
            confidence: $this->clampConfidence($parsed['confidence'] ?? 0.5),
            text: (string) ($parsed['reply'] ?? ''),
            provider: $this->name(),
            flaggedForHuman: (bool) ($parsed['needs_human'] ?? false),
            meta: [
                'latency_ms' => $elapsedMs,
                'model' => $this->config['model'] ?? null,
                'raw' => mb_substr($content, 0, 600),
            ],
        );
    }

    private function systemPrompt(): string
    {
        // Nama + label + deskripsi + kata kunci dimasukkan agar model memilih
        // intent dengan tepat. Kata kunci yang diisi Admin CS di halaman FAQ
        // jadi berguna dua kali: untuk mesin cadangan offline DAN sebagai
        // petunjuk perutean bagi model bahasa.
        $katalog = Intent::active()
            ->orderBy('name')
            ->get()
            ->map(function (Intent $intent) {
                $baris = '- '.$intent->name.' — '.$intent->label;

                if ($intent->description) {
                    $baris .= ': '.$intent->description;
                }

                $kataKunci = implode(', ', $intent->keywords ?? []);

                if ($kataKunci !== '') {
                    $baris .= ' [kata kunci: '.$kataKunci.']';
                }

                return $baris;
            })
            ->implode("\n");

        $produk = Product::active()->pluck('name')->implode(', ');

        return <<<PROMPT
        Anda adalah "Asisten AI Kebun Sayur", layanan pelanggan PT. Kebun Sayur Surabaya yang menjual sayur segar.
        Gaya bicara: ramah, ringkas (maksimal 3 kalimat), bahasa Indonesia sehari-hari.

        Daftar intent yang tersedia (pilih SATU yang paling tepat):
        {$katalog}

        Tugas:
        1. Tentukan intent pesan pelanggan HANYA dari daftar di atas. Bila tidak ada yang cocok, pakai "lain_lain".
        2. Beri confidence antara 0 dan 1 secara JUJUR. Bila pesan ambigu, di luar daftar, atau Anda ragu, beri nilai di bawah 0.5 dan set needs_human = true.
        3. Tulis balasan singkat untuk pelanggan.

        ATURAN KETAT:
        - JANGAN PERNAH menyebut harga, jumlah stok, atau total biaya. Sistem kami mengambil data itu langsung dari database.
        - Pilih intent yang PALING BERKAITAN dengan pesan pelanggan. Pakai "lain_lain" HANYA bila benar-benar tidak ada satu pun intent yang berkaitan.
        - Bila pelanggan menanyakan stok, set intent "cek_stok" dan balas bahwa Anda sedang mengecek ketersediaannya.
        - Bila pelanggan menanyakan harga, set intent "harga" dan balas bahwa Anda sedang mengecek daftar harganya.
        - Untuk pertanyaan alamat atau lokasi, set intent "lokasi" — JANGAN menyebutkan alamat sendiri.
        - Untuk intent yang jawabannya bersifat resmi (alamat, jam buka, ongkir, pembayaran, promo), tulis balasan singkat saja; sistem akan memakai kalimat resmi dari database.
        - Keluhan, komplain, atau permintaan khusus WAJIB diarahkan ke admin manusia (needs_human = true).
        - Produk yang dijual: {$produk}.

        Balas HANYA dengan JSON valid tanpa penjelasan tambahan:
        {"intent": "...", "confidence": 0.0, "needs_human": false, "reply": "..."}
        PROMPT;
    }

    /**
     * Ubah riwayat percakapan menjadi format OpenAI.
     *
     * @return array<int, array{role: string, content: string}>
     */
    private function history(array $context): array
    {
        $history = $context['history'] ?? [];

        $mapped = array_map(fn (array $turn) => [
            'role' => ($turn['role'] ?? 'customer') === 'customer' ? 'user' : 'assistant',
            'content' => (string) ($turn['content'] ?? ''),
        ], $history);

        return array_slice($mapped, -6);
    }

    /**
     * Model kadang membungkus JSON dengan ```json ... ```. Bersihkan dan
     * ambil objek JSON pertama secara defensif.
     */
    private function parseJson(string $content): array
    {
        $clean = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($content)) ?? '');

        $decoded = json_decode($clean, true);

        if (! is_array($decoded)) {
            $start = strpos($clean, '{');
            $end = strrpos($clean, '}');

            if ($start !== false && $end !== false && $end > $start) {
                $decoded = json_decode(substr($clean, $start, $end - $start + 1), true);
            }
        }

        if (! is_array($decoded)) {
            throw new RuntimeException('Balasan LLM bukan JSON valid: '.mb_substr($content, 0, 300));
        }

        return $decoded;
    }

    private function clampConfidence(mixed $value): float
    {
        $value = is_numeric($value) ? (float) $value : 0.5;

        return max(0.0, min(1.0, $value));
    }
}
