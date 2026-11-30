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
        $response->assertSee('Metode Bayar Toko');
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
}
