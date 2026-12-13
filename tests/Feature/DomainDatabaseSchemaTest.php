<?php

use App\Enums\JenisKelamin;
use App\Enums\JenisTransaksi;
use App\Enums\PosisiBeranda;
use App\Models\Anggota;
use App\Models\BerandaMedia;
use App\Models\BerandaSlot;
use App\Models\Berita;
use App\Models\DanaOsis;
use App\Models\Divisi;
use App\Models\Galeri;
use App\Models\Pilar;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

it('creates all domain tables with portable column definitions and no native enum or json columns', function () {
    $expectedTables = [
        'divisi' => [
            'id' => ['nullable' => false],
            'nama_divisi' => ['nullable' => false, 'type' => 'varchar'],
            'urutan' => ['nullable' => false],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'anggota' => [
            'id' => ['nullable' => false],
            'divisi_id' => ['nullable' => false],
            'nama' => ['nullable' => false, 'type' => 'varchar'],
            'jenis_kelamin' => ['nullable' => false, 'type' => 'varchar'],
            'foto' => ['nullable' => true, 'type' => 'varchar'],
            'visi_misi' => ['nullable' => false, 'type' => 'text'],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'berita' => [
            'id' => ['nullable' => false],
            'judul' => ['nullable' => false, 'type' => 'varchar'],
            'slug' => ['nullable' => false, 'type' => 'varchar'],
            'isi' => ['nullable' => false],
            'gambar' => ['nullable' => true, 'type' => 'varchar'],
            'tanggal' => ['nullable' => false, 'type' => 'date'],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'galeri' => [
            'id' => ['nullable' => false],
            'judul' => ['nullable' => false, 'type' => 'varchar'],
            'foto' => ['nullable' => false, 'type' => 'varchar'],
            'keterangan' => ['nullable' => false, 'type' => 'text'],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'pilar' => [
            'id' => ['nullable' => false],
            'title' => ['nullable' => false, 'type' => 'varchar'],
            'deskripsi' => ['nullable' => false, 'type' => 'text'],
            'avatar' => ['nullable' => true, 'type' => 'varchar'],
            'urutan' => ['nullable' => false],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'beranda_media' => [
            'id' => ['nullable' => false],
            'judul' => ['nullable' => false, 'type' => 'varchar'],
            'posisi' => ['nullable' => false, 'type' => 'varchar'],
            'foto' => ['nullable' => false, 'type' => 'varchar'],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'beranda_slots' => [
            'id' => ['nullable' => false],
            'slot' => ['nullable' => false, 'type' => 'varchar'],
            'beranda_media_id' => ['nullable' => true],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'dana_osis' => [
            'id' => ['nullable' => false],
            'tanggal' => ['nullable' => false, 'type' => 'date'],
            'jenis' => ['nullable' => false, 'type' => 'varchar'],
            'kategori' => ['nullable' => false, 'type' => 'varchar'],
            'keterangan' => ['nullable' => false, 'type' => 'text'],
            'nominal' => ['nullable' => false],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
    ];

    foreach ($expectedTables as $table => $expectedColumns) {
        expect(Schema::hasTable($table))->toBeTrue();

        $columns = collect(Schema::getColumns($table))->keyBy('name');

        expect($columns->keys()->all())->toBe(array_keys($expectedColumns));

        foreach ($expectedColumns as $name => $spec) {
            $column = $columns->get($name);

            expect($column)->not->toBeNull()
                ->and($column['nullable'])->toBe($spec['nullable'])
                ->and($column['generation'])->toBeNull()
                ->and($column['type_name'])->not->toBeIn(['enum', 'json', 'jsonb']);

            if (isset($spec['type'])) {
                expect($column['type_name'])->toBe($spec['type']);
            }
        }
    }
});

it('uses portable utf8mb4_unicode_ci collation on mysql and enables foreign keys on sqlite', function () {
    $driver = DB::connection()->getDriverName();

    if ($driver === 'sqlite') {
        expect((int) DB::scalar('PRAGMA foreign_keys'))->toBe(1);
    }

    if (in_array($driver, ['mysql', 'mariadb'], true)) {
        $databaseName = DB::connection()->getDatabaseName();
        $tables = DB::select(
            'SELECT TABLE_NAME, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN (?, ?, ?, ?, ?, ?, ?, ?)',
            [$databaseName, 'divisi', 'anggota', 'berita', 'galeri', 'pilar', 'beranda_media', 'beranda_slots', 'dana_osis'],
        );

        expect($tables)->toHaveCount(8);

        foreach ($tables as $table) {
            expect($table->TABLE_COLLATION)->toBe('utf8mb4_unicode_ci');
        }
    }
});

it('defines all expected unique indexes, query indexes, and foreign keys', function () {
    $expectedIndexes = [
        'divisi' => [
            ['columns' => ['nama_divisi'], 'unique' => true],
            ['columns' => ['urutan', 'id'], 'unique' => false],
        ],
        'anggota' => [
            ['columns' => ['divisi_id', 'jenis_kelamin'], 'unique' => false],
            ['columns' => ['jenis_kelamin'], 'unique' => false],
            ['columns' => ['nama'], 'unique' => false],
        ],
        'berita' => [
            ['columns' => ['slug'], 'unique' => true],
            ['columns' => ['tanggal', 'id'], 'unique' => false],
        ],
        'galeri' => [
            ['columns' => ['created_at', 'id'], 'unique' => false],
        ],
        'pilar' => [
            ['columns' => ['urutan', 'id'], 'unique' => false],
        ],
        'beranda_media' => [
            ['columns' => ['posisi', 'created_at'], 'unique' => false],
        ],
        'beranda_slots' => [
            ['columns' => ['slot'], 'unique' => true],
            ['columns' => ['beranda_media_id'], 'unique' => false],
        ],
        'dana_osis' => [
            ['columns' => ['tanggal', 'id'], 'unique' => false],
            ['columns' => ['jenis', 'tanggal', 'id'], 'unique' => false],
            ['columns' => ['kategori'], 'unique' => false],
        ],
    ];

    foreach ($expectedIndexes as $table => $requirements) {
        $indexes = collect(Schema::getIndexes($table));

        foreach ($requirements as $requirement) {
            $match = $indexes->first(
                fn (array $index): bool => $index['columns'] === $requirement['columns']
                    && $index['unique'] === $requirement['unique'],
            );

            expect($match)->not->toBeNull("Missing index on {$table}: ".implode(',', $requirement['columns']));
        }
    }

    $anggotaFks = collect(Schema::getForeignKeys('anggota'));
    $divisiFk = $anggotaFks->first(fn (array $fk): bool => $fk['columns'] === ['divisi_id']);

    expect($divisiFk)->not->toBeNull()
        ->and($divisiFk['foreign_table'])->toBe('divisi')
        ->and($divisiFk['foreign_columns'])->toBe(['id'])
        ->and(strtolower($divisiFk['on_delete']))->toBe('restrict');

    $slotFks = collect(Schema::getForeignKeys('beranda_slots'));
    $mediaFk = $slotFks->first(fn (array $fk): bool => $fk['columns'] === ['beranda_media_id']);

    expect($mediaFk)->not->toBeNull()
        ->and($mediaFk['foreign_table'])->toBe('beranda_media')
        ->and($mediaFk['foreign_columns'])->toBe(['id'])
        ->and(strtolower($mediaFk['on_delete']))->toBe('set null');
});

it('enforces restrictive foreign key and one-to-many relationship between divisi and anggota', function () {
    $divisi = Divisi::query()->create([
        'nama_divisi' => 'Badan Pengurus Harian (BPH)',
        'urutan' => 1,
    ]);

    $anggota = Anggota::query()->create([
        'divisi_id' => $divisi->id,
        'nama' => 'Muhammad Rayyan Al-Fatih',
        'jenis_kelamin' => JenisKelamin::Ikhwan,
        'foto' => null,
        'visi_misi' => 'Mewujudkan OSIS berkarakter Qurani.',
    ]);

    expect($anggota->divisi->is($divisi))->toBeTrue()
        ->and($divisi->anggota)->toHaveCount(1)
        ->and($divisi->anggota->first()?->is($anggota))->toBeTrue();

    expect(fn () => Anggota::query()->create([
        'divisi_id' => 999999,
        'nama' => 'Anggota Invalid',
        'jenis_kelamin' => JenisKelamin::Akhwat,
        'visi_misi' => 'Visi misi',
    ]))->toThrow(QueryException::class);

    expect(fn () => $divisi->delete())->toThrow(QueryException::class);
    expect(Divisi::query()->whereKey($divisi->id)->exists())->toBeTrue()
        ->and(Anggota::query()->whereKey($anggota->id)->exists())->toBeTrue();

    $emptyDivisi = Divisi::query()->create([
        'nama_divisi' => 'Divisi Sementara',
        'urutan' => 99,
    ]);

    expect($emptyDivisi->delete())->toBeTrue()
        ->and(Divisi::query()->whereKey($emptyDivisi->id)->exists())->toBeFalse();
});

it('enforces nullable null-on-delete foreign key and shared media slots between beranda_media and beranda_slots', function () {
    $heroSlot = BerandaSlot::query()->create([
        'slot' => PosisiBeranda::Hero,
        'beranda_media_id' => null,
    ]);

    expect($heroSlot->beranda_media_id)->toBeNull()
        ->and($heroSlot->berandaMedia)->toBeNull();

    $media = BerandaMedia::query()->create([
        'judul' => 'Foto Utama OSIS',
        'posisi' => PosisiBeranda::Hero,
        'foto' => 'osis/beranda/hero-default.jpg',
    ]);

    $heroSlot->update(['beranda_media_id' => $media->id]);

    $bannerSlot = BerandaSlot::query()->create([
        'slot' => PosisiBeranda::Banner,
        'beranda_media_id' => $media->id,
    ]);

    expect($heroSlot->fresh()->berandaMedia?->is($media))->toBeTrue()
        ->and($bannerSlot->fresh()->berandaMedia?->is($media))->toBeTrue()
        ->and($media->slots()->count())->toBe(2);

    expect($media->delete())->toBeTrue();

    expect($heroSlot->fresh()->beranda_media_id)->toBeNull()
        ->and($heroSlot->fresh()->berandaMedia)->toBeNull()
        ->and($bannerSlot->fresh()->beranda_media_id)->toBeNull()
        ->and($bannerSlot->fresh()->berandaMedia)->toBeNull();
});

it('persists backed enums as strings, casts them to enum instances, and rejects invalid enum values', function () {
    $divisi = Divisi::query()->create([
        'nama_divisi' => 'Divisi Keagamaan',
        'urutan' => 2,
    ]);

    $anggota = Anggota::query()->create([
        'divisi_id' => $divisi->id,
        'nama' => 'Aisyah Humaira',
        'jenis_kelamin' => 'akhwat',
        'visi_misi' => 'Tata kelola rapi.',
    ]);

    $media = BerandaMedia::query()->create([
        'judul' => 'Banner Utama',
        'posisi' => 'banner',
        'foto' => 'osis/beranda/banner.jpg',
    ]);

    $slot = BerandaSlot::query()->create([
        'slot' => 'hero',
        'beranda_media_id' => $media->id,
    ]);

    $transaksi = DanaOsis::query()->create([
        'tanggal' => '2026-01-15',
        'jenis' => 'pemasukan',
        'kategori' => 'Dana Bantuan Sekolah',
        'keterangan' => 'Alokasi semester genap',
        'nominal' => 3500000,
    ]);

    expect(DB::table('anggota')->where('id', $anggota->id)->value('jenis_kelamin'))->toBe('akhwat')
        ->and(DB::table('beranda_media')->where('id', $media->id)->value('posisi'))->toBe('banner')
        ->and(DB::table('beranda_slots')->where('id', $slot->id)->value('slot'))->toBe('hero')
        ->and(DB::table('dana_osis')->where('id', $transaksi->id)->value('jenis'))->toBe('pemasukan');

    expect($anggota->fresh()->jenis_kelamin)->toBe(JenisKelamin::Akhwat)
        ->and($media->fresh()->posisi)->toBe(PosisiBeranda::Banner)
        ->and($slot->fresh()->slot)->toBe(PosisiBeranda::Hero)
        ->and($transaksi->fresh()->jenis)->toBe(JenisTransaksi::Pemasukan);

    expect(fn () => new Anggota(['jenis_kelamin' => 'invalid']))->toThrow(ValueError::class)
        ->and(fn () => new BerandaMedia(['posisi' => 'sidebar']))->toThrow(ValueError::class)
        ->and(fn () => new BerandaSlot(['slot' => 'footer']))->toThrow(ValueError::class)
        ->and(fn () => new DanaOsis(['jenis' => 'transfer']))->toThrow(ValueError::class);

    $validator = Validator::make([
        'jenis_kelamin' => 'unknown',
        'posisi' => 'footer',
        'jenis' => 'hutang',
    ], [
        'jenis_kelamin' => [Rule::enum(JenisKelamin::class)],
        'posisi' => [Rule::enum(PosisiBeranda::class)],
        'jenis' => [Rule::enum(JenisTransaksi::class)],
    ]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->keys())->toBe(['jenis_kelamin', 'posisi', 'jenis']);
});

it('enforces normalized unique fields consistently regardless of database collation', function () {
    $user = User::factory()->create([
        'username' => '  Osis.Admin  ',
        'email' => '  Admin@BaitulQuran.sch.id  ',
    ]);

    expect($user->username)->toBe('osis.admin')
        ->and($user->email)->toBe('admin@baitulquran.sch.id');

    expect(fn () => User::factory()->create(['username' => 'OSIS.ADMIN']))
        ->toThrow(QueryException::class);

    expect(fn () => User::factory()->create(['email' => 'ADMIN@BAITULQURAN.SCH.ID']))
        ->toThrow(QueryException::class);

    $firstNoEmail = User::factory()->create(['username' => 'no.email.1', 'email' => '   ']);
    $secondNoEmail = User::factory()->create(['username' => 'no.email.2', 'email' => null]);

    expect($firstNoEmail->email)->toBeNull()
        ->and($secondNoEmail->email)->toBeNull();

    $berita = Berita::query()->create([
        'judul' => 'Pelantikan Pengurus OSIS',
        'slug' => '  Pelantikan-Pengurus-OSIS  ',
        'isi' => 'Isi berita lengkap.',
        'tanggal' => '2026-02-24',
    ]);

    expect($berita->slug)->toBe('pelantikan-pengurus-osis');

    expect(fn () => Berita::query()->create([
        'judul' => 'Pelantikan Pengurus OSIS',
        'slug' => 'PELANTIKAN-PENGURUS-OSIS',
        'isi' => 'Duplikat slug.',
        'tanggal' => '2026-02-25',
    ]))->toThrow(QueryException::class);

    $divisi = Divisi::query()->create([
        'nama_divisi' => '  Divisi Pendidikan  ',
        'urutan' => 3,
    ]);

    expect($divisi->nama_divisi)->toBe('Divisi Pendidikan');

    expect(fn () => Divisi::query()->create([
        'nama_divisi' => 'Divisi Pendidikan',
        'urutan' => 4,
    ]))->toThrow(QueryException::class);

    BerandaSlot::query()->create([
        'slot' => PosisiBeranda::Hero,
        'beranda_media_id' => null,
    ]);

    expect(fn () => BerandaSlot::query()->create([
        'slot' => PosisiBeranda::Hero,
        'beranda_media_id' => null,
    ]))->toThrow(QueryException::class);
});

it('persists berita, galeri, pilar, and dana_osis attributes with expected types and casts', function () {
    $berita = Berita::query()->create([
        'judul' => 'Musabaqah Hifdzil Quran',
        'slug' => 'musabaqah-hifdzil-quran',
        'isi' => "Paragraf pertama.\n\nParagraf kedua.",
        'gambar' => null,
        'tanggal' => '2026-02-16',
    ]);

    $galeri = Galeri::query()->create([
        'judul' => 'Upacara Pelantikan',
        'foto' => 'osis/galeri/pelantikan.jpg',
        'keterangan' => 'Momen pengukuhan pengurus OSIS.',
    ]);

    $pilar = Pilar::query()->create([
        'title' => 'Karakter Qurani & Adab',
        'deskripsi' => 'Menjadikan nilai Al-Quran sebagai fondasi.',
        'avatar' => null,
        'urutan' => 1,
    ]);

    $dana = DanaOsis::query()->create([
        'tanggal' => '2026-02-05',
        'jenis' => JenisTransaksi::Pengeluaran,
        'kategori' => 'Bakti Sosial',
        'keterangan' => 'Paket sembako Jumat Berkah',
        'nominal' => 5000000000,
    ]);

    expect($berita->fresh()->tanggal)->toBeInstanceOf(CarbonImmutable::class)
        ->and($berita->fresh()->tanggal->toDateString())->toBe('2026-02-16')
        ->and($berita->fresh()->gambar)->toBeNull()
        ->and($galeri->fresh()->foto)->toBe('osis/galeri/pelantikan.jpg')
        ->and($pilar->fresh()->urutan)->toBe(1)
        ->and($pilar->fresh()->avatar)->toBeNull()
        ->and($dana->fresh()->tanggal)->toBeInstanceOf(CarbonImmutable::class)
        ->and($dana->fresh()->nominal)->toBe(5000000000);
});

it('rolls back and re-applies all domain migrations cleanly on sqlite', function () {
    config([
        'database.connections.domain_rollback_sqlite' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);

    $originalDefault = config('database.default');
    $migrationFiles = glob(database_path('migrations/2026_12_13_1000*.php'));
    sort($migrationFiles);

    expect($migrationFiles)->toHaveCount(8);

    try {
        DB::setDefaultConnection('domain_rollback_sqlite');

        foreach ($migrationFiles as $file) {
            (require $file)->up();
        }

        expect(Schema::connection('domain_rollback_sqlite')->hasTable('dana_osis'))->toBeTrue()
            ->and(Schema::connection('domain_rollback_sqlite')->hasTable('anggota'))->toBeTrue();

        foreach (array_reverse($migrationFiles) as $file) {
            (require $file)->down();
        }

        foreach (['divisi', 'anggota', 'berita', 'galeri', 'pilar', 'beranda_media', 'beranda_slots', 'dana_osis'] as $table) {
            expect(Schema::connection('domain_rollback_sqlite')->hasTable($table))->toBeFalse();
        }

        foreach ($migrationFiles as $file) {
            (require $file)->up();
        }

        expect(Schema::connection('domain_rollback_sqlite')->hasTable('beranda_slots'))->toBeTrue();
    } finally {
        DB::setDefaultConnection($originalDefault);
        DB::purge('domain_rollback_sqlite');
    }
});
