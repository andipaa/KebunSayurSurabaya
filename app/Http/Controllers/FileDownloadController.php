<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class FileDownloadController extends Controller
{
    /**
     * Tampilkan berkas (inline preview) dari storage public secara aman.
     * Mengatasi keterbatasan InfinityFree/Shared hosting yang tidak mendukung symlink Linux.
     */
    public function view(Request $request, string $path): Response
    {
        return $this->serveFile($path, false);
    }

    /**
     * Unduh berkas aman dari storage public (attachment download).
     * Mencegah path traversal dengan hanya mengizinkan path di storage/app/public.
     */
    public function download(Request $request): BinaryFileResponse
    {
        $path = $request->query('path');
        if (! $path || ! is_string($path)) {
            abort(400, 'Parameter path diperlukan.');
        }

        return $this->serveFile($path, true);
    }

    private function serveFile(string $path, bool $asDownload): BinaryFileResponse
    {
        // Hapus prefix '/storage/', 'storage/', '/berkas/', atau 'berkas/'
        $clean = preg_replace('#^/?(storage|berkas)/#', '', $path);

        // Coba storage/app/public dulu (lokal / server dengan symlink)
        // Fallback ke public/storage (shared hosting InfinityFree yang file-nya di-deploy langsung)
        $candidates = [
            storage_path('app/public/' . $clean),
            public_path('storage/' . $clean),
        ];

        $realPath = null;
        $publicRoot = null;

        foreach ($candidates as $candidate) {
            $r = realpath($candidate);
            if ($r && file_exists($r)) {
                $realPath = $r;
                // Pastikan tidak ada path traversal dari root kandidat
                $root = realpath(dirname(str_replace($clean, '', $candidate)));
                if ($root && str_starts_with($r, $root)) {
                    $publicRoot = $root;
                    break;
                }
            }
        }

        if (! $realPath || ! $publicRoot) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        $filename = basename($realPath);

        if ($asDownload) {
            return response()->download($realPath, $filename);
        }

        $mime = mime_content_type($realPath) ?: 'application/octet-stream';

        return response()->file($realPath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }
}
