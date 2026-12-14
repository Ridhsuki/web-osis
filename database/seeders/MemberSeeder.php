<?php

namespace Database\Seeders;

use App\Enums\Gender;
use App\Models\Division;
use App\Models\Member;
use Illuminate\Database\Seeder;

class MemberSeeder extends Seeder
{
    /**
     * Seed the prototype OSIS members across the four divisions.
     */
    public function run(): void
    {
        if (! DemoContentSeeder::shouldSeed()) {
            return;
        }

        $members = [
            [
                'division' => 'Badan Pengurus Harian (BPH)',
                'name' => 'Muhammad Rayyan Al-Fatih',
                'gender' => Gender::Male,
                'asset' => 'member-male.jpg',
                'target' => 'demo-member-1.jpg',
                'vision_mission' => "Visi: Mewujudkan OSIS SMP Baitul Quran Yogyakarta yang berkarakter Qur’ani, disiplin, dan berprestasi.\nMisi: Memperkuat ukhuwah antar siswa serta mengoptimalkan program kerja yang bermanfaat bagi seluruh warga sekolah.",
            ],
            [
                'division' => 'Badan Pengurus Harian (BPH)',
                'name' => 'Aisyah Humaira Azzahra',
                'gender' => Gender::Female,
                'asset' => 'member-female.jpg',
                'target' => 'demo-member-2.jpg',
                'vision_mission' => "Visi: Tata kelola administrasi dan kesekretariatan OSIS SMP Baitul Quran Yogyakarta yang rapi dan akuntabel.\nMisi: Mendokumentasikan seluruh agenda sekolah dan laporan kegiatan secara tertib dan transparan.",
            ],
            [
                'division' => 'Divisi Keagamaan & Tahfidz Al-Qur’an',
                'name' => 'Zaidan Hakim Pratama',
                'gender' => Gender::Male,
                'asset' => 'member-male.jpg',
                'target' => 'demo-member-3.jpg',
                'vision_mission' => "Visi: Menghidupkan budaya cinta Al-Qur’an dan adab Islami di lingkungan SMP Baitul Quran Yogyakarta.\nMisi: Menyelenggarakan tasmi’ pekanan, kajian keislaman remaja, dan pembiasaan ibadah berjamaah.",
            ],
            [
                'division' => 'Divisi Pendidikan, Literasi & Prestasi',
                'name' => 'Nayla Salsabila Putri',
                'gender' => Gender::Female,
                'asset' => 'member-female.jpg',
                'target' => 'demo-member-4.jpg',
                'vision_mission' => "Visi: Mendorong budaya literasi, riset muda, dan prestasi akademik siswa SMP Baitul Quran Yogyakarta.\nMisi: Mengadakan klub belajar sains dan bahasa, pojok baca kelas, serta pelatihan olimpiade.",
            ],
            [
                'division' => 'Divisi Humas, Media & Kreativitas Siswa',
                'name' => 'Fathan Mubarak',
                'gender' => Gender::Male,
                'asset' => 'member-male.jpg',
                'target' => 'demo-member-5.jpg',
                'vision_mission' => "Visi: Menjadikan media OSIS SMP Baitul Quran Yogyakarta sebagai sarana syiar positif dan informasi sekolah.\nMisi: Mengelola mading sekolah, dokumentasi foto video kegiatan, dan publikasi prestasi siswa.",
            ],
            [
                'division' => 'Divisi Keagamaan & Tahfidz Al-Qur’an',
                'name' => 'Khadijah Nurul Izzah',
                'gender' => Gender::Female,
                'asset' => 'member-female.jpg',
                'target' => 'demo-member-6.jpg',
                'vision_mission' => "Visi: Membina akhlakul karimah dan semangat murojaah hafalan siswi akhwat SMP Baitul Quran Yogyakarta.\nMisi: Menggerakkan halaqah murojaah pagi dan peringatan hari besar Islam yang inspiratif.",
            ],
            [
                'division' => 'Divisi Pendidikan, Literasi & Prestasi',
                'name' => 'Rafa Aditya Nugraha',
                'gender' => Gender::Male,
                'asset' => 'member-male.jpg',
                'target' => 'demo-member-7.jpg',
                'vision_mission' => "Visi: Mencetak pelajar SMP Baitul Quran Yogyakarta yang siap berkompetisi di tingkat kota hingga nasional.\nMisi: Mengkoordinasikan bimbingan lomba akademik, pidato bahasa Arab-Inggris, dan karya tulis.",
            ],
            [
                'division' => 'Divisi Humas, Media & Kreativitas Siswa',
                'name' => 'Zahra Aliyah Rahma',
                'gender' => Gender::Female,
                'asset' => 'member-female.jpg',
                'target' => 'demo-member-8.jpg',
                'vision_mission' => "Visi: Mengembangkan bakat seni Islami, desain grafis, dan jurnalistik pelajar.\nMisi: Menerbitkan buletin berkala OSIS dan menyelenggarakan pentas kreativitas akhir semester.",
            ],
        ];

        $divisionsByKey = Division::query()->get()->keyBy('name_key');

        $hasMissingDivision = collect($members)->contains(
            fn (array $item): bool => ! $divisionsByKey->has(Division::normalizeNameKey($item['division'])),
        );

        if ($hasMissingDivision) {
            $this->call(DivisionSeeder::class);
            $divisionsByKey = Division::query()->get()->keyBy('name_key');
        }

        foreach ($members as $item) {
            $division = $divisionsByKey->get(Division::normalizeNameKey($item['division']));

            if (! $division instanceof Division) {
                continue;
            }

            $photoPath = DemoContentSeeder::copyAssetToPublicDisk(
                $item['asset'],
                Member::mediaDirectory(),
                $item['target'],
            );

            Member::query()->firstOrCreate(
                [
                    'division_id' => $division->id,
                    'name' => $item['name'],
                ],
                [
                    'gender' => $item['gender'],
                    'photo_path' => $photoPath,
                    'vision_mission' => $item['vision_mission'],
                ],
            );
        }
    }
}
