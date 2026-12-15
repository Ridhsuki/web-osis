<?php

use App\Actions\Media\DeleteImage;
use App\Actions\Media\ResolveImageUrl;
use App\Actions\Media\StoreImage;
use App\Enums\MediaDirectory;
use App\Models\Member;
use App\Models\Pillar;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Build a valid pillar payload, optionally overriding or unsetting fields.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function adminPillarPayload(array $overrides = []): array
{
    $payload = array_merge([
        'title' => 'Karakter Qur’ani & Adab',
        'description' => 'Menjadikan nilai Al-Qur’an dan adab sebagai fondasi kepemimpinan siswa.',
        'sort_order' => 1,
    ], $overrides);

    foreach ($payload as $key => $value) {
        if ($value === '__UNSET__') {
            unset($payload[$key]);
        }
    }

    return $payload;
}

/**
 * Store a real image on the faked public disk for lifecycle assertions.
 */
function storeAdminPillarTestImage(string $filename = 'pilar.jpg'): string
{
    return app(StoreImage::class)->handle(
        UploadedFile::fake()->image($filename, 200, 200),
        MediaDirectory::Pillars,
    );
}

/**
 * Create a member with a real managed photo stored on the public disk.
 */
function createAdminPillarMemberWithPhoto(array $attributes = [], string $filename = 'anggota.jpg'): Member
{
    $member = Member::factory()->create($attributes);

    $path = app(StoreImage::class)->handle(
        UploadedFile::fake()->image($filename, 400, 400),
        MediaDirectory::Members,
    );

    $member->update(['photo_path' => $path]);

    return $member->refresh();
}

/**
 * Read the Inertia page props from a response.
 *
 * @return array<string, mixed>
 */
function adminPillarResponseProps(TestResponse $response): array
{
    $page = $response->viewData('page');

    return is_array($page) ? $page['props'] : [];
}

test('guests cannot access any admin pillar endpoint', function () {
    Storage::fake('public');

    $pillar = Pillar::factory()->create([
        'title' => 'Pilar Terlindungi',
        'avatar_path' => 'osis/pillars/terlindungi.jpg',
    ]);

    $this->get(route('admin.pillars.index'))
        ->assertRedirect(route('login'));

    $this->post(route('admin.pillars.store'), adminPillarPayload([
        'title' => 'Pilar Tamu',
    ]))->assertRedirect(route('login'));

    $this->put(route('admin.pillars.update', $pillar), adminPillarPayload([
        'title' => 'Pilar Tamu Diubah',
    ]))->assertRedirect(route('login'));

    $this->patch(route('admin.pillars.update', $pillar), adminPillarPayload([
        'title' => 'Pilar Tamu Patch',
    ]))->assertRedirect(route('login'));

    $this->delete(route('admin.pillars.destroy', $pillar))
        ->assertRedirect(route('login'));

    expect(Pillar::query()->count())->toBe(1)
        ->and($pillar->fresh()?->title)->toBe('Pilar Terlindungi')
        ->and(Storage::disk('public')->allFiles('osis/pillars'))->toBe([]);
});

