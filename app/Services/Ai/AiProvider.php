<?php

namespace App\Services\Ai;

/**
 * Kontrak penyedia AI.
 *
 * Implementasi yang tersedia:
 *   - Providers\LlmProvider        (OpenAI-compatible: apmix.ai, Groq, OpenRouter, Ollama)
 *   - Providers\RuleBasedProvider  (offline, tanpa internet — cadangan demo)
 *   - Providers\DialogflowProvider (menyusul bila kredensial Google tersedia)
 */
interface AiProvider
{
    /**
     * Analisis satu pesan pelanggan menjadi intent + keyakinan + balasan.
     *
     * @param  array{history?: array<int, array{role: string, content: string}>}  $context
     */
    public function detect(string $message, array $context = []): AiReply;

    /**
     * Nama teknis penyedia; disimpan di kolom messages.provider
     * supaya analitik bisa membandingkan performa antar penyedia.
     */
    public function name(): string;
}
