<?php

use App\Actions\Media\ResolveImageUrl;
use App\Actions\Media\StoreImage;
use App\Enums\Gender;
use App\Enums\MediaDirectory;
use App\Models\Division;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot access any admin member endpoint', function () {
    $division = Division::factory()->create(['name' => 'BPH', 'sort_order' => 1]);
    $member = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Zaidan Hakim',
        'gender' => Gender::Male,
        'vision_mission' => 'Visi: Menjadi teladan.',
    ]);

    $this->get(route('admin.members.index'))
        ->assertRedirect(route('login'));

    $this->post(route('admin.members.store'), [
        'name' => 'Anggota Baru',
        'division_id' => $division->id,
        'gender' => Gender::Male->value,
        'vision_mission' => 'Visi baru',
    ])->assertRedirect(route('login'));

    $this->put(route('admin.members.update', $member), [
        'name' => 'Nama Diubah',
        'division_id' => $division->id,
        'gender' => Gender::Male->value,
        'vision_mission' => 'Visi diubah',
    ])->assertRedirect(route('login'));

    $this->patch(route('admin.members.update', $member), [
        'name' => 'Nama Diubah Patch',
        'division_id' => $division->id,
        'gender' => Gender::Male->value,
        'vision_mission' => 'Visi diubah patch',
    ])->assertRedirect(route('login'));

    $this->delete(route('admin.members.destroy', $member))
        ->assertRedirect(route('login'));

    expect(Member::query()->count())->toBe(1)
        ->and($member->fresh()?->name)->toBe('Zaidan Hakim');
});

test('authenticated administrators can view members index with division info, gender labels, and photo urls', function () {
    Storage::fake('public');

    $user = User::factory()->withoutEmail()->create();
    $division = Division::factory()->create(['name' => 'Divisi Keagamaan', 'sort_order' => 1]);
    $storedPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('member.jpg', 300, 300),
        MediaDirectory::Members,
    );

    $withoutPhoto = Member::factory()->withoutPhoto()->create([
        'division_id' => $division->id,
        'name' => 'Aisyah Rahma',
        'gender' => Gender::Female,
        'vision_mission' => 'Visi: Membina akhlak mulia.',
    ]);
    $withPhoto = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Zaidan Hakim',
        'gender' => Gender::Male,
        'photo_path' => $storedPath,
        'vision_mission' => 'Visi: Menggerakkan dakwah pelajar.',
    ]);

    $placeholderUrl = app(ResolveImageUrl::class)->placeholderUrl();

    $response = $this->actingAs($user)
        ->get(route('admin.members.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/members/index')
            ->has('members', 2)
            ->has('divisions', 1)
            ->where('divisions.0.id', $division->id)
            ->where('divisions.0.name', 'Divisi Keagamaan')
            ->has('genders', 2)
            ->where('total_members', 2)
            ->has('members.0', fn (Assert $item) => $item
                ->where('id', $withPhoto->id)
                ->where('division_id', $division->id)
                ->where('division_name', 'Divisi Keagamaan')
                ->where('name', 'Zaidan Hakim')
                ->where('gender', 'male')
                ->where('gender_label', 'Ikhwan')
                ->where('photo_url', Storage::disk('public')->url($storedPath))
                ->where('has_photo', true)
                ->where('vision_mission', 'Visi: Menggerakkan dakwah pelajar.')
                ->missing('photo_path'),
            )
            ->has('members.1', fn (Assert $item) => $item
                ->where('id', $withoutPhoto->id)
                ->where('gender_label', 'Akhwat')
                ->where('photo_url', $placeholderUrl)
                ->where('has_photo', false)
                ->missing('photo_path')
                ->etc(),
            ),
        );

    expect($response->getContent())->not->toContain('photo_path');
});

