<?php

namespace App\Services\WhatsApp;

use App\Models\Order;
use App\Models\PaymentSetting;

/**
 * Penyusun pesan WhatsApp untuk konfirmasi pesanan.
 *
 * Catatan: sistem TIDAK mengirim pesan secara otomatis dari nomor pelanggan.
 * WhatsApp mewajibkan pemilik akun menekan tombol kirim, sehingga service ini
 * hanya membangun tautan wa.me dengan teks pesanan yang sudah terisi lengkap.
 */
class WhatsAppService
{
    /**
     * Normalisasi nomor telepon Indonesia ke format internasional tanpa tanda baca.
     * Contoh: 0812-3456-7890 -> 6281234567890
     */
    public function normalizePhone(?string $nomor): string
    {
        $bersih = preg_replace('/\D+/', '', (string) $nomor);

        if ($bersih === '') {
            return '';
        }

        if (str_starts_with($bersih, '0')) {
            return '62' . substr($bersih, 1);
        }

        if (str_starts_with($bersih, '8')) {
            return '62' . $bersih;
        }

        if (str_starts_with($bersih, '620')) {
            return '62' . substr($bersih, 3);
        }

        return $bersih;
    }

    /**
     * Teks rincian pesanan yang akan dikirim pelanggan ke WhatsApp toko.
     */
    public function orderRecap(Order $order): string
    {
        $order->loadMissing('items');

        $baris = [];

        $baris[] = 'Halo Kebun Sayur Surabaya, saya mau konfirmasi pesanan:';
        $baris[] = '';
        $baris[] = 'No. Pesanan : ' . $order->invoice_no;
        $baris[] = 'Nama        : ' . ($order->customer_name ?: '-');
        $baris[] = 'No. HP      : ' . ($order->phone ?: '-');
        $baris[] = '';
        $baris[] = 'Rincian pesanan:';

        foreach ($order->items as $index => $item) {
            $qty = rtrim(rtrim(number_format((float) $item->qty, 2, ',', '.'), '0'), ',');
            $harga = number_format((float) $item->price, 0, ',', '.');
            $subtotal = number_format((float) $item->subtotal, 0, ',', '.');

            $baris[] = sprintf(
                '%d. %s — %s %s x Rp%s = Rp%s',
                $index + 1,
                $item->product_name,
                $qty,
                $item->unit,
                $harga,
                $subtotal
            );
        }

        $baris[] = '';

        if ((float) $order->discount > 0) {
            $baris[] = 'Subtotal  : Rp' . number_format((float) $order->subtotal, 0, ',', '.');
            $baris[] = 'Diskon    : -Rp' . number_format((float) $order->discount, 0, ',', '.');
        }

        if ((float) $order->shipping_cost > 0) {
            $baris[] = 'Ongkir    : Rp' . number_format((float) $order->shipping_cost, 0, ',', '.');
        }

        $baris[] = 'Total     : Rp' . number_format((float) $order->total, 0, ',', '.');
        $baris[] = '';
        $baris[] = 'Metode bayar : ' . $this->paymentLabel($order->payment_method);
        $baris[] = 'Pengiriman   : ' . ($order->shipping_type === 'pickup'
            ? 'Ambil sendiri di Kebun Wonocolo'
            : 'Diantar kurir');

        if ($order->shipping_type !== 'pickup' && ! empty($order->shipping_address)) {
            $baris[] = 'Alamat       : ' . $order->shipping_address;
        }

        if (! empty($order->note)) {
            $baris[] = 'Catatan      : ' . $order->note;
        }

        $baris[] = '';
        $baris[] = 'Mohon dikonfirmasi. Terima kasih.';

        return implode("\n", $baris);
    }

    /**
     * Tautan wa.me menuju WhatsApp toko dengan teks pesanan sudah terisi.
     */
    public function waLink(Order $order, ?string $nomorToko = null): string
    {
        $tujuan = $this->normalizePhone($nomorToko ?: PaymentSetting::current()->waNumber());

        return 'https://wa.me/' . $tujuan . '?text=' . rawurlencode($this->orderRecap($order));
    }

    /**
     * Label metode pembayaran yang ramah dibaca.
     */
    private function paymentLabel(?string $metode): string
    {
        return match ($metode) {
            'tunai' => 'Tunai',
            'qris' => 'QRIS',
            'transfer' => 'Transfer Bank',
            default => $metode ? ucfirst((string) $metode) : '-',
        };
    }
}
