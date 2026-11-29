<?php

namespace App\Services\Ai\Providers;

use App\Enums\AnswerSource;
use App\Models\Intent;
use App\Services\Ai\AiProvider;
use App\Services\Ai\AiReply;

/**
 * Penyedia cadangan tanpa internet.
 *
 * Mencocokkan kata kunci dari tabel `intents`, lalu memakai kalimat yang
 * tersimpan di database sebagai jawaban. Selain jaring pengaman saat
 * internet/kuota LLM bermasalah, provider ini juga berguna sebagai
 * pembanding di laporan (baseline non-AI).
 */
class RuleBasedProvider implements AiProvider
{
    /** Keyakinan dasar saat intent dikenali dan punya jawaban. */
    private const BASE_CONFIDENCE = 0.85;

    /** Setiap kata kunci tambahan yang cocok menaikkan keyakinan. */
    private const KEYWORD_BONUS = 0.05;

    private const MAX_CONFIDENCE = 0.95;

    /** Keyakinan saat intent dikenali tetapi tanpa jawaban siap pakai. */
    private const NO_TEMPLATE_CONFIDENCE = 0.5;

    /** Keyakinan saat tidak ada intent yang cocok. */
    private const NO_MATCH_CONFIDENCE = 0.35;

    public function name(): string
    {
        return 'rule_based';
    }

    public function detect(string $message, array $context = []): AiReply
    {
        $text = $this->normalise($message);

        [$intent, $matched] = $this->match($text);

        if (! $intent) {
            return new AiReply(
                intent: 'lain_lain',
                confidence: self::NO_MATCH_CONFIDENCE,
                text: 'Maaf, saya belum yakin memahami pertanyaan itu. Saya sambungkan ke Admin kami ya.',
                provider: $this->name(),
                flaggedForHuman: true,
                meta: ['matched_keywords' => []],
            );
        }

        $source = $intent->answerSource();

        // Intent `admin` (mis. keluhan) memang harus ditangani manusia.
        // Intent `templat` tanpa kalimat tetap juga tidak punya jawaban siap pakai.
        $hasAnswer = $source !== AnswerSource::Admin
            && ($source !== AnswerSource::Templat || $intent->usableTemplate() !== null);

        $confidence = $hasAnswer
            ? min(self::MAX_CONFIDENCE, self::BASE_CONFIDENCE + self::KEYWORD_BONUS * (count($matched) - 1))
            : self::NO_TEMPLATE_CONFIDENCE;

        $fallback = $hasAnswer
            ? 'Baik, sebentar ya, saya cek dulu.'
            : 'Terima kasih atas informasinya. Saya sambungkan ke Admin kami agar bisa dibantu langsung.';

        return new AiReply(
            intent: $intent->name,
            confidence: $confidence,
            text: $intent->usableTemplate() ?? $fallback,
            provider: $this->name(),
            flaggedForHuman: ! $hasAnswer,
            meta: ['matched_keywords' => $matched],
        );
    }

    /**
     * Cari intent dengan kata kunci paling banyak cocok.
     *
     * Bila jumlahnya seri (mis. "kirim ke alamat" cocok ke `pengiriman` lewat
     * "kirim" dan ke `lokasi` lewat "alamat"), yang menang adalah kata kunci
     * TERPANJANG — karena kata yang lebih panjang biasanya lebih spesifik.
     *
     * @return array{0: ?Intent, 1: array<int, string>}
     */
    private function match(string $text): array
    {
        $best = null;
        $bestMatched = [];
        $bestScore = -1;

        foreach (Intent::active()->get() as $intent) {
            $matched = array_values(array_filter(
                $intent->keywords ?? [],
                fn (string $keyword) => str_contains($text, mb_strtolower($keyword)),
            ));

            if ($matched === []) {
                continue;
            }

            $score = $this->score($matched);

            if ($score > $bestScore) {
                $best = $intent;
                $bestMatched = $matched;
                $bestScore = $score;
            }
        }

        return [$best, $bestMatched];
    }

    /**
     * Jumlah kecocokan lebih dulu, panjang kata kunci sebagai penentu seri.
     *
     * @param  array<int, string>  $matched
     */
    private function score(array $matched): int
    {
        $totalLength = array_sum(array_map(
            fn (string $keyword) => mb_strlen($keyword),
            $matched,
        ));

        return count($matched) * 1000 + $totalLength;
    }

    private function normalise(string $message): string
    {
        return trim(preg_replace('/\s+/', ' ', mb_strtolower($message)) ?? '');
    }
}