test('authenticated administrators can view pillars and selectable member photos without path leakage', function () {
    Storage::fake('public');

    $user = User::factory()->withoutEmail()->create();

    $third = Pillar::factory()->create([
        'title' => 'Pilar Ketiga',
        'description' => 'Deskripsi pilar ketiga.',
        'sort_order' => 3,
    ]);
    $first = Pillar::factory()->create([
        'title' => 'Pilar Pertama',
        'description' => 'Deskripsi pilar pertama.',
        'sort_order' => 1,
    ]);
    $firstTie = Pillar::factory()->create([
        'title' => 'Pilar Pertama B',
        'description' => 'Deskripsi pilar pertama B.',
        'sort_order' => 1,
    ]);

    $memberWithPhoto = createAdminPillarMemberWithPhoto(['name' => 'Aisyah Putri']);
    Member::factory()->create(['name' => 'Anggota Tanpa Foto', 'photo_path' => null]);
    $memberWithMissingFile = Member::factory()->withPhoto('osis/members/hilang.jpg')->create([
        'name' => 'Anggota Foto Hilang',
    ]);

    $response = $this->actingAs($user)
        ->get(route('admin.pillars.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/pillars/index')
            ->has('pillars', 3)
            ->where('pillars.0.id', $first->id)
            ->where('pillars.1.id', $firstTie->id)
            ->where('pillars.2.id', $third->id)
            ->where('pillars.0.title', 'Pilar Pertama')
            ->where('pillars.0.sort_order', 1)
            ->has('pillars.0', fn (Assert $pillar) => $pillar
                ->hasAll(['id', 'title', 'description', 'sort_order', 'avatar_url'])
                ->missing('avatar_path')
                ->etc(),
            )
            ->has('memberPhotos', 1)
            ->where('memberPhotos.0.id', $memberWithPhoto->id)
            ->where('memberPhotos.0.name', 'Aisyah Putri')
            ->where('memberPhotos.0.photo_url', Storage::disk('public')->url((string) $memberWithPhoto->photo_path))
            ->missing('memberPhotos.0.photo_path')
            ->etc(),
        );

    expect($response->getContent())
        ->not->toContain((string) $memberWithPhoto->photo_path)
        ->not->toContain((string) $memberWithMissingFile->photo_path)
        ->not->toContain('"avatar_path"')
        ->not->toContain('"photo_path"');
});

test('pillars can be created without an icon and fall back to the placeholder', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'title' => '  Pilar Tanpa Ikon  ',
            'description' => '  Deskripsi pilar tanpa ikon.  ',
            'sort_order' => '2',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.pillars.index'));

    $pillar = Pillar::query()->sole();

    expect($pillar->title)->toBe('Pilar Tanpa Ikon')
        ->and($pillar->description)->toBe('Deskripsi pilar tanpa ikon.')
        ->and($pillar->sort_order)->toBe(2)
        ->and($pillar->avatar_path)->toBeNull()
        ->and($pillar->avatar_url)->toBe(app(ResolveImageUrl::class)->placeholderUrl())
        ->and(Storage::disk('public')->allFiles('osis/pillars'))->toBe([])
        ->and(session('inertia.flash_data.toast'))->toBe([
            'type' => 'success',
            'message' => 'Pilar "Pilar Tanpa Ikon" berhasil ditambahkan.',
        ]);
});

test('pillar validation enforces title and description limits and nullability', function (array $overrides, array $expectedErrorFields) {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('admin.pillars.index'))
        ->post(route('admin.pillars.store'), adminPillarPayload($overrides))
        ->assertRedirect(route('admin.pillars.index'))
        ->assertSessionHasErrors($expectedErrorFields);

    expect(Pillar::query()->count())->toBe(0);
})->with([
    'missing title' => [['title' => '__UNSET__'], ['title']],
    'blank title' => [['title' => '   '], ['title']],
    'title exceeds 191 chars' => [['title' => str_repeat('a', Pillar::MAX_TITLE_LENGTH + 1)], ['title']],
    'missing description' => [['description' => '__UNSET__'], ['description']],
    'blank description' => [['description' => '   '], ['description']],
    'description exceeds max length' => [['description' => str_repeat('d', Pillar::MAX_DESCRIPTION_LENGTH + 1)], ['description']],
]);

test('pillar validation accepts exact title and description boundary lengths', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $maxTitle = str_repeat('t', Pillar::MAX_TITLE_LENGTH);
    $maxDescription = str_repeat('k', Pillar::MAX_DESCRIPTION_LENGTH);

    $this->actingAs($user)
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'title' => $maxTitle,
            'description' => $maxDescription,
        ]))
        ->assertSessionHasNoErrors();

    $pillar = Pillar::query()->sole();

    expect($pillar->title)->toBe($maxTitle)
        ->and($pillar->description)->toBe($maxDescription);
});