test('authenticated administrators can create a member without photo and use placeholder fallback', function () {
    $user = User::factory()->create();
    $division = Division::factory()->create(['name' => 'BPH', 'sort_order' => 1]);

    $response = $this->actingAs($user)
        ->post(route('admin.members.store'), [
            'name' => '  Muhammad Rayyan  ',
            'division_id' => $division->id,
            'gender' => Gender::Male->value,
            'vision_mission' => '  Visi: Kepemimpinan amanah.  ',
        ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.members.index'));

    expect(session('inertia.flash_data.toast'))->toBe([
        'type' => 'success',
        'message' => 'Anggota "Muhammad Rayyan" berhasil ditambahkan.',
    ]);

    $member = Member::query()->first();

    expect($member)->not->toBeNull()
        ->and($member?->name)->toBe('Muhammad Rayyan')
        ->and($member?->division_id)->toBe($division->id)
        ->and($member?->gender)->toBe(Gender::Male)
        ->and($member?->photo_path)->toBeNull()
        ->and($member?->vision_mission)->toBe('Visi: Kepemimpinan amanah.')
        ->and($member?->photo_url)->toBe(app(ResolveImageUrl::class)->placeholderUrl());
});

test('authenticated administrators can upload valid jpg, jpeg, png, and webp photos up to 5 MB', function (string $filename, string $expectedExtension, int $kilobytes) {
    Storage::fake('public');

    $user = User::factory()->create();
    $division = Division::factory()->create(['sort_order' => 1]);
    $file = UploadedFile::fake()->image($filename, 400, 400)->size($kilobytes);

    $this->actingAs($user)
        ->post(route('admin.members.store'), [
            'name' => 'Nayla Salsabila',
            'division_id' => $division->id,
            'gender' => Gender::Female->value,
            'vision_mission' => 'Visi: Literasi sekolah.',
            'photo_path' => $file,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.members.index'));

    $member = Member::query()->first();

    expect($member)->not->toBeNull()
        ->and($member?->photo_path)->toMatch('/^osis\/members\/[0-9a-f-]{36}\.'.$expectedExtension.'$/')
        ->and($member?->photo_path)->not->toContain('nayla')
        ->and($member?->photo_path)->not->toContain(pathinfo($filename, PATHINFO_FILENAME))
        ->and(Storage::disk('public')->exists((string) $member?->photo_path))->toBeTrue()
        ->and($member?->photo_url)->toBe(Storage::disk('public')->url((string) $member?->photo_path));
})->with([
    'jpg photo' => ['original-avatar.jpg', 'jpg', 200],
    'jpeg photo' => ['original-avatar.jpeg', 'jpg', 200],
    'png photo' => ['portrait-photo.png', 'png', 200],
    'webp photo' => ['modern-photo.webp', 'webp', 200],
    'exact 5 MB photo' => ['max-boundary.jpg', 'jpg', 5120],
]);

test('authenticated administrators can update a member without replacing an existing photo', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $oldDivision = Division::factory()->create(['name' => 'Divisi Lama', 'sort_order' => 1]);
    $newDivision = Division::factory()->create(['name' => 'Divisi Baru', 'sort_order' => 2]);

    $originalPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('keep-me.jpg', 300, 300),
        MediaDirectory::Members,
    );

    $member = Member::factory()->create([
        'division_id' => $oldDivision->id,
        'name' => 'Nama Lama',
        'gender' => Gender::Male,
        'photo_path' => $originalPath,
        'vision_mission' => 'Visi lama',
    ]);

    $this->actingAs($user)
        ->put(route('admin.members.update', $member), [
            'name' => 'Nama Baru',
            'division_id' => $newDivision->id,
            'gender' => Gender::Female->value,
            'vision_mission' => 'Visi baru',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.members.index'));

    $member->refresh();

    expect($member->name)->toBe('Nama Baru')
        ->and($member->division_id)->toBe($newDivision->id)
        ->and($member->gender)->toBe(Gender::Female)
        ->and($member->vision_mission)->toBe('Visi baru')
        ->and($member->photo_path)->toBe($originalPath)
        ->and(Storage::disk('public')->exists($originalPath))->toBeTrue()
        ->and(session('inertia.flash_data.toast'))->toBe([
            'type' => 'success',
            'message' => 'Profil anggota "Nama Baru" berhasil diperbarui.',
        ]);
});

test('replacing a member photo deletes the old file after update commits', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $division = Division::factory()->create(['sort_order' => 1]);

    $oldPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('old-photo.jpg', 300, 300),
        MediaDirectory::Members,
    );

    $member = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Fathan Mubarak',
        'gender' => Gender::Male,
        'photo_path' => $oldPath,
        'vision_mission' => 'Visi awal',
    ]);

    $this->actingAs($user)
        ->post(route('admin.members.update', $member), [
            '_method' => 'PUT',
            'name' => 'Fathan Mubarak',
            'division_id' => $division->id,
            'gender' => Gender::Male->value,
            'vision_mission' => 'Visi terbarui',
            'photo_path' => UploadedFile::fake()->image('new-photo.png', 400, 400),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.members.index'));

    $member->refresh();

    expect($member->photo_path)->not->toBe($oldPath)
        ->and($member->photo_path)->toStartWith('osis/members/')
        ->and($member->photo_path)->toEndWith('.png')
        ->and(Storage::disk('public')->exists($oldPath))->toBeFalse()
        ->and(Storage::disk('public')->exists((string) $member->photo_path))->toBeTrue();
});

test('removing a member photo clears photo_path, deletes old file, and falls back to placeholder without deleting the member', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $division = Division::factory()->create(['sort_order' => 1]);

    $oldPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('remove-me.jpg', 300, 300),
        MediaDirectory::Members,
    );

    $member = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Khadijah Izzah',
        'gender' => Gender::Female,
        'photo_path' => $oldPath,
        'vision_mission' => 'Visi anggota',
    ]);

    $this->actingAs($user)
        ->patch(route('admin.members.update', $member), [
            'name' => 'Khadijah Izzah',
            'division_id' => $division->id,
            'gender' => Gender::Female->value,
            'vision_mission' => 'Visi anggota',
            'remove_photo' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.members.index'));

    $member->refresh();

    expect(Member::query()->whereKey($member->id)->exists())->toBeTrue()
        ->and($member->photo_path)->toBeNull()
        ->and(Storage::disk('public')->exists($oldPath))->toBeFalse()
        ->and($member->photo_url)->toBe(app(ResolveImageUrl::class)->placeholderUrl());
});

