<?php

namespace App\Http\Controllers;

use App\Models\PaymentSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentSettingController extends Controller
{
    public function index(): View
    {
        $setting = PaymentSetting::current();

        $fontSansPresets = [
            'Plus Jakarta Sans', 'Inter', 'DM Sans', 'Manrope', 'Figtree', 'Instrument Sans',
            'Poppins', 'Nunito', 'Quicksand', 'Rubik', 'Outfit',
            'Lato', 'Open Sans', 'Roboto', 'Montserrat', 'Work Sans',
        ];

        $fontDisplayPresets = [
            'Fraunces', 'Playfair Display', 'Lora', 'Merriweather',
            'DM Serif Display', 'Cormorant Garamond', 'Bricolage Grotesque', 'Sora',
        ];

        return view('payment-settings.index', compact('setting', 'fontSansPresets', 'fontDisplayPresets'));
    }

    public function update(Request $request): RedirectResponse
    {
        $setting = PaymentSetting::current();

        $validated = $request->validate([
            'qris_merchant_name' => ['required', 'string', 'max:120'],
            'qris_nmid' => ['nullable', 'string', 'max:60'],
            'bca_account_no' => ['nullable', 'string', 'max:40'],
            'bca_account_name' => ['nullable', 'string', 'max:120'],
            'mandiri_account_no' => ['nullable', 'string', 'max:40'],
            'mandiri_account_name' => ['nullable', 'string', 'max:120'],
            'other_bank_info' => ['nullable', 'string', 'max:500'],
            'wa_number' => ['nullable', 'string', 'max:30'],
            'courier_cost' => ['required', 'numeric', 'min:0'],
            'delivery_hours' => ['required', 'string', 'max:100'],
            'operational_hours' => ['required', 'string', 'max:100'],
            'qris_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:5120'],
            'logo_path'  => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:3072'], // max 3MB
            'notif_sound' => ['nullable', 'file', 'mimes:mp3,wav,ogg,m4a,webm', 'max:2048'], // max 2MB
            'remove_notif_sound' => ['nullable', 'boolean'],
            'company_profile_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'], // max 10MB
            'maps_embed_url'      => ['nullable', 'url', 'max:2000'],
            'maps_directions_url' => ['nullable', 'url', 'max:500'],
            'font_form' => ['nullable', 'boolean'],
            'font_sans' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9][A-Za-z0-9 \-]*$/'],
            'font_display' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9][A-Za-z0-9 \-]*$/'],
            'font_display_follow_sans' => ['nullable', 'boolean'],
            'font_scope_public' => ['nullable', 'boolean'],
            'font_scope_admin' => ['nullable', 'boolean'],
            'font_scope_print' => ['nullable', 'boolean'],
        ]);

        // Font: rapikan spasi dan kosongkan display bila mitra memilih
        // "Ikuti Font Teks Utama".
        if (! empty($validated['font_sans'])) {
            $validated['font_sans'] = trim($validated['font_sans']);
        }

        if (array_key_exists('font_display', $validated)) {
            $validated['font_display'] = filled($validated['font_display'])
                ? trim($validated['font_display'])
                : null;
        }

        // Checkbox hanya terkirim saat dicentang, jadi scope dibaca dari request
        // hanya bila kartu font memang ikut tersubmit (ditandai font_form).
        if ($request->boolean('font_form')) {
            $validated['font_display_follow_sans'] = $request->boolean('font_display_follow_sans');
            $validated['font_scope_public'] = $request->boolean('font_scope_public');
            $validated['font_scope_admin'] = $request->boolean('font_scope_admin');
            $validated['font_scope_print'] = $request->boolean('font_scope_print');
        }

        unset($validated['font_form']);

        if ($request->hasFile('qris_image')) {
            $file = $request->file('qris_image');
            $path = $file->store('qris', 'public');
            $validated['qris_image'] = '/storage/' . $path;
        }

        if ($request->hasFile('logo_path')) {
            if (! empty($setting->logo_path)) {
                $oldPath = str_replace(['/storage/', 'storage/'], '', $setting->logo_path);
                if (\Illuminate\Support\Facades\Storage::disk('public')->exists($oldPath)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
                }
            }
            $file = $request->file('logo_path');
            $path = $file->store('branding', 'public');
            $validated['logo_path'] = '/storage/' . $path;
        }

        if ($request->hasFile('company_profile_pdf')) {
            $file = $request->file('company_profile_pdf');
            $path = $file->store('documents', 'public');
            $validated['company_profile_pdf'] = '/storage/' . $path;
        }

        // Nada notifikasi: hapus lama bila diminta atau diganti berkas baru.
        $hapusSuara = $request->boolean('remove_notif_sound');

        if ($hapusSuara || $request->hasFile('notif_sound')) {
            $this->hapusBerkasSuara($setting->notif_sound_path);
        }

        if ($request->hasFile('notif_sound')) {
            $path = $request->file('notif_sound')->store('sounds', 'public');
            $validated['notif_sound_path'] = '/storage/' . $path;
        } elseif ($hapusSuara) {
            $validated['notif_sound_path'] = null;
        }

        unset($validated['notif_sound'], $validated['remove_notif_sound']);

        $setting->update($validated);

        return back()->with('status', 'Pengaturan toko dan dokumen Company Profile berhasil diperbarui.');
    }

    /**
     * Hapus berkas nada notifikasi lama dari disk publik (abaikan jika tidak ada).
     */
    private function hapusBerkasSuara(?string $path): void
    {
        if (empty($path)) {
            return;
        }

        $clean = str_replace(['/storage/', 'storage/'], '', $path);

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($clean)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($clean);
        }
    }
}
