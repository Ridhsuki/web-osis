<?php

use App\Models\Division;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('authenticated administrators can view divisions ordered by sort order and id with accurate member counts', function () {
    $user = User::factory()->withoutEmail()->create();

    $third = Division::factory()->create([
        'name' => 'Divisi Humas',
        'sort_order' => 2,
    ]);
    $first = Division::factory()->create([
        'name' => 'Badan Pengurus Harian',
        'sort_order' => 1,
    ]);
    $second = Division::factory()->create([
        'name' => 'Divisi Keagamaan',
        'sort_order' => 1,
    ]);

    Member::factory()->count(3)->create(['division_id' => $first->id]);
    Member::factory()->count(1)->create(['division_id' => $third->id]);

    $this->actingAs($user)
        ->get(route('admin.divisions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/divisions/index')
            ->has('divisions', 3)
            ->has('divisions.0', fn (Assert $item) => $item
                ->where('id', $first->id)
                ->where('name', 'Badan Pengurus Harian')
                ->where('sort_order', 1)
                ->where('members_count', 3)
                ->missing('name_key'),
            )
            ->where('divisions.1.id', $second->id)
            ->where('divisions.1.members_count', 0)
            ->where('divisions.2.id', $third->id)
            ->where('divisions.2.members_count', 1),
        );
});

test('guests cannot access any admin division endpoint', function () {
    $division = Division::factory()->create([
        'name' => 'Divisi Awal',
        'sort_order' => 1,
    ]);

    $this->get(route('admin.divisions.index'))
        ->assertRedirect(route('login'));

    $this->post(route('admin.divisions.store'), [
        'name' => 'Divisi Baru',
        'sort_order' => 2,
    ])->assertRedirect(route('login'));

    $this->put(route('admin.divisions.update', $division), [
        'name' => 'Divisi Diubah',
        'sort_order' => 3,
    ])->assertRedirect(route('login'));

    $this->patch(route('admin.divisions.update', $division), [
        'name' => 'Divisi Diubah Patch',
        'sort_order' => 4,
    ])->assertRedirect(route('login'));

    $this->delete(route('admin.divisions.destroy', $division))
        ->assertRedirect(route('login'));

    expect(Division::query()->count())->toBe(1)
        ->and($division->fresh()?->name)->toBe('Divisi Awal');
});