test('failed validation on update or create does not store orphan files or delete the existing photo', function (mixed $invalidFile) {
    Storage::fake('public');

    $user = User::factory()->create();
    $division = Division::factory()->create(['sort_order' => 1]);

    $existingPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('existing.jpg', 300, 300),
        MediaDirectory::Members,
    );

    $member = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Anggota Tetap',
        'gender' => Gender::Male,
        'photo_path' => $existingPath,
        'vision_mission' => 'Visi tetap',
    ]);

    $this->actingAs($user)
        ->from(route('admin.members.index'))
        ->post(route('admin.members.store'), [
            'name' => 'Anggota Gagal',
            'division_id' => $division->id,
            'gender' => Gender::Male->value,
            'vision_mission' => 'Visi gagal',
            'photo_path' => $invalidFile,
        ])
        ->assertRedirect(route('admin.members.index'))
        ->assertSessionHasErrors('photo_path');

    $this->actingAs($user)
        ->from(route('admin.members.index'))
        ->post(route('admin.members.update', $member), [
            '_method' => 'PUT',
            'name' => 'Anggota Tetap',
            'division_id' => $division->id,
            'gender' => Gender::Male->value,
            'vision_mission' => 'Visi tetap',
            'photo_path' => $invalidFile,
        ])
        ->assertRedirect(route('admin.members.index'))
        ->assertSessionHasErrors('photo_path');

    expect($member->fresh()?->photo_path)->toBe($existingPath)
        ->and(Storage::disk('public')->allFiles('osis/members'))->toBe([$existingPath]);
})->with([
    'svg upload' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'avatar.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
    ),
    'spoofed svg with jpg extension' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'spoofed.jpg',
        '<svg xmlns="http://www.w3.org/2000/svg"><rect width="10" height="10"/></svg>',
    ),
    'invalid mime text disguised as png' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'fake.png',
        'plain text bytes',
    ),
    'gif upload' => fn (): UploadedFile => UploadedFile::fake()->image('animated.gif', 100, 100),
    'pdf upload' => fn (): UploadedFile => UploadedFile::fake()->create('file.pdf', 50, 'application/pdf'),
    'oversized 5121 KB upload' => fn (): UploadedFile => UploadedFile::fake()->image('too-big.jpg', 100, 100)->size(5121),
    'external url string' => 'https://example.com/avatar.jpg',
    'base64 data uri' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJ',
    'manual internal path string' => 'osis/members/manual-path.jpg',
]);

