<?php

namespace Database\Seeders;

use App\Models\Gallery;
use Illuminate\Database\Seeder;

class GallerySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'title' => 'Panen Selada Hidroponik Renyah di Pagi Hari',
                'type' => 'video',
                'source_type' => 'youtube',
                'video_url' => 'https://www.youtube.com/watch?v=ScMzIvxBSi4',
                'embed_id' => 'ScMzIvxBSi4',
                'thumbnail' => '/images/gallery/hydroponics-vegetable-2021-09-02-14-59-39-utc-scaled-1.webp',
                'description' => 'Aktivitas pemetikan selada segar Wonocolo setiap pukul 06.00 WIB untuk menjaga kesegaran selada hingga ke meja makan pembeli.',
                'is_featured' => true,
                'is_active' => true,
                'order_column' => 1,
            ],
            [
                'title' => 'Keseruan Tour Edukasi & Pengenalan Sayur Sehat',
                'type' => 'video',
                'source_type' => 'instagram',
                'video_url' => 'https://www.instagram.com/reel/C-sample123/',
                'embed_id' => 'C-sample123',
                'thumbnail' => '/images/gallery/IMG_3431.webp',
                'description' => 'Kunjungan pelanggan dan edukasi cara memanen sayur langsung dari instalasi kebun kami di Surabaya.',
                'is_featured' => true,
                'is_active' => true,
                'order_column' => 2,
            ],
            [
                'title' => 'Update Suasana Greenhouse & Panen Siap Kirim',
                'type' => 'video',
                'source_type' => 'tiktok',
                'video_url' => 'https://www.tiktok.com/@kebunsayursurabaya/video/7123456789',
                'embed_id' => '7123456789',
                'thumbnail' => '/images/gallery/IMG_20211014_133702-scaled.webp',
                'description' => 'Live panen sayuran hidroponik bebas pestisida harian siap diantar langsung ke rumah Anda di Surabaya.',
                'is_featured' => true,
                'is_active' => true,
                'order_column' => 3,
            ],
            [
                'title' => 'Instalasi Hidroponik Aktif & Sirkulasi DFT Kebun',
                'type' => 'foto',
                'source_type' => 'file_foto',
                'media_path' => '/images/gallery/kebun-skrg.webp',
                'thumbnail' => '/images/gallery/kebun-skrg.webp',
                'description' => 'Sistem pipa sirkulasi tertutup DFT/NFT dengan nutrisi mikro terukur menjamin daun tumbuh tebal tanpa pestisida kimia sintetis.',
                'is_featured' => true,
                'is_active' => true,
                'order_column' => 4,
            ],
            [
                'title' => 'Suasana Asri Area Panen Sayur Daun',
                'type' => 'foto',
                'source_type' => 'file_foto',
                'media_path' => '/images/gallery/IMG_3347.webp',
                'thumbnail' => '/images/gallery/IMG_3347.webp',
                'description' => 'Lingkungan kebun yang bersih, terawat, dan terbuka untuk kunjungan pembelian sayur langsung petik.',
                'is_featured' => true,
                'is_active' => true,
                'order_column' => 5,
            ],
        ];

        foreach ($items as $data) {
            Gallery::updateOrCreate(
                ['title' => $data['title']],
                $data
            );
        }
    }
}
