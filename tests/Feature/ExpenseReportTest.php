<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExpenseReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_view_and_create_expense(): void
    {
        Storage::fake('public');

        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $response = $this->actingAs($kasir)->get('/kasir/pengeluaran');
        $response->assertOk();
        $response->assertSee('Pengeluaran Kas Toko');

        $file = UploadedFile::fake()->create('nota_pupuk.jpg', 150, 'image/jpeg');

        $responseStore = $this->actingAs($kasir)->post('/kasir/pengeluaran', [
            'category' => Expense::CATEGORY_PUPUK,
            'amount' => 75000,
            'spent_at' => today()->toDateString(),
            'description' => 'Beli pupuk nutrisi AB Mix 5 liter',
            'receipt_proof' => $file,
        ]);

        $responseStore->assertRedirect();
        $this->assertDatabaseHas('expenses', [
            'category' => Expense::CATEGORY_PUPUK,
            'amount' => 75000,
            'description' => 'Beli pupuk nutrisi AB Mix 5 liter',
        ]);
    }

    public function test_cashier_can_delete_expense(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $expense = Expense::create([
            'user_id' => $kasir->id,
            'category' => Expense::CATEGORY_OPERASIONAL,
            'amount' => 20000,
            'spent_at' => today()->toDateString(),
            'description' => 'Bensin kurir kirim COD',
        ]);

        $response = $this->actingAs($kasir)->delete('/kasir/pengeluaran/' . $expense->id);
        $response->assertRedirect();
        $this->assertSoftDeleted('expenses', ['id' => $expense->id]);
    }

    public function test_report_calculates_omzet_expense_and_net_cashflow(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $product = Product::create([
            'sku' => 'BYM-001',
            'name' => 'Bayam Hijau',
            'category' => 'Sayuran Daun',
            'price' => 10000,
            'stock' => 50,
            'unit' => 'pack',
            'pack_size_gram' => 250,
            'is_active' => true,
        ]);

        // Buat order lunas
        $order = Order::create([
            'invoice_no' => 'INV-20261123-0001',
            'status' => Order::STATUS_PAID,
            'payment_method' => 'tunai',
            'subtotal' => 50000,
            'total' => 50000,
            'paid' => 50000,
            'change' => 0,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 10000,
            'qty' => 5,
            'unit' => 'pack',
            'subtotal' => 50000,
        ]);

        // Buat expense hari ini
        Expense::create([
            'user_id' => $kasir->id,
            'category' => Expense::CATEGORY_PACKING,
            'amount' => 15000,
            'spent_at' => today()->toDateString(),
            'description' => 'Beli plastik klip sayur',
        ]);

        $response = $this->actingAs($kasir)->get('/kasir/laporan?tanggal=' . today()->toDateString());
        $response->assertOk();
        $response->assertSee('Laporan Kasir &amp; Arus Kas', false);
        $response->assertSee('Top 5 Sayur Terlaris');
        $response->assertSee('Tren Arus Kas 7 Hari');
        $response->assertSee('Rp50.000'); // Omzet
        $response->assertSee('15.000'); // Pengeluaran
        $response->assertSee('35.000'); // Kas bersih

        // Uji cetak PDF kasir
        $printResponse = $this->actingAs($kasir)->get('/kasir/laporan/cetak-pdf?dari=' . today()->toDateString() . '&sampai=' . today()->toDateString());
        $printResponse->assertOk();
        $printResponse->assertSee('Laporan Keuangan Penjualan &amp; Arus Kas', false);
        $printResponse->assertSee('PT. KEBUN SAYUR SURABAYA');

        // Uji ekspor CSV kasir
        $csvResponse = $this->actingAs($kasir)->get('/kasir/laporan/export-csv?dari=' . today()->toDateString() . '&sampai=' . today()->toDateString());
        $csvResponse->assertOk();
        $this->assertEquals('text/csv; charset=UTF-8', $csvResponse->headers->get('Content-Type'));
    }
}