test('failed database persistence during photo upload or replacement cleans up the new file and keeps the old file intact', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $division = Division::factory()->create(['sort_order' => 1]);

    $existingPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('existing.jpg', 300, 300),
        MediaDirectory::Members,
    );

    $member = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Anggota Stabil',
        'gender' => Gender::Male,
        'photo_path' => $existingPath,
        'vision_mission' => 'Visi stabil',
    ]);

    Member::saving(static function (Member $savingMember): void {
        if ($savingMember->name === 'Trigger Failure') {
            throw new RuntimeException('Simulated persistence failure');
        }
    });

    try {
        // Simulate failed create after StoreImage runs.
        try {
            $this->withoutExceptionHandling()
                ->actingAs($user)
                ->post(route('admin.members.store'), [
                    'name' => 'Trigger Failure',
                    'division_id' => $division->id,
                    'gender' => Gender::Male->value,
                    'vision_mission' => 'Visi gagal',
                    'photo_path' => UploadedFile::fake()->image('orphan-create.jpg', 300, 300),
                ]);
        } catch (RuntimeException) {
            // Expected simulated database failure.
        }

        expect(Storage::disk('public')->allFiles('osis/members'))->toBe([$existingPath]);

        // Simulate failed replacement update after StoreImage runs.
        try {
            $this->withoutExceptionHandling()
                ->actingAs($user)
                ->post(route('admin.members.update', $member), [
                    '_method' => 'PUT',
                    'name' => 'Trigger Failure',
                    'division_id' => $division->id,
                    'gender' => Gender::Male->value,
                    'vision_mission' => 'Visi stabil',
                    'photo_path' => UploadedFile::fake()->image('orphan-update.png', 300, 300),
                ]);
        } catch (RuntimeException) {
            // Expected simulated database failure.
        }

        expect($member->fresh()?->photo_path)->toBe($existingPath)
            ->and(Storage::disk('public')->allFiles('osis/members'))->toBe([$existingPath]);
    } finally {
        Member::flushEventListeners();
    }
});

test('deleting a member deletes its own photo without touching other members files or shared paths', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $division = Division::factory()->create(['sort_order' => 1]);

    $deletedMemberPhoto = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('deleted-member.jpg', 300, 300),
        MediaDirectory::Members,
    );
    $otherMemberPhoto = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('other-member.jpg', 300, 300),
        MediaDirectory::Members,
    );
    $sharedPhoto = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('shared-member.jpg', 300, 300),
        MediaDirectory::Members,
    );

    $memberToDelete = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Anggota Dihapus',
        'photo_path' => $deletedMemberPhoto,
    ]);
    $otherMember = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Anggota Lain',
        'photo_path' => $otherMemberPhoto,
    ]);

    $sharedMemberOne = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Anggota Shared 1',
        'photo_path' => $sharedPhoto,
    ]);
    $sharedMemberTwo = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Anggota Shared 2',
        'photo_path' => $sharedPhoto,
    ]);

    $this->actingAs($user)
        ->delete(route('admin.members.destroy', $memberToDelete))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.members.index'));

    expect(Member::query()->whereKey($memberToDelete->id)->exists())->toBeFalse()
        ->and(Storage::disk('public')->exists($deletedMemberPhoto))->toBeFalse()
        ->and(Storage::disk('public')->exists($otherMemberPhoto))->toBeTrue()
        ->and($otherMember->fresh()?->photo_path)->toBe($otherMemberPhoto)
        ->and(session('inertia.flash_data.toast'))->toBe([
            'type' => 'success',
            'message' => 'Anggota "Anggota Dihapus" berhasil dihapus.',
        ]);

    // Deleting one record that shares a path with another record must not delete the shared file.
    $this->actingAs($user)
        ->delete(route('admin.members.destroy', $sharedMemberOne))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.members.index'));

    expect(Member::query()->whereKey($sharedMemberOne->id)->exists())->toBeFalse()
        ->and(Member::query()->whereKey($sharedMemberTwo->id)->exists())->toBeTrue()
        ->and(Storage::disk('public')->exists($sharedPhoto))->toBeTrue();
});

test('failed database deletion does not delete the member photo prematurely', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $division = Division::factory()->create(['sort_order' => 1]);
    $photoPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('protected.jpg', 300, 300),
        MediaDirectory::Members,
    );

    $member = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Anggota Dilindungi',
        'photo_path' => $photoPath,
    ]);

    Member::deleting(static function (): void {
        throw new RuntimeException('Simulated delete failure');
    });

    try {
        try {
            $this->withoutExceptionHandling()
                ->actingAs($user)
                ->delete(route('admin.members.destroy', $member));
        } catch (RuntimeException) {
            // Expected simulated database failure.
        }

        expect(Member::query()->whereKey($member->id)->exists())->toBeTrue()
            ->and(Storage::disk('public')->exists($photoPath))->toBeTrue();
    } finally {
        Member::flushEventListeners();
    }
});

