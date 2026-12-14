<?php

namespace Database\Seeders;

use App\Models\NewsArticle;
use Illuminate\Database\Seeder;

class NewsArticleSeeder extends Seeder
{
    /**
     * Seed the prototype OSIS news articles.
     */
    public function run(): void
    {
        if (! DemoContentSeeder::shouldSeed()) {
            return;
        }

        $articles = [
            [
                'title' => 'Pelantikan Pengurus OSIS SMP Baitul Quran Yogyakarta Masa Bakti 2026/2027',
                'slug' => 'pelantikan-pengurus-osis-smp-baitul-quran-yogyakarta-masa-bakti-2026-2027',
                'content' => "SMP Baitul Quran Yogyakarta secara resmi melantik jajaran pengurus OSIS masa bakti 2026/2027 dalam upacara khidmat di lapangan utama sekolah. Dalam sambutannya, Kepala Sekolah berpesan agar seluruh pengurus ikhwan dan akhwat menjadi teladan dalam kedisiplinan, akhlak mulia, serta penjagaan hafalan Al-Qur’an.\n\nSetelah prosesi ikrar jabatan, seluruh divisi langsung menggelar rapat kerja perdana untuk menyelaraskan program unggulan satu tahun ke depan yang berfokus pada penguatan karakter Qur’ani, budaya literasi, dan kreativitas pelajar.",
                'target' => 'demo-news-1.jpg',
                'published_date' => '2026-02-24',
            ],
            [
                'title' => 'Semarak Musabaqah Hifdzil Qur’an & Festival Literasi Pelajar Yogyakarta',
                'slug' => 'semarak-musabaqah-hifdzil-quran-festival-literasi-pelajar-yogyakarta',
                'content' => "Divisi Keagamaan bersama Divisi Pendidikan OSIS SMP Baitul Quran Yogyakarta sukses menyelenggarakan Musabaqah Hifdzil Qur’an (MHQ) internal dan Festival Literasi Siswa. Kegiatan ini diikuti oleh perwakilan seluruh kelas VII, VIII, dan IX dengan penuh antusias.\n\nSelain cabang sambung ayat dan tilawah, para siswa juga menampilkan karya resensi buku, kaligrafi kontemporer, serta pidato tiga bahasa. Kegiatan ini bertujuan menumbuhkan kepercayaan diri siswa sekaligus menjaga semangat murojaah harian.",
                'target' => 'demo-news-2.jpg',
                'published_date' => '2026-02-16',
            ],
            [
                'title' => 'Bakti Sosial Jum’at Berkah OSIS SMP Baitul Quran untuk Masyarakat Sekitar',
                'slug' => 'bakti-sosial-jumat-berkah-osis-smp-baitul-quran-untuk-masyarakat-sekitar',
                'content' => "Sebagai wujud kepedulian sosial dan pengamalan nilai-nilai Al-Qur’an, OSIS SMP Baitul Quran Yogyakarta menyalurkan ratusan paket sembako dan santunan pendidikan kepada warga sekitar lingkungan sekolah di Yogyakarta.\n\nProgram Jum’at Berkah ini dihimpun dari infak rutin siswa, guru, dan wali murid, kemudian dikemas serta didistribusikan secara tertib oleh panitia OSIS.",
                'target' => 'demo-news-3.jpg',
                'published_date' => '2026-02-05',
            ],
            [
                'title' => 'Latihan Dasar Kepemimpinan Siswa (LDKS) Pengurus OSIS Baitul Quran',
                'slug' => 'latihan-dasar-kepemimpinan-siswa-ldks-pengurus-osis-baitul-quran',
                'content' => "Guna membekali keterampilan manajemen organisasi, komunikasi publik, dan kerja sama tim, seluruh anggota OSIS SMP Baitul Quran Yogyakarta mengikuti Latihan Dasar Kepemimpinan Siswa (LDKS) selama dua hari.\n\nPara peserta mendapatkan materi penyusunan proposal kegiatan, tata persuratan, pemecahan masalah, serta simulasi kepemimpinan lapangan yang dipandu oleh pembina OSIS.",
                'target' => 'demo-news-4.jpg',
                'published_date' => '2026-01-25',
            ],
            [
                'title' => 'Peluncuran Portal Digital & Mading Kreatif OSIS SMP Baitul Quran Yogyakarta',
                'slug' => 'peluncuran-portal-digital-mading-kreatif-osis-smp-baitul-quran-yogyakarta',
                'content' => 'Divisi Humas, Media & Kreativitas Siswa resmi meluncurkan sistem informasi digital OSIS SMP Baitul Quran Yogyakarta untuk memudahkan siswa, guru, dan orang tua mengakses jadwal kegiatan, struktur divisi, serta dokumentasi prestasi sekolah secara transparan dan modern.',
                'target' => 'demo-news-5.jpg',
                'published_date' => '2026-01-14',
            ],
        ];

        foreach ($articles as $article) {
            $imagePath = DemoContentSeeder::copyAssetToPublicDisk(
                'news-cover.jpg',
                NewsArticle::mediaDirectory(),
                $article['target'],
            );

            NewsArticle::query()->firstOrCreate(
                ['slug' => $article['slug']],
                [
                    'title' => $article['title'],
                    'content' => $article['content'],
                    'image_path' => $imagePath,
                    'published_date' => $article['published_date'],
                ],
            );
        }
    }
}
