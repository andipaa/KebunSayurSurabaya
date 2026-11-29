<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN_CS)->first() ?? User::first();

        $articles = [
            [
                'title' => 'Tips Menyimpan Sayur Hidroponik Tahan 2 Minggu',
                'category' => 'Tips Dapur',
                'image' => '/images/gallery/IMG_3431.webp',
                'excerpt' => 'Jangan langsung dicuci sebelum masuk kulkas! Simak metode pembungkusan paper towel dan wadah kedap udara agar daun tetap renyah maksimal.',
                'body' => "Sayuran hidroponik seperti selada romaine, butterhead, dan kale memiliki kadar air dan kerenyahan yang sangat tinggi. Namun, jika disimpan sembarangan, daunnya mudah layu atau bahkan membusuk.\n\nBerikut tips terbaik dari petani Kebun Sayur Surabaya agar sayur Anda tetap segar tahan hingga 2 minggu:\n\n1. Jangan Potong Akar Terlalu Dini\nJika Anda membeli selada dengan akar utuh, biarkan akar tersebut tetap menempel. Akar berfungsi menahan cadangan cairan di batang selada.\n\n2. Jangan Dicuci Sebelum Disimpan\nKelembapan berlebih adalah musuh utama kesegaran daun. Cuci sayur hanya saat hendak dikonsumsi atau diolah.\n\n3. Balut dengan Tisu Dapur Kering (Paper Towel)\nBungkus pangkal batang dan daun dengan 1-2 lembar tisu dapur kering untuk menyerap kelembapan embun kulkas.\n\n4. Simpan di Kotak Kedap Udara\nMasukkan sayuran yang sudah dibalut tisu ke dalam wadah kedap udara, lalu tempatkan di laci crisper kulkas.\n\n5. Segarkan Kembali dengan Air Es\nJika daun mulai terlihat lemas, rendam pangkal batang di dalam semangkuk air es selama 10-15 menit agar kembali renyah seperti baru dipanen!",
                'is_published' => true,
                'published_at' => now()->subDays(2),
            ],
            [
                'title' => 'Mengapa Sayur Tanpa Pestisida Lebih Renyah & Manis?',
                'category' => 'Nutrisi & Rasa',
                'image' => '/images/gallery/hydroponics-vegetable-2021-09-02-14-59-39-utc-scaled-1.webp',
                'excerpt' => 'Tanaman yang tumbuh optimal di air kaya nutrisi menghasilkan gula alami lebih seimbang tanpa lapisan residu pestisida kimia sintetis yang getir.',
                'body' => "Banyak konsumen terkejut saat pertama kali mencicipi selada atau pakcoy hidroponik: rasanya lebih renyah, segar, dan ada semburat manis alami tanpa rasa pahit/getir tanah.\n\n1. Tanpa Tanah, Bersih dari Kontaminasi Parasit\nMedia tanam air tersirkulasi di pipa tertutup membuat tanaman terisolasi dari kontak tanah liar. Daun dan pangkal batang terbebas dari endapan lumpur serta telur cacing parasit.\n\n2. Tanpa Pestisida Kimia Sintetis Berbahaya\nDi Kebun Sayur Surabaya, pencegahan hama dilakukan dengan screen net (kelambu greenhouse tertutup). Tanaman tidak mengalami stres kimia akibat semprotan pestisida, sehingga metabolisme fotosintesis berjalan optimal.\n\n3. Nutrisi Terserap Maksimal & Presisi\nFormula nutrisi mikro dan makro diberikan secara terukur dan seimbang langsung ke akar. Hasilnya, dinding sel tanaman tumbuh lebih tebal dan kokoh, menciptakan tekstur 'kriuk' renyah yang tahan lama.\n\n4. Aman untuk MPASI Bayi & Konsumsi Mentah\nKebersihan yang terjamin menjadikan sayur hidroponik pilihan utama para ibu untuk menu MPASI buah hati serta salad segar siap saji.",
                'is_published' => true,
                'published_at' => now()->subDays(5),
            ],
            [
                'title' => 'Kunjungan Edukasi Green House Pelajar Surabaya',
                'category' => 'Kegiatan Kebun',
                'image' => '/images/gallery/IMG_20211014_133702-scaled.webp',
                'excerpt' => 'Mengenalkan generasi muda pada ketahanan pangan mandiri perkotaan dan praktik hidroponik ramah lingkungan di kebun Gayung Kebonsari.',
                'body' => "Kebun Sayur Surabaya membuka pintu selebar-lebarnya untuk kunjungan studi edukasi dari tingkat PAUD, SD, SMP, hingga komunitas urban farming.\n\nDalam kunjungan ini, peserta diajak langsung memahami:\n- Siklus hidup tanaman mulai dari benih di rockwool steril hingga meja tanam NFT.\n- Cara kerja nutrisi air terukur tanpa pestisida kimia sintetis.\n- Praktik langsung memanen selada dan menimbang hasil petikan sendiri.\n\nProgram ini bertujuan menumbuhkan kecintaan anak-anak pada sayuran hijau sejak dini sekaligus mempopulerkan ketahanan pangan mandiri berbasis lahan terbatas di perkotaan.",
                'is_published' => true,
                'published_at' => now()->subWeeks(1),
            ],
        ];

        foreach ($articles as $data) {
            Article::updateOrCreate(
                ['slug' => Str::slug($data['title'])],
                array_merge($data, ['author_id' => $admin?->id])
            );
        }
    }
}
