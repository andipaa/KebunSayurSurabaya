<?php

namespace Tests\Feature;

use App\Models\PaymentSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_view_payment_settings_page(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $response = $this->actingAs($kasir)->get('/kasir/metode-bayar');

        $response->assertOk();
        $response->assertSee('Pengaturan Toko');
        $response->assertSee('QRIS Toko');
    }

    public function test_cashier_can_update_payment_settings_and_upload_qris(): void
    {
        Storage::fake('public');

        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $file = UploadedFile::fake()->create('my_qris.jpg', 200, 'image/jpeg');

        $response = $this->actingAs($kasir)->put('/kasir/metode-bayar', [
            'qris_merchant_name' => 'KEBUN SAYUR SURABAYA PUSAT',
            'qris_nmid' => 'ID999988887777',
            'bca_account_no' => '541-098-7654',
            'bca_account_name' => 'Kebun Sayur Official',
            'mandiri_account_no' => '142-00-1111-2222',
            'mandiri_account_name' => 'Kebun Sayur Official',
            'other_bank_info' => 'GoPay 08123456789',
            'courier_cost' => 0,
            'delivery_hours' => '05.00 – 10.00 WIB',
            'operational_hours' => 'Senin – Sabtu : 07.00 – 17.00 WIB',
            'qris_image' => $file,
        ]);

        $response->assertRedirect();
        $setting = PaymentSetting::current();

        $this->assertEquals('KEBUN SAYUR SURABAYA PUSAT', $setting->qris_merchant_name);
        $this->assertEquals('541-098-7654', $setting->bca_account_no);
        $this->assertStringContainsString('/storage/qris/', $setting->qris_image);
    }

    public function test_cashier_can_upload_company_profile_pdf(): void
    {
        Storage::fake('public');

        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $pdf = UploadedFile::fake()->create('Company-Profile-2026.pdf', 500, 'application/pdf');

        $response = $this->actingAs($kasir)->put('/kasir/metode-bayar', [
            'qris_merchant_name' => 'KEBUN SAYUR SURABAYA',
            'courier_cost' => 0,
            'delivery_hours' => '05.00 – 10.00 WIB',
            'operational_hours' => 'Senin – Sabtu : 07.00 – 17.00 WIB',
            'company_profile_pdf' => $pdf,
        ]);

        $response->assertRedirect();
        $setting = PaymentSetting::current();

        $this->assertNotNull($setting->company_profile_pdf);
        $this->assertStringContainsString('/storage/documents/', $setting->companyProfileUrl());
    }

    public function test_cashier_can_upload_custom_brand_logo(): void
    {
        Storage::fake('public');

        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $logo = UploadedFile::fake()->create('brand_logo.png', 300, 'image/png');

        $response = $this->actingAs($kasir)->put('/kasir/metode-bayar', [
            'qris_merchant_name' => 'KEBUN SAYUR SURABAYA',
            'courier_cost' => 0,
            'delivery_hours' => '05.00 – 10.00 WIB',
            'operational_hours' => 'Senin – Sabtu : 07.00 – 17.00 WIB',
            'logo_path' => $logo,
        ]);

        $response->assertRedirect();
        $setting = PaymentSetting::current();

        $this->assertNotNull($setting->logo_path);
        $this->assertStringContainsString('/storage/branding/', $setting->logoUrl());
    }

    public function test_cashier_can_upload_notification_sound(): void
    {
        Storage::fake('public');

        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $sound = UploadedFile::fake()->create('notif-toko.mp3', 120, 'audio/mpeg');

        $response = $this->actingAs($kasir)->put('/kasir/metode-bayar', [
            'qris_merchant_name' => 'KEBUN SAYUR SURABAYA',
            'courier_cost' => 0,
            'delivery_hours' => '05.00 – 10.00 WIB',
            'operational_hours' => 'Senin – Sabtu : 07.00 – 17.00 WIB',
            'notif_sound' => $sound,
        ]);

        $response->assertRedirect();
        $setting = PaymentSetting::current();

        $this->assertNotNull($setting->notif_sound_path);
        $this->assertStringContainsString('/storage/sounds/', $setting->notif_sound_path);
        $this->assertStringContainsString('/berkas/', $setting->notifSoundUrl());
    }

    public function test_cashier_can_remove_notification_sound(): void
    {
        Storage::fake('public');

        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        Storage::disk('public')->put('sounds/lama.mp3', 'dummy');

        $setting = PaymentSetting::current();
        $setting->update(['notif_sound_path' => '/storage/sounds/lama.mp3']);

        $response = $this->actingAs($kasir)->put('/kasir/metode-bayar', [
            'qris_merchant_name' => 'KEBUN SAYUR SURABAYA',
            'courier_cost' => 0,
            'delivery_hours' => '05.00 – 10.00 WIB',
            'operational_hours' => 'Senin – Sabtu : 07.00 – 17.00 WIB',
            'remove_notif_sound' => '1',
        ]);

        $response->assertRedirect();

        $this->assertNull($setting->fresh()->notif_sound_path);
        $this->assertNull($setting->fresh()->notifSoundUrl());
        Storage::disk('public')->assertMissing('sounds/lama.mp3');
    }

    public function test_payment_settings_page_shows_search_and_sound_section(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $response = $this->actingAs($kasir)->get('/kasir/metode-bayar');

        $response->assertOk();
        $response->assertSee('Cari pengaturan');
        $response->assertSee('Nada Notifikasi Panel');
        $response->assertSee('Font &amp; Tipografi Web', false);
        $response->assertSee('id="font_sans"', false);
        $response->assertSee('id="font_display"', false);
        $response->assertSee('Lainnya — ketik nama font sendiri', false);
    }

    public function test_cashier_can_update_font_settings_and_scopes(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $response = $this->actingAs($kasir)->put('/kasir/metode-bayar', [
            'qris_merchant_name' => 'KEBUN SAYUR SURABAYA',
            'courier_cost' => 0,
            'delivery_hours' => '05.00 – 10.00 WIB',
            'operational_hours' => 'Senin – Sabtu : 07.00 – 17.00 WIB',
            'font_form' => 1,
            'font_sans' => 'Poppins',
            'font_display' => 'Playfair Display',
            'font_scope_public' => 1,
        ]);

        $response->assertRedirect();

        $setting = PaymentSetting::current();

        $this->assertSame('Poppins', $setting->font_sans);
        $this->assertSame('Playfair Display', $setting->font_display);
        $this->assertTrue($setting->font_scope_public);
        $this->assertFalse($setting->font_scope_admin);
        $this->assertFalse($setting->font_scope_print);

        $url = $setting->fontStylesheetUrl();
        $this->assertStringContainsString('poppins', $url);
        $this->assertStringContainsString('playfair-display', $url);
        $this->assertStringContainsString("'Poppins'", $setting->fontSansStack());
    }

    public function test_font_display_can_follow_main_font(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $this->actingAs($kasir)->put('/kasir/metode-bayar', [
            'qris_merchant_name' => 'KEBUN SAYUR SURABAYA',
            'courier_cost' => 0,
            'delivery_hours' => '05.00 – 10.00 WIB',
            'operational_hours' => 'Senin – Sabtu : 07.00 – 17.00 WIB',
            'font_form' => 1,
            'font_sans' => 'Inter',
            'font_display' => '',
            'font_display_follow_sans' => 1,
        ])->assertRedirect();

        $setting = PaymentSetting::current();

        $this->assertNull($setting->font_display);
        $this->assertTrue($setting->font_display_follow_sans);
        $this->assertNull($setting->fontDisplayName());
        $this->assertSame($setting->fontSansStack(), $setting->fontDisplayStack());
    }

    public function test_invalid_font_name_is_rejected(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $this->actingAs($kasir)->put('/kasir/metode-bayar', [
            'qris_merchant_name' => 'KEBUN SAYUR SURABAYA',
            'courier_cost' => 0,
            'delivery_hours' => '05.00 – 10.00 WIB',
            'operational_hours' => 'Senin – Sabtu : 07.00 – 17.00 WIB',
            'font_form' => 1,
            'font_sans' => 'Poppins; background:red',
        ])->assertSessionHasErrors('font_sans');
    }
}
