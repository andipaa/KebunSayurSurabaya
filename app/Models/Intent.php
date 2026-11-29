<?php

namespace App\Models;

use App\Enums\AnswerSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Intent extends Model
{
    protected $fillable = [
        'name',
        'label',
        'description',
        'keywords',
        'sample_utterances',
        'response_template',
        'answer_source',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'sample_utterances' => 'array',
            'answer_source' => AnswerSource::class,
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Sumber jawaban efektif. Baris lama yang belum punya `answer_source`
     * diperlakukan seperti templat biasa agar tidak ada jawaban kosong.
     */
    public function answerSource(): AnswerSource
    {
        return $this->answer_source ?? AnswerSource::Templat;
    }

    /**
     * Kalimat pasti yang harus dipakai apa adanya (bila ada).
     * Null berarti sumber ini tidak punya kalimat tetap dari database.
     */
    public function authoritativeAnswer(): ?string
    {
        return match ($this->answerSource()) {
            AnswerSource::Templat => $this->usableTemplate(),
            default => null,
        };
    }

    /**
     * Templat yang benar-benar bisa ditampilkan (bukan sekadar tidak null,
     * tetapi juga tidak kosong/spasi) — pagar agar kita tidak pernah menimpa
     * jawaban AI dengan teks kosong.
     */
    public function usableTemplate(): ?string
    {
        $template = trim((string) $this->response_template);

        return $template === '' ? null : $template;
    }
}