test('pillar validation rejects invalid sort orders', function (mixed $sortOrder) {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('admin.pillars.index'))
        ->post(route('admin.pillars.store'), adminPillarPayload(['sort_order' => $sortOrder]))
        ->assertRedirect(route('admin.pillars.index'))
        ->assertSessionHasErrors('sort_order');

    expect(Pillar::query()->count())->toBe(0);
})->with([
    'missing' => ['__UNSET__'],
    'empty string' => [''],
    'not a number' => ['dua'],
    'decimal' => ['1.5'],
    'zero' => [0],
    'negative' => [-3],
    'above unsigned integer max' => [4294967296],
]);

test('pillar sort order boundaries are accepted and persisted deterministically', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'title' => 'Pilar Urutan Maksimum',
            'sort_order' => 4294967295,
        ]))
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'title' => 'Pilar Urutan Minimum',
            'sort_order' => 1,
        ]))
        ->assertSessionHasNoErrors();

    expect(Pillar::query()->where('title', 'Pilar Urutan Maksimum')->sole()->sort_order)
        ->toBe(4294967295)
        ->and(Pillar::query()->where('title', 'Pilar Urutan Minimum')->sole()->sort_order)
        ->toBe(1);

    $this->actingAs($user)
        ->get(route('admin.pillars.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pillars.0.title', 'Pilar Urutan Minimum')
            ->where('pillars.1.title', 'Pilar Urutan Maksimum')
            ->etc(),
        );
});

test('pillar ordering updates are reflected in the admin list', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $first = Pillar::factory()->create(['title' => 'Pilar Awal', 'sort_order' => 1]);
    $second = Pillar::factory()->create(['title' => 'Pilar Akhir', 'sort_order' => 2]);

    $this->actingAs($user)
        ->put(route('admin.pillars.update', $first), adminPillarPayload([
            'title' => 'Pilar Awal',
            'sort_order' => 9,
        ]))
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->get(route('admin.pillars.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pillars.0.id', $second->id)
            ->where('pillars.1.id', $first->id)
            ->etc(),
        );
});

test('uploaded pillar icons accept jpg, jpeg, png, and webp files', function (string $filename, string $expectedExtension) {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'avatar_path' => UploadedFile::fake()->image($filename, 300, 300),
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.pillars.index'));

    $pillar = Pillar::query()->sole();

    expect($pillar->avatar_path)->toStartWith(MediaDirectory::Pillars->directory().'/')
        ->and($pillar->avatar_path)->toEndWith('.'.$expectedExtension)
        ->and(Storage::disk('public')->exists((string) $pillar->avatar_path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles('osis/pillars'))->toBe([$pillar->avatar_path]);
})->with([
    'jpg' => ['ikon.jpg', 'jpg'],
    'jpeg' => ['ikon.jpeg', 'jpg'],
    'png' => ['ikon.png', 'png'],
    'webp' => ['ikon.webp', 'webp'],
]);

test('pillar icon validation rejects invalid uploads, external urls, base64, and manual paths', function (mixed $invalidFile) {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('admin.pillars.index'))
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'avatar_path' => $invalidFile,
        ]))
        ->assertRedirect(route('admin.pillars.index'))
        ->assertSessionHasErrors('avatar_path');

    expect(Pillar::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('osis/pillars'))->toBe([]);
})->with([
    'svg upload' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'ikon.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
    ),
    'spoofed svg with jpg extension' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'spoofed.jpg',
        '<svg xmlns="http://www.w3.org/2000/svg"><rect width="10" height="10"/></svg>',
    ),
    'invalid image content' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'fake.png',
        'plain text bytes',
    ),
    'gif upload' => fn (): UploadedFile => UploadedFile::fake()->image('animasi.gif', 100, 100),
    'pdf upload' => fn (): UploadedFile => UploadedFile::fake()->create('dokumen.pdf', 50, 'application/pdf'),
    'oversized 5121 KB upload' => fn (): UploadedFile => UploadedFile::fake()->image('besar.jpg', 100, 100)->size(5121),
    'external url string' => 'https://example.com/ikon.jpg',
    'base64 data uri' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJ',
    'manual storage path string' => 'osis/pillars/path-manual.jpg',
]);

