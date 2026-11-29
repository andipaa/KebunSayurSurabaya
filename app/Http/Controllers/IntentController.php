<?php

namespace App\Http\Controllers;

use App\Enums\AnswerSource;
use App\Models\Intent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengelolaan FAQ & Intent.
 *
 * Perubahan di sini langsung berpengaruh pada cara Asisten AI menjawab:
 *   - `keywords`      -> deteksi saat mesin cadangan offline (RuleBasedProvider)
 *   - `answer_source` -> apakah kalimatnya diambil dari database atau disusun AI
 *   - `label`         -> tampil di halaman analitik
 *
 * Inilah jalur bagi Admin CS untuk menambah jawaban baru tanpa menyentuh kode.
 */
class IntentController extends Controller
{
    public function index(): View
    {
        return view('intents', [
            'intents' => Intent::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Intent::create($this->payload($request));

        return back()->with('status', 'Intent baru berhasil ditambahkan.');
    }

    public function update(Request $request, Intent $intent): RedirectResponse
    {
        $intent->update($this->payload($request, $intent));

        return back()->with('status', "Intent \"{$intent->label}\" berhasil diperbarui.");
    }

    public function destroy(Intent $intent): RedirectResponse
    {
        $label = $intent->label;
        $intent->delete();

        return back()->with('status', "Intent \"{$label}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request, ?Intent $intent = null): array
    {
        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/',
                Rule::unique('intents', 'name')->ignore($intent?->id),
            ],
            'label' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'keywords' => ['nullable', 'string', 'max:1000'],
            'sample_utterances' => ['nullable', 'string', 'max:2000'],
            'answer_source' => ['required', Rule::in(AnswerSource::values())],
            // `required_if` dipakai (bukan closure) karena aturan ini bersifat
            // IMPLICIT: ia tetap dijalankan walau nilainya null. Closure biasa
            // akan dilewati begitu sebuah field ditandai `nullable`, sebab
            // ConvertEmptyStringsToNull membuat "" menjadi null lebih dulu.
            'response_template' => [
                'nullable', 'required_if:answer_source,'.AnswerSource::Templat->value,
                'string', 'max:1000',
            ],
        ], [
            'name.regex' => 'Nama intent hanya boleh huruf kecil, angka, dan garis bawah (contoh: cek_stok).',
            'answer_source.required' => 'Pilih sumber jawaban untuk intent ini.',
            'response_template.required_if' => 'Isi templat jawaban dulu, atau ubah sumber jawaban menjadi "Disusun AI".',
        ]);

        return [
            'name' => $validated['name'],
            'label' => $validated['label'],
            'description' => $validated['description'] ?? null,
            'keywords' => $this->split($validated['keywords'] ?? '', ','),
            'sample_utterances' => $this->split($validated['sample_utterances'] ?? '', "\n"),
            'response_template' => $validated['response_template'] ?? null,
            'answer_source' => $validated['answer_source'],
            'is_active' => $request->boolean('is_active'),
        ];
    }

    /**
     * Pecah input teks menjadi array bersih.
     *
     * @return array<int, string>
     */
    private function split(string $value, string $separator): array
    {
        return collect(explode($separator, $value))
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