test('member validation enforces required fields, max lengths, existing division, and valid gender enum', function (array $overrides, array $expectedErrorFields) {
    $user = User::factory()->create();
    $division = Division::factory()->create(['sort_order' => 1]);
    $member = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Anggota Tetap',
        'gender' => Gender::Male,
        'vision_mission' => 'Visi tetap',
    ]);

    $basePayload = [
        'name' => 'Nama Valid',
        'division_id' => $division->id,
        'gender' => Gender::Male->value,
        'vision_mission' => 'Visi dan misi valid',
    ];

    $payload = array_merge($basePayload, $overrides);

    foreach ($overrides as $key => $value) {
        if ($value === '__UNSET__') {
            unset($payload[$key]);
        }
    }

    $this->actingAs($user)
        ->from(route('admin.members.index'))
        ->post(route('admin.members.store'), $payload)
        ->assertRedirect(route('admin.members.index'))
        ->assertSessionHasErrors($expectedErrorFields);

    $this->actingAs($user)
        ->from(route('admin.members.index'))
        ->put(route('admin.members.update', $member), $payload)
        ->assertRedirect(route('admin.members.index'))
        ->assertSessionHasErrors($expectedErrorFields);

    expect($member->fresh()?->name)->toBe('Anggota Tetap');
})->with([
    'missing name' => [['name' => '__UNSET__'], ['name']],
    'blank name' => [['name' => '   '], ['name']],
    'name exceeds 150 chars' => [['name' => str_repeat('a', 151)], ['name']],
    'missing division_id' => [['division_id' => '__UNSET__'], ['division_id']],
    'nonexistent division_id' => [['division_id' => 999999], ['division_id']],
    'non numeric division_id' => [['division_id' => 'abc'], ['division_id']],
    'missing gender' => [['gender' => '__UNSET__'], ['gender']],
    'invalid gender other' => [['gender' => 'other'], ['gender']],
    'invalid gender uppercase' => [['gender' => 'MALE'], ['gender']],
    'invalid gender indonesian label' => [['gender' => 'ikhwan'], ['gender']],
    'missing vision_mission' => [['vision_mission' => '__UNSET__'], ['vision_mission']],
    'blank vision_mission' => [['vision_mission' => '   '], ['vision_mission']],
    'null vision_mission' => [['vision_mission' => null], ['vision_mission']],
    'vision_mission exceeds 5000 chars' => [['vision_mission' => str_repeat('v', 5001)], ['vision_mission']],
]);

