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

        return view('payment-settings.index', compact('setting'));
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
            'courier_cost' => ['required', 'numeric', 'min:0'],
            'delivery_hours' => ['required', 'string', 'max:100'],
            'operational_hours' => ['required', 'string', 'max:100'],
            'qris_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:5120'],
            'logo_path'  => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:3072'], // max 3MB
            'company_profile_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'], // max 10MB
            'maps_embed_url'      => ['nullable', 'url', 'max:2000'],
            'maps_directions_url' => ['nullable', 'url', 'max:500'],
        ]);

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

        $setting->update($validated);

        return back()->with('status', 'Pengaturan toko dan dokumen Company Profile berhasil diperbarui.');
    }
}
