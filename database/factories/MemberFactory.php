<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\Division;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $gender = fake()->randomElement(Gender::cases());
        $visions = [
            'Mewujudkan OSIS SMP Baitul Quran Yogyakarta yang berkarakter Qur’ani, disiplin, dan berprestasi.',
            'Menguatkan ukhuwah pelajar dan tata kelola organisasi siswa yang amanah dan transparan.',
            'Menghidupkan budaya literasi, tahfidz, dan kepedulian sosial di lingkungan sekolah.',
            'Mendorong kreativitas positif siswa melalui media dakwah dan kegiatan sekolah yang inspiratif.',
        ];
        $missions = [
            'Menggerakkan program kerja terstruktur yang bermanfaat bagi seluruh warga sekolah.',
            'Menyelenggarakan kajian pekanan, pembiasaan adab, dan agenda literasi pelajar.',
            'Mendokumentasikan seluruh kegiatan sekolah secara rapi dan berkelanjutan.',
            'Membangun kolaborasi aktif antara pengurus OSIS, guru pembina, dan siswa.',
        ];

        return [
            'division_id' => Division::factory(),
            'name' => function (array $attributes) use ($gender): string {
                $resolvedGender = $attributes['gender'] ?? $gender;

                if (! $resolvedGender instanceof Gender) {
                    $resolvedGender = Gender::from((string) $resolvedGender);
                }

                return $resolvedGender === Gender::Male
                    ? fake()->firstNameMale().' '.fake()->lastName()
                    : fake()->firstNameFemale().' '.fake()->lastName();
            },
            'gender' => $gender,
            'photo_path' => null,
            'vision_mission' => sprintf(
                "Visi: %s\nMisi: %s",
                fake()->randomElement($visions),
                fake()->randomElement($missions),
            ),
        ];
    }

    /**
     * Set the member gender to male (Ikhwan).
     */
    public function male(): static
    {
        return $this->state(fn (array $attributes): array => [
            'gender' => Gender::Male,
        ]);
    }

    /**
     * Set the member gender to female (Akhwat).
     */
    public function female(): static
    {
        return $this->state(fn (array $attributes): array => [
            'gender' => Gender::Female,
        ]);
    }

    /**
     * Assign a managed relative photo path on the public disk.
     */
    public function withPhoto(?string $path = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'photo_path' => $path ?? Member::mediaDirectory()->directory().'/'.Str::uuid()->toString().'.jpg',
        ]);
    }

    /**
     * Clear the member photo path.
     */
    public function withoutPhoto(): static
    {
        return $this->state(fn (array $attributes): array => [
            'photo_path' => null,
        ]);
    }
}
