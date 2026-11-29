<?php

namespace App\Services\Ai;

/**
 * Hasil analisis satu pesan pelanggan.
 *
 * Ini "kontrak" netral: penyedia AI apa pun (LLM, rule-based, Dialogflow)
 * harus mengembalikan bentuk data yang sama, sehingga sisa aplikasi tidak
 * perlu tahu siapa yang menjawab.
 */
final class AiReply
{
    public function __construct(
        public readonly string $intent,
        public readonly float $confidence,
        public readonly string $text,
        public readonly string $provider,
        public readonly bool $flaggedForHuman = false,
        public readonly array $meta = [],
    ) {}

    /**
     * Escalate bila penyedia menandai butuh manusia, ATAU keyakinannya
     * di bawah ambang. Inilah inti mekanisme "eskalasi otomatis".
     */
    public function needsEscalation(float $threshold): bool
    {
        return $this->flaggedForHuman || $this->confidence < $threshold;
    }

    /**
     * Ganti teks balasan tanpa mengubah intent/keyakinan.
     * Dipakai untuk menimpa balasan AI dengan data pasti dari database.
     */
    public function withText(string $text): self
    {
        return new self(
            $this->intent,
            $this->confidence,
            $text,
            $this->provider,
            $this->flaggedForHuman,
            $this->meta,
        );
    }

    /**
     * Tandai bahwa percakapan ini wajib ditangani manusia.
     * Dipakai intent ber-`answer_source` = admin: katalog FAQ-lah yang
     * menentukan eskalasi, bukan penilaian model bahasa.
     */
    public function flaggingForHuman(): self
    {
        return new self(
            $this->intent,
            $this->confidence,
            $this->text,
            $this->provider,
            true,
            $this->meta,
        );
    }

    public function toArray(): array
    {
        return [
            'intent' => $this->intent,
            'confidence' => round($this->confidence, 4),
            'text' => $this->text,
            'provider' => $this->provider,
            'flagged_for_human' => $this->flaggedForHuman,
            'meta' => $this->meta,
        ];
    }
}