test('selecting a member photo copies it into independent pillar storage', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $member = createAdminPillarMemberWithPhoto(['name' => 'Muhammad Fikri']);

    $this->actingAs($user)
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'title' => 'Pilar Dari Foto Anggota',
            'source_member_id' => $member->id,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.pillars.index'));

    $pillar = Pillar::query()->sole();
    $memberPhotoPath = (string) $member->fresh()?->photo_path;

    expect($pillar->avatar_path)->not->toBeNull()
        ->and($pillar->avatar_path)->not->toBe($memberPhotoPath)
        ->and($pillar->avatar_path)->toStartWith(MediaDirectory::Pillars->directory().'/')
        ->and(Storage::disk('public')->exists((string) $pillar->avatar_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($memberPhotoPath))->toBeTrue()
        ->and(Storage::disk('public')->get((string) $pillar->avatar_path))
        ->toBe(Storage::disk('public')->get($memberPhotoPath))
        ->and($pillar->avatar_url)->toBe(Storage::disk('public')->url((string) $pillar->avatar_path));
});

test('member photo selection rejects unusable or unknown member photos', function (string $scenario) {
    Storage::fake('public');

    $user = User::factory()->create();

    $memberId = match ($scenario) {
        'without photo' => Member::factory()->create(['photo_path' => null])->id,
        'missing file' => Member::factory()->withPhoto('osis/members/tidak-ada.jpg')->create()->id,
        'outside member directory' => Member::factory()->withPhoto('osis/gallery/lain.jpg')->create()->id,
        'unknown member' => 999999,
        default => 999999,
    };

    if ($scenario === 'outside member directory') {
        Storage::disk('public')->put('osis/gallery/lain.jpg', UploadedFile::fake()->image('lain.jpg')->getContent());
    }

    $this->actingAs($user)
        ->from(route('admin.pillars.index'))
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'source_member_id' => $memberId,
        ]))
        ->assertRedirect(route('admin.pillars.index'))
        ->assertSessionHasErrors('source_member_id');

    expect(Pillar::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('osis/pillars'))->toBe([]);
})->with([
    'member without photo' => ['without photo'],
    'member with missing file' => ['missing file'],
    'photo outside member directory' => ['outside member directory'],
    'unknown member' => ['unknown member'],
]);

test('client supplied storage path fields never become the pillar icon', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    Storage::disk('public')->put(
        'osis/pillars/manual.jpg',
        (string) UploadedFile::fake()->image('manual.jpg', 200, 200)->getContent(),
    );

    $this->actingAs($user)
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'source_photo_path' => 'osis/pillars/manual.jpg',
            'photo_path' => 'osis/pillars/manual.jpg',
            'avatar_url' => 'https://example.com/ikon.jpg',
        ]))
        ->assertSessionHasNoErrors();

    $pillar = Pillar::query()->sole();

    expect($pillar->avatar_path)->toBeNull()
        ->and($pillar->avatar_url)->toBe(app(ResolveImageUrl::class)->placeholderUrl());
});

test('submitting both an uploaded icon and a member photo is rejected', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $member = createAdminPillarMemberWithPhoto();

    $this->actingAs($user)
        ->from(route('admin.pillars.index'))
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'avatar_path' => UploadedFile::fake()->image('ikon.jpg', 200, 200),
            'source_member_id' => $member->id,
        ]))
        ->assertRedirect(route('admin.pillars.index'))
        ->assertSessionHasErrors('source_member_id');

    expect(Pillar::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('osis/pillars'))->toBe([])
        ->and(Storage::disk('public')->exists((string) $member->photo_path))->toBeTrue();
});

