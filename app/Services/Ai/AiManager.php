<?php

namespace App\Services\Ai;

use App\Services\Ai\Providers\LlmProvider;
use App\Services\Ai\Providers\RuleBasedProvider;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Pemilih penyedia AI + penjamin ketersediaan layanan.
 *
 * Ini komponen yang membuat sistem "tahan banting": bila penyedia utama
 * gagal (internet putus, kuota habis, API berubah), percakapan otomatis
 * dilanjutkan oleh penyedia cadangan, dan kegagalan tetap tercatat di log.
 */
class AiManager
{
    public function __construct(private readonly array $config) {}

    public function driverName(): string
    {
        return (string) ($this->config['driver'] ?? 'llm');
    }

    public function fallbackDriverName(): string
    {
        return (string) ($this->config['fallback_driver'] ?? 'rule_based');
    }

    public function confidenceThreshold(): float
    {
        return (float) ($this->config['confidence_threshold'] ?? 0.7);
    }

    public function provider(): AiProvider
    {
        return $this->make($this->driverName());
    }

    /**
     * Analisis pesan dengan penyedia utama, dengan cadangan otomatis.
     */
    public function detect(string $message, array $context = []): AiReply
    {
        try {
            return $this->provider()->detect($message, $context);
        } catch (\Throwable $exception) {
            Log::warning('Penyedia AI utama gagal, beralih ke penyedia cadangan.', [
                'driver' => $this->driverName(),
                'error' => $exception->getMessage(),
            ]);

            $fallback = $this->make($this->fallbackDriverName());
            $reply = $fallback->detect($message, $context);

            return new AiReply(
                intent: $reply->intent,
                confidence: $reply->confidence,
                text: $reply->text,
                provider: $fallback->name().' (cadangan)',
                flaggedForHuman: $reply->flaggedForHuman,
                meta: $reply->meta + [
                    'fallback_dari' => $this->driverName(),
                    'alasan_cadangan' => $exception->getMessage(),
                ],
            );
        }
    }

    private function make(string $driver): AiProvider
    {
        return match ($driver) {
            'llm' => new LlmProvider($this->config['llm'] ?? []),
            'rule_based' => new RuleBasedProvider,
            default => throw new InvalidArgumentException("Driver AI tidak dikenal: {$driver}"),
        };
    }
}
