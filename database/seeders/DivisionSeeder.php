<?php

namespace Database\Seeders;

use App\Models\Division;
use Illuminate\Database\Seeder;

class DivisionSeeder extends Seeder
{
    /**
     * Seed the prototype OSIS divisions.
     */
    public function run(): void
    {
        if (! DemoContentSeeder::shouldSeed()) {
            return;
        }

        $divisions = [
            ['name' => 'Badan Pengurus Harian (BPH)', 'sort_order' => 1],
            ['name' => 'Divisi Keagamaan & Tahfidz Al-Qur’an', 'sort_order' => 2],
            ['name' => 'Divisi Pendidikan, Literasi & Prestasi', 'sort_order' => 3],
            ['name' => 'Divisi Humas, Media & Kreativitas Siswa', 'sort_order' => 4],
        ];

        foreach ($divisions as $division) {
            $exists = Division::query()
                ->where('name_key', Division::normalizeNameKey($division['name']))
                ->exists();

            if (! $exists) {
                Division::query()->create($division);
            }
        }
    }
}