test('member validation accepts exact max lengths for name and vision_mission', function () {
    $user = User::factory()->create();
    $division = Division::factory()->create(['sort_order' => 1]);

    $maxName = str_repeat('a', 150);
    $maxVision = str_repeat('v', 5000);

    $this->actingAs($user)
        ->post(route('admin.members.store'), [
            'name' => $maxName,
            'division_id' => $division->id,
            'gender' => Gender::Female->value,
            'vision_mission' => $maxVision,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.members.index'));

    $member = Member::query()->first();

    expect($member?->name)->toBe($maxName)
        ->and($member?->vision_mission)->toBe($maxVision);
});

test('admin members index supports search, division filter, combined filters, empty state, and bounded query count', function () {
    $user = User::factory()->create();
    $firstDivision = Division::factory()->create(['name' => 'BPH', 'sort_order' => 1]);
    $secondDivision = Division::factory()->create(['name' => 'Divisi Humas', 'sort_order' => 2]);

    $target = Member::factory()->create([
        'division_id' => $firstDivision->id,
        'name' => 'Rafa Aditya',
        'gender' => Gender::Male,
        'vision_mission' => 'Visi: Prestasi akademik.',
    ]);
    $visionMatchSameDivision = Member::factory()->create([
        'division_id' => $firstDivision->id,
        'name' => 'Zaidan Hakim',
        'gender' => Gender::Male,
        'vision_mission' => 'Visi: Mentoring rafa literasi.',
    ]);
    $otherDivisionMatch = Member::factory()->create([
        'division_id' => $secondDivision->id,
        'name' => 'Rafa Humas',
        'gender' => Gender::Male,
        'vision_mission' => 'Visi: Media sekolah.',
    ]);
    Member::factory()->create([
        'division_id' => $secondDivision->id,
        'name' => 'Nayla Putri',
        'gender' => Gender::Female,
        'vision_mission' => 'Visi: Tahfidz.',
    ]);

    // Search only
    $this->actingAs($user)
        ->get(route('admin.members.index', ['q' => 'rafa']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 3)
            ->where('filters.q', 'rafa')
            ->where('filters.division_id', null)
            ->where('total_members', 4),
        );

    // Division filter only
    $this->actingAs($user)
        ->get(route('admin.members.index', ['division_id' => $secondDivision->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 2)
            ->where('filters.division_id', $secondDivision->id)
            ->where('filters.q', null),
        );

    // Combined search and division filter
    $this->actingAs($user)
        ->get(route('admin.members.index', [
            'division_id' => $firstDivision->id,
            'q' => 'rafa',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 2)
            ->where('members.0.id', $visionMatchSameDivision->id)
            ->where('members.1.id', $target->id)
            ->where('filters.division_id', $firstDivision->id)
            ->where('filters.q', 'rafa'),
        );

    // Combined filter excluding the other division
    $this->actingAs($user)
        ->get(route('admin.members.index', [
            'division_id' => $secondDivision->id,
            'q' => 'rafa',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('members.0.id', $otherDivisionMatch->id),
        );

    // Empty search result keeps total_members accurate
    $this->actingAs($user)
        ->get(route('admin.members.index', [
            'division_id' => $firstDivision->id,
            'q' => 'TidakAdaSamaSekali',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 0)
            ->where('pagination.total', 0)
            ->where('total_members', 4)
            ->where('filters.division_id', $firstDivision->id)
            ->where('filters.q', 'TidakAdaSamaSekali'),
        );

    // No N+1 queries as members grow
    $measureQueries = function () use ($user): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $this->actingAs($user)
                ->get(route('admin.members.index'))
                ->assertOk();

            return count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    };

    $queriesBefore = $measureQueries();
    Member::factory()->count(10)->create(['division_id' => $firstDivision->id]);
    $queriesAfter = $measureQueries();

    expect($queriesBefore)->toBeLessThanOrEqual(6)
        ->and($queriesAfter)->toBe($queriesBefore);
});

test('admin members index escapes LIKE wildcards, ignores invalid division filters, and preserves filters across pagination', function () {
    $user = User::factory()->create();
    $division = Division::factory()->create(['name' => 'BPH', 'sort_order' => 1]);
    Division::factory()->create(['name' => 'Divisi Lain', 'sort_order' => 2]);

    Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Anggota % Khusus',
        'vision_mission' => 'Visi literal',
    ]);

    foreach (range(1, 16) as $index) {
        Member::factory()->create([
            'division_id' => $division->id,
            'name' => sprintf('Rafa Pengurus %02d', $index),
            'vision_mission' => 'Visi: Program unggulan.',
        ]);
    }

    // Wildcard characters are escaped literally
    $this->actingAs($user)
        ->get(route('admin.members.index', ['q' => '%']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('members.0.name', 'Anggota % Khusus'),
        );

    // Invalid division_id filter is ignored safely
    $this->actingAs($user)
        ->get(route('admin.members.index', ['division_id' => '999999']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.division_id', null)
            ->where('pagination.total', 17),
        );

    // Pagination preserves division_id and q query params
    $response = $this->actingAs($user)
        ->get(route('admin.members.index', [
            'division_id' => $division->id,
            'q' => 'Rafa',
            'page' => 1,
        ]))
        ->assertOk();

    $pageData = $response->viewData('page');
    $links = is_array($pageData) ? $pageData['props']['pagination']['links'] : [];
    $urls = collect($links)->pluck('url')->filter();

    expect($urls)->not->toBeEmpty();
    foreach ($urls as $url) {
        expect($url)
            ->toContain('division_id='.$division->id)
            ->toContain('q=Rafa');
    }

    // Out-of-range page redirects to last valid page with filters preserved
    $this->actingAs($user)
        ->get(route('admin.members.index', [
            'division_id' => $division->id,
            'q' => 'Rafa',
            'page' => 99,
        ]))
        ->assertRedirect(route('admin.members.index', [
            'division_id' => $division->id,
            'q' => 'Rafa',
            'page' => 2,
        ]));
});

test('division deletion remains restricted when members exist after admin members crud changes', function () {
    $user = User::factory()->create();
    $division = Division::factory()->create(['name' => 'Divisi Terikat', 'sort_order' => 1]);
    $member = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Anggota Terikat',
    ]);

    $this->actingAs($user)
        ->from(route('admin.divisions.index'))
        ->delete(route('admin.divisions.destroy', $division))
        ->assertRedirect(route('admin.divisions.index'))
        ->assertSessionHasErrors('division');

    expect(Division::query()->whereKey($division->id)->exists())->toBeTrue()
        ->and(Member::query()->whereKey($member->id)->exists())->toBeTrue()
        ->and(fn () => $division->delete())->toThrow(QueryException::class);
});