test('authenticated administrators can create a division', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->post(route('admin.divisions.store'), [
            'name' => '  Divisi Literasi & Riset  ',
            'sort_order' => 4,
        ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.divisions.index'));

    expect(session('inertia.flash_data.toast'))->toBe([
        'type' => 'success',
        'message' => 'Divisi "Divisi Literasi & Riset" berhasil ditambahkan.',
    ]);

    $division = Division::query()->where('name_key', 'divisi literasi & riset')->first();

    expect($division)->not->toBeNull()
        ->and($division?->name)->toBe('Divisi Literasi & Riset')
        ->and($division?->sort_order)->toBe(4);
});

test('authenticated administrators can update a division and keep its own name', function () {
    $user = User::factory()->create();
    $division = Division::factory()->create([
        'name' => 'Divisi Pendidikan',
        'sort_order' => 2,
    ]);

    // Keeping the same name with different casing and updating sort_order succeeds.
    $this->actingAs($user)
        ->put(route('admin.divisions.update', $division), [
            'name' => '  divisi pendidikan  ',
            'sort_order' => 1,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.divisions.index'));

    expect($division->fresh()->name)->toBe('divisi pendidikan')
        ->and($division->fresh()->sort_order)->toBe(1);

    // Renaming via PATCH also succeeds with success toast.
    $this->actingAs($user)
        ->patch(route('admin.divisions.update', $division), [
            'name' => 'Divisi Pendidikan & Prestasi',
            'sort_order' => 3,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.divisions.index'));

    expect(session('inertia.flash_data.toast'))->toBe([
        'type' => 'success',
        'message' => 'Divisi "Divisi Pendidikan & Prestasi" berhasil diperbarui.',
    ])
        ->and($division->fresh()->name)->toBe('Divisi Pendidikan & Prestasi')
        ->and($division->fresh()->sort_order)->toBe(3);
});

test('duplicate division names are rejected when creating regardless of case or surrounding whitespace', function () {
    $user = User::factory()->create();
    Division::factory()->create([
        'name' => 'Divisi Media & Kreativitas',
        'sort_order' => 1,
    ]);

    foreach (['Divisi Media & Kreativitas', 'divisi media & kreativitas', '  DIVISI MEDIA & KREATIVITAS  '] as $duplicateName) {
        $this->actingAs($user)
            ->from(route('admin.divisions.index'))
            ->post(route('admin.divisions.store'), [
                'name' => $duplicateName,
                'sort_order' => 2,
            ])
            ->assertRedirect(route('admin.divisions.index'))
            ->assertSessionHasErrors('name');
    }

    expect(Division::query()->count())->toBe(1);
});

test('duplicate division names are rejected when updating to another divisions name', function () {
    $user = User::factory()->create();
    $existing = Division::factory()->create([
        'name' => 'Badan Pengurus Harian',
        'sort_order' => 1,
    ]);
    $target = Division::factory()->create([
        'name' => 'Divisi Dakwah',
        'sort_order' => 2,
    ]);

    $this->actingAs($user)
        ->from(route('admin.divisions.index'))
        ->put(route('admin.divisions.update', $target), [
            'name' => '  badan pengurus harian ',
            'sort_order' => 2,
        ])
        ->assertRedirect(route('admin.divisions.index'))
        ->assertSessionHasErrors('name');

    expect($target->fresh()->name)->toBe('Divisi Dakwah')
        ->and($existing->fresh()->name)->toBe('Badan Pengurus Harian');
});

test('empty division can be deleted', function () {
    $user = User::factory()->create();
    $division = Division::factory()->create([
        'name' => 'Divisi Sementara',
        'sort_order' => 5,
    ]);

    $this->actingAs($user)
        ->delete(route('admin.divisions.destroy', $division))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.divisions.index'));

    expect(session('inertia.flash_data.toast'))->toBe([
        'type' => 'success',
        'message' => 'Divisi "Divisi Sementara" berhasil dihapus.',
    ])
        ->and(Division::query()->whereKey($division->id)->exists())->toBeFalse();
});

test('division with members cannot be deleted and connected members remain intact', function () {
    $user = User::factory()->create();
    $division = Division::factory()->create([
        'name' => 'Divisi Keagamaan',
        'sort_order' => 1,
    ]);

    $memberA = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Zaidan Hakim',
    ]);
    $memberB = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Aisyah Rahma',
    ]);

    $response = $this->actingAs($user)
        ->from(route('admin.divisions.index'))
        ->delete(route('admin.divisions.destroy', $division));

    $expectedMessage = 'Divisi "Divisi Keagamaan" tidak dapat dihapus karena masih memiliki 2 anggota. Pindahkan atau hapus anggota terkait terlebih dahulu.';

    $response->assertRedirect(route('admin.divisions.index'))
        ->assertSessionHasErrors([
            'division' => $expectedMessage,
        ]);

    expect(session('inertia.flash_data.toast'))->toBe([
        'type' => 'error',
        'message' => $expectedMessage,
    ])
        ->and(Division::query()->whereKey($division->id)->exists())->toBeTrue()
        ->and(Member::query()->where('division_id', $division->id)->count())->toBe(2)
        ->and($memberA->fresh()?->division_id)->toBe($division->id)
        ->and($memberB->fresh()?->division_id)->toBe($division->id);

    // Database-level foreign key restriction also rejects direct deletion while members exist.
    expect(fn () => $division->delete())->toThrow(QueryException::class);
    expect(Division::query()->whereKey($division->id)->exists())->toBeTrue()
        ->and(Member::query()->whereKey($memberA->id)->exists())->toBeTrue()
        ->and(Member::query()->whereKey($memberB->id)->exists())->toBeTrue();
});

test('divisions index loads member counts without n plus one queries', function () {
    $user = User::factory()->create();

    $countQueries = function () use ($user): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $this->actingAs($user)
                ->get(route('admin.divisions.index'))
                ->assertOk();

            return count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    };

    $singleDivision = Division::factory()->create(['sort_order' => 1]);
    Member::factory()->count(2)->create(['division_id' => $singleDivision->id]);

    $queriesWithOneDivision = $countQueries();

    $moreDivisions = Division::factory()->count(10)->create();

    foreach ($moreDivisions as $division) {
        Member::factory()->count(3)->create(['division_id' => $division->id]);
    }

    $queriesWithElevenDivisions = $countQueries();

    expect($queriesWithOneDivision)->toBeLessThanOrEqual(4)
        ->and($queriesWithElevenDivisions)->toBe($queriesWithOneDivision);
});

dataset('invalidDivisionPayloads', [
    'missing name' => [['sort_order' => 1], ['name']],
    'blank name' => [['name' => '   ', 'sort_order' => 1], ['name']],
    'name exceeds max length' => [['name' => str_repeat('a', 192), 'sort_order' => 1], ['name']],
    'missing sort_order' => [['name' => 'Divisi Baru'], ['sort_order']],
    'non numeric sort_order' => [['name' => 'Divisi Baru', 'sort_order' => 'abc'], ['sort_order']],
    'decimal sort_order' => [['name' => 'Divisi Baru', 'sort_order' => 1.5], ['sort_order']],
    'zero sort_order' => [['name' => 'Divisi Baru', 'sort_order' => 0], ['sort_order']],
    'negative sort_order' => [['name' => 'Divisi Baru', 'sort_order' => -2], ['sort_order']],
    'overflow sort_order' => [['name' => 'Divisi Baru', 'sort_order' => 4294967296], ['sort_order']],
]);

test('division create and update validate name and sort_order rules', function (array $payload, array $expectedErrorFields) {
    $user = User::factory()->create();
    $division = Division::factory()->create([
        'name' => 'Divisi Tetap',
        'sort_order' => 2,
    ]);

    $this->actingAs($user)
        ->from(route('admin.divisions.index'))
        ->post(route('admin.divisions.store'), $payload)
        ->assertRedirect(route('admin.divisions.index'))
        ->assertSessionHasErrors($expectedErrorFields);

    $this->actingAs($user)
        ->from(route('admin.divisions.index'))
        ->put(route('admin.divisions.update', $division), $payload)
        ->assertRedirect(route('admin.divisions.index'))
        ->assertSessionHasErrors($expectedErrorFields);

    expect($division->fresh()->name)->toBe('Divisi Tetap')
        ->and($division->fresh()->sort_order)->toBe(2);
})->with('invalidDivisionPayloads');