test('updating without a new icon preserves the stored icon', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $existingPath = storeAdminPillarTestImage('tetap.jpg');

    $pillar = Pillar::factory()->create([
        'title' => 'Pilar Tetap',
        'description' => 'Deskripsi awal.',
        'avatar_path' => $existingPath,
        'sort_order' => 1,
    ]);

    $this->actingAs($user)
        ->put(route('admin.pillars.update', $pillar), adminPillarPayload([
            'title' => 'Pilar Tetap Diperbarui',
            'description' => 'Deskripsi diperbarui.',
            'sort_order' => 4,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.pillars.index'));

    $pillar->refresh();

    expect($pillar->title)->toBe('Pilar Tetap Diperbarui')
        ->and($pillar->description)->toBe('Deskripsi diperbarui.')
        ->and($pillar->sort_order)->toBe(4)
        ->and($pillar->avatar_path)->toBe($existingPath)
        ->and(Storage::disk('public')->exists($existingPath))->toBeTrue()
        ->and(Storage::disk('public')->allFiles('osis/pillars'))->toBe([$existingPath]);
});

test('replacing a pillar icon with an upload stores the new file and removes the previous one', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $oldPath = storeAdminPillarTestImage('lama.jpg');

    $pillar = Pillar::factory()->create([
        'title' => 'Pilar Ganti Ikon',
        'avatar_path' => $oldPath,
        'sort_order' => 1,
    ]);

    $this->actingAs($user)
        ->post(route('admin.pillars.update', $pillar), adminPillarPayload([
            '_method' => 'PUT',
            'title' => 'Pilar Ganti Ikon',
            'avatar_path' => UploadedFile::fake()->image('baru.png', 200, 200),
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.pillars.index'));

    $pillar->refresh();

    expect($pillar->avatar_path)->not->toBe($oldPath)
        ->and(Storage::disk('public')->exists((string) $pillar->avatar_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($oldPath))->toBeFalse()
        ->and(Storage::disk('public')->allFiles('osis/pillars'))->toBe([$pillar->avatar_path]);
});

test('replacing a pillar icon with a member photo copies the source and keeps the member file', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $oldPath = storeAdminPillarTestImage('lama.jpg');
    $member = createAdminPillarMemberWithPhoto();

    $pillar = Pillar::factory()->create([
        'title' => 'Pilar Ganti Dari Anggota',
        'avatar_path' => $oldPath,
        'sort_order' => 1,
    ]);

    $this->actingAs($user)
        ->post(route('admin.pillars.update', $pillar), adminPillarPayload([
            '_method' => 'PUT',
            'title' => 'Pilar Ganti Dari Anggota',
            'source_member_id' => $member->id,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.pillars.index'));

    $pillar->refresh();
    $memberPhotoPath = (string) $member->fresh()?->photo_path;

    expect($pillar->avatar_path)->not->toBe($oldPath)
        ->and($pillar->avatar_path)->not->toBe($memberPhotoPath)
        ->and($pillar->avatar_path)->toStartWith(MediaDirectory::Pillars->directory().'/')
        ->and(Storage::disk('public')->exists($oldPath))->toBeFalse()
        ->and(Storage::disk('public')->exists($memberPhotoPath))->toBeTrue()
        ->and(Storage::disk('public')->get((string) $pillar->avatar_path))
        ->toBe(Storage::disk('public')->get($memberPhotoPath));
});

test('member photos and copied pillar icons stay independent across replacements and deletions', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $member = createAdminPillarMemberWithPhoto();
    $originalMemberPath = (string) $member->photo_path;
    $originalBytes = Storage::disk('public')->get($originalMemberPath);

    $this->actingAs($user)
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'title' => 'Pilar Independen',
            'source_member_id' => $member->id,
        ]))
        ->assertSessionHasNoErrors();

    $pillar = Pillar::query()->sole();
    $pillarIconPath = (string) $pillar->avatar_path;

    expect($pillarIconPath)->not->toBe($originalMemberPath)
        ->and(Storage::disk('public')->get($pillarIconPath))->toBe($originalBytes);

    $replacementMemberPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('anggota-baru.png', 400, 400),
        MediaDirectory::Members,
    );
    $member->update(['photo_path' => $replacementMemberPath]);

    expect(Storage::disk('public')->exists($originalMemberPath))->toBeFalse()
        ->and(Storage::disk('public')->exists($pillarIconPath))->toBeTrue()
        ->and(Storage::disk('public')->get($pillarIconPath))->toBe($originalBytes);

    $this->actingAs($user)
        ->post(route('admin.pillars.update', $pillar), adminPillarPayload([
            '_method' => 'PUT',
            'title' => 'Pilar Independen',
            'avatar_path' => UploadedFile::fake()->image('ikon-pilar-baru.jpg', 200, 200),
        ]))
        ->assertSessionHasNoErrors();

    $pillar->refresh();

    expect(Storage::disk('public')->exists($pillarIconPath))->toBeFalse()
        ->and(Storage::disk('public')->exists($replacementMemberPath))->toBeTrue()
        ->and($pillar->avatar_path)->not->toBe($replacementMemberPath);

    $pillarIconPath = (string) $pillar->avatar_path;

    $this->actingAs($user)
        ->delete(route('admin.pillars.destroy', $pillar))
        ->assertSessionHasNoErrors();

    expect(Storage::disk('public')->exists($pillarIconPath))->toBeFalse()
        ->and(Storage::disk('public')->exists($replacementMemberPath))->toBeTrue();

    $this->actingAs($user)
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'title' => 'Pilar Setelah Hapus',
            'source_member_id' => $member->id,
        ]))
        ->assertSessionHasNoErrors();

    $remainingPillar = Pillar::query()->where('title', 'Pilar Setelah Hapus')->sole();
    $remainingIconPath = (string) $remainingPillar->avatar_path;

    $memberPhotoBytes = Storage::disk('public')->get($replacementMemberPath);

    $this->actingAs($user)
        ->delete(route('admin.members.destroy', $member))
        ->assertSessionHasNoErrors();

    expect(Storage::disk('public')->exists($replacementMemberPath))->toBeFalse()
        ->and(Storage::disk('public')->exists($remainingIconPath))->toBeTrue()
        ->and(Storage::disk('public')->get($remainingIconPath))->toBe($memberPhotoBytes);

    $this->actingAs($user)
        ->delete(route('admin.pillars.destroy', $remainingPillar))
        ->assertSessionHasNoErrors();

    expect(Storage::disk('public')->exists($remainingIconPath))->toBeFalse();
});

test('failed database persistence during pillar create cleans up uploaded and copied files', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $member = createAdminPillarMemberWithPhoto();
    $memberPhotoPath = (string) $member->photo_path;

    Pillar::saving(static function (Pillar $pillar): void {
        if ($pillar->title === 'Trigger Failure') {
            throw new RuntimeException('Simulated persistence failure');
        }
    });

    try {
        foreach ([
            ['avatar_path' => UploadedFile::fake()->image('orphan.jpg', 200, 200)],
            ['source_member_id' => $member->id],
        ] as $iconSource) {
            try {
                $this->withoutExceptionHandling()
                    ->actingAs($user)
                    ->post(route('admin.pillars.store'), adminPillarPayload([
                        'title' => 'Trigger Failure',
                        ...$iconSource,
                    ]));
            } catch (RuntimeException) {
                // Expected simulated failure.
            }
        }

        expect(Pillar::query()->count())->toBe(0)
            ->and(Storage::disk('public')->allFiles('osis/pillars'))->toBe([])
            ->and(Storage::disk('public')->exists($memberPhotoPath))->toBeTrue();
    } finally {
        Pillar::flushEventListeners();
    }
});

test('failed database update preserves the old pillar icon and cleans up the new file', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $oldPath = storeAdminPillarTestImage('aman.jpg');

    $pillar = Pillar::factory()->create([
        'title' => 'Pilar Aman',
        'avatar_path' => $oldPath,
        'sort_order' => 1,
    ]);

    Pillar::updating(static function (Pillar $updatingPillar): void {
        if ($updatingPillar->title === 'Trigger Failure') {
            throw new RuntimeException('Simulated update failure');
        }
    });

    try {
        try {
            $this->withoutExceptionHandling()
                ->actingAs($user)
                ->post(route('admin.pillars.update', $pillar), adminPillarPayload([
                    '_method' => 'PUT',
                    'title' => 'Trigger Failure',
                    'avatar_path' => UploadedFile::fake()->image('orphan-update.png', 200, 200),
                ]));
        } catch (RuntimeException) {
            // Expected simulated failure.
        }

        expect($pillar->fresh()?->avatar_path)->toBe($oldPath)
            ->and(Storage::disk('public')->allFiles('osis/pillars'))->toBe([$oldPath]);
    } finally {
        Pillar::flushEventListeners();
    }
});

test('after-commit cleanup failure does not delete the newly committed pillar icon', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $oldPath = storeAdminPillarTestImage('bersih.jpg');

    $pillar = Pillar::factory()->create([
        'title' => 'Pilar Bersih',
        'avatar_path' => $oldPath,
        'sort_order' => 1,
    ]);

    $this->app->instance(DeleteImage::class, new class($oldPath) extends DeleteImage
    {
        public function __construct(private readonly string $failingPath) {}

        public function handle(?string $path): bool
        {
            if ($path === $this->failingPath) {
                throw new RuntimeException('Simulated after-commit cleanup failure');
            }

            return parent::handle($path);
        }
    });

    try {
        $this->withoutExceptionHandling()
            ->actingAs($user)
            ->post(route('admin.pillars.update', $pillar), adminPillarPayload([
                '_method' => 'PUT',
                'title' => 'Pilar Bersih Diperbarui',
                'avatar_path' => UploadedFile::fake()->image('bersih-baru.png', 200, 200),
            ]));
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Simulated after-commit cleanup failure');
    }

    $pillar->refresh();

    expect($pillar->title)->toBe('Pilar Bersih Diperbarui')
        ->and($pillar->avatar_path)->not->toBe($oldPath)
        ->and(Storage::disk('public')->exists((string) $pillar->avatar_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($oldPath))->toBeTrue();
});

test('deleting a pillar removes only its own icon and protects shared paths', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $deletedPath = storeAdminPillarTestImage('dihapus.jpg');
    $sharedPath = storeAdminPillarTestImage('shared.jpg');

    $pillarToDelete = Pillar::factory()->create([
        'title' => 'Pilar Dihapus',
        'avatar_path' => $deletedPath,
        'sort_order' => 1,
    ]);
    $sharedOne = Pillar::factory()->create([
        'title' => 'Pilar Shared 1',
        'avatar_path' => $sharedPath,
        'sort_order' => 2,
    ]);
    $sharedTwo = Pillar::factory()->create([
        'title' => 'Pilar Shared 2',
        'avatar_path' => $sharedPath,
        'sort_order' => 3,
    ]);

    $this->actingAs($user)
        ->delete(route('admin.pillars.destroy', $pillarToDelete))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.pillars.index'));

    expect(Pillar::query()->whereKey($pillarToDelete->id)->exists())->toBeFalse()
        ->and(Storage::disk('public')->exists($deletedPath))->toBeFalse()
        ->and(Storage::disk('public')->exists($sharedPath))->toBeTrue()
        ->and(session('inertia.flash_data.toast'))->toBe([
            'type' => 'success',
            'message' => 'Pilar "Pilar Dihapus" berhasil dihapus.',
        ]);

    $this->actingAs($user)
        ->delete(route('admin.pillars.destroy', $sharedOne))
        ->assertSessionHasNoErrors();

    expect(Pillar::query()->whereKey($sharedOne->id)->exists())->toBeFalse()
        ->and(Pillar::query()->whereKey($sharedTwo->id)->exists())->toBeTrue()
        ->and(Storage::disk('public')->exists($sharedPath))->toBeTrue();
});

test('failed pillar deletion does not delete the referenced icon prematurely', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $iconPath = storeAdminPillarTestImage('dilindungi.jpg');

    $pillar = Pillar::factory()->create([
        'title' => 'Pilar Dilindungi',
        'avatar_path' => $iconPath,
        'sort_order' => 1,
    ]);

    Pillar::deleting(static function (): void {
        throw new RuntimeException('Simulated delete failure');
    });

    try {
        try {
            $this->withoutExceptionHandling()
                ->actingAs($user)
                ->delete(route('admin.pillars.destroy', $pillar));
        } catch (RuntimeException) {
            // Expected simulated failure.
        }

        expect(Pillar::query()->whereKey($pillar->id)->exists())->toBeTrue()
            ->and(Storage::disk('public')->exists($iconPath))->toBeTrue();
    } finally {
        Pillar::flushEventListeners();
    }
});

test('public beranda reflects created, updated, ordered, and deleted pillars', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $member = createAdminPillarMemberWithPhoto(['name' => 'Nabila Husna']);

    $this->actingAs($user)
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'title' => 'Pilar Pertama Publik',
            'description' => 'Deskripsi pilar pertama publik.',
            'sort_order' => 2,
            'avatar_path' => UploadedFile::fake()->image('publik.jpg', 200, 200),
        ]))
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'title' => 'Pilar Kedua Publik',
            'description' => 'Deskripsi pilar kedua publik.',
            'sort_order' => 1,
            'source_member_id' => $member->id,
        ]))
        ->assertSessionHasNoErrors();

    $firstPillar = Pillar::query()->where('title', 'Pilar Pertama Publik')->sole();
    $secondPillar = Pillar::query()->where('title', 'Pilar Kedua Publik')->sole();

    $response = $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('pillars', 2)
            ->where('pillars.0.id', $secondPillar->id)
            ->where('pillars.0.title', 'Pilar Kedua Publik')
            ->where('pillars.0.avatar_url', Storage::disk('public')->url((string) $secondPillar->avatar_path))
            ->where('pillars.1.id', $firstPillar->id)
            ->where('pillars.1.title', 'Pilar Pertama Publik')
            ->where('pillars.1.avatar_url', Storage::disk('public')->url((string) $firstPillar->avatar_path))
            ->has('pillars.0', fn (Assert $pillar) => $pillar
                ->hasAll(['id', 'title', 'description', 'avatar_url'])
                ->missing('avatar_path')
                ->etc(),
            ),
        );

    $props = adminPillarResponseProps($response);

    expect($props['pillars'][0]['avatar_url'])
        ->toBe(Storage::disk('public')->url((string) $secondPillar->avatar_path))
        ->and($props['pillars'][0]['avatar_url'])
        ->not->toBe(Storage::disk('public')->url((string) $member->photo_path));

    $this->actingAs($user)
        ->put(route('admin.pillars.update', $firstPillar), adminPillarPayload([
            'title' => 'Pilar Pertama Diperbarui',
            'description' => 'Deskripsi diperbarui publik.',
            'sort_order' => 1,
        ]))
        ->assertSessionHasNoErrors();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('pillars', 2)
            ->where('pillars.0.id', $firstPillar->id)
            ->where('pillars.0.title', 'Pilar Pertama Diperbarui')
            ->where('pillars.0.description', 'Deskripsi diperbarui publik.')
            ->where('pillars.1.id', $secondPillar->id)
            ->etc(),
        );

    $this->actingAs($user)
        ->delete(route('admin.pillars.destroy', $firstPillar))
        ->assertSessionHasNoErrors();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('pillars', 1)
            ->where('pillars.0.id', $secondPillar->id)
            ->etc(),
        );

    $this->actingAs($user)
        ->delete(route('admin.pillars.destroy', $secondPillar))
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('admin.pillars.store'), adminPillarPayload([
            'title' => 'Pilar Tanpa Ikon Publik',
            'sort_order' => 1,
        ]))
        ->assertSessionHasNoErrors();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('pillars', 1)
            ->where('pillars.0.avatar_url', app(ResolveImageUrl::class)->placeholderUrl())
            ->etc(),
        );
});
