<?php

use App\Enums\Gender;
use App\Enums\HomepagePosition;
use App\Enums\TransactionType;
use App\Models\Division;
use App\Models\FinanceTransaction;
use App\Models\GalleryItem;
use App\Models\HomepageMedia;
use App\Models\HomepageSlot;
use App\Models\Member;
use App\Models\NewsArticle;
use App\Models\Pillar;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

it('maps all domain models to their conventional plural english tables', function () {
    expect((new Division)->getTable())->toBe('divisions')
        ->and((new Member)->getTable())->toBe('members')
        ->and((new NewsArticle)->getTable())->toBe('news_articles')
        ->and((new GalleryItem)->getTable())->toBe('gallery_items')
        ->and((new Pillar)->getTable())->toBe('pillars')
        ->and((new HomepageMedia)->getTable())->toBe('homepage_media')
        ->and((new HomepageSlot)->getTable())->toBe('homepage_slots')
        ->and((new FinanceTransaction)->getTable())->toBe('finance_transactions');
});

it('creates all domain tables with portable column definitions and no native enum or json columns', function () {
    $expectedTables = [
        'divisions' => [
            'id' => ['nullable' => false],
            'name' => ['nullable' => false, 'type' => 'varchar'],
            'name_key' => ['nullable' => false, 'type' => 'varchar'],
            'sort_order' => ['nullable' => false],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'members' => [
            'id' => ['nullable' => false],
            'division_id' => ['nullable' => false],
            'name' => ['nullable' => false, 'type' => 'varchar'],
            'gender' => ['nullable' => false, 'type' => 'varchar'],
            'photo_path' => ['nullable' => true, 'type' => 'varchar'],
            'vision_mission' => ['nullable' => false, 'type' => 'text'],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'news_articles' => [
            'id' => ['nullable' => false],
            'title' => ['nullable' => false, 'type' => 'varchar'],
            'slug' => ['nullable' => false, 'type' => 'varchar'],
            'content' => ['nullable' => false],
            'image_path' => ['nullable' => true, 'type' => 'varchar'],
            'published_date' => ['nullable' => false, 'type' => 'date'],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'gallery_items' => [
            'id' => ['nullable' => false],
            'title' => ['nullable' => false, 'type' => 'varchar'],
            'image_path' => ['nullable' => false, 'type' => 'varchar'],
            'description' => ['nullable' => false, 'type' => 'text'],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'pillars' => [
            'id' => ['nullable' => false],
            'title' => ['nullable' => false, 'type' => 'varchar'],
            'description' => ['nullable' => false, 'type' => 'text'],
            'avatar_path' => ['nullable' => true, 'type' => 'varchar'],
            'sort_order' => ['nullable' => false],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'homepage_media' => [
            'id' => ['nullable' => false],
            'title' => ['nullable' => false, 'type' => 'varchar'],
            'position' => ['nullable' => false, 'type' => 'varchar'],
            'image_path' => ['nullable' => false, 'type' => 'varchar'],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'homepage_slots' => [
            'id' => ['nullable' => false],
            'slot' => ['nullable' => false, 'type' => 'varchar'],
            'homepage_media_id' => ['nullable' => true],
            'created_at' => ['nullable' => true],
            'updated_at' => ['nullable' => true],
        ],
        'finance_transactions' => [
            'id' => ['nullable' => false],
            'transaction_date' => ['nullable' => false, 'type' => 'date'],
            'transaction_type' => ['nullable' => false, 'type' => 'varchar'],
            'category' => ['nullable' => false, 'type' => 'varchar'],
            'description' => ['nullable' => false, 'type' => 'text'],
            'amount' => ['nullable' => false],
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
            [$databaseName, 'divisions', 'members', 'news_articles', 'gallery_items', 'pillars', 'homepage_media', 'homepage_slots', 'finance_transactions'],
        );

        expect($tables)->toHaveCount(8);

        foreach ($tables as $table) {
            expect($table->TABLE_COLLATION)->toBe('utf8mb4_unicode_ci');
        }
    }
});

it('defines all expected unique indexes, query indexes, and foreign keys', function () {
    $expectedIndexes = [
        'divisions' => [
            ['columns' => ['name_key'], 'unique' => true],
            ['columns' => ['sort_order', 'id'], 'unique' => false],
        ],
        'members' => [
            ['columns' => ['division_id', 'gender'], 'unique' => false],
            ['columns' => ['gender'], 'unique' => false],
            ['columns' => ['name'], 'unique' => false],
        ],
        'news_articles' => [
            ['columns' => ['slug'], 'unique' => true],
            ['columns' => ['published_date', 'id'], 'unique' => false],
        ],
        'gallery_items' => [
            ['columns' => ['created_at', 'id'], 'unique' => false],
        ],
        'pillars' => [
            ['columns' => ['sort_order', 'id'], 'unique' => false],
        ],
        'homepage_media' => [
            ['columns' => ['position', 'created_at'], 'unique' => false],
        ],
        'homepage_slots' => [
            ['columns' => ['slot'], 'unique' => true],
            ['columns' => ['homepage_media_id'], 'unique' => false],
        ],
        'finance_transactions' => [
            ['columns' => ['transaction_date', 'id'], 'unique' => false],
            ['columns' => ['transaction_type', 'transaction_date', 'id'], 'unique' => false],
            ['columns' => ['category'], 'unique' => false],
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

    $memberFks = collect(Schema::getForeignKeys('members'));
    $divisionFk = $memberFks->first(fn (array $fk): bool => $fk['columns'] === ['division_id']);

    expect($divisionFk)->not->toBeNull()
        ->and($divisionFk['foreign_table'])->toBe('divisions')
        ->and($divisionFk['foreign_columns'])->toBe(['id'])
        ->and(strtolower($divisionFk['on_delete']))->toBe('restrict');

    $slotFks = collect(Schema::getForeignKeys('homepage_slots'));
    $mediaFk = $slotFks->first(fn (array $fk): bool => $fk['columns'] === ['homepage_media_id']);

    expect($mediaFk)->not->toBeNull()
        ->and($mediaFk['foreign_table'])->toBe('homepage_media')
        ->and($mediaFk['foreign_columns'])->toBe(['id'])
        ->and(strtolower($mediaFk['on_delete']))->toBe('set null');
});

it('enforces restrictive foreign key and one-to-many relationship between divisions and members', function () {
    $division = Division::query()->create([
        'name' => 'Badan Pengurus Harian (BPH)',
        'sort_order' => 1,
    ]);

    $member = Member::query()->create([
        'division_id' => $division->id,
        'name' => 'Muhammad Rayyan Al-Fatih',
        'gender' => Gender::Male,
        'photo_path' => null,
        'vision_mission' => 'Mewujudkan OSIS berkarakter Qurani.',
    ]);

    expect($member->division->is($division))->toBeTrue()
        ->and($division->members)->toHaveCount(1)
        ->and($division->members->first()?->is($member))->toBeTrue();

    expect(fn () => Member::query()->create([
        'division_id' => 999999,
        'name' => 'Anggota Invalid',
        'gender' => Gender::Female,
        'vision_mission' => 'Visi misi',
    ]))->toThrow(QueryException::class);

    expect(fn () => $division->delete())->toThrow(QueryException::class);
    expect(Division::query()->whereKey($division->id)->exists())->toBeTrue()
        ->and(Member::query()->whereKey($member->id)->exists())->toBeTrue();

    $emptyDivision = Division::query()->create([
        'name' => 'Divisi Sementara',
        'sort_order' => 99,
    ]);

    expect($emptyDivision->delete())->toBeTrue()
        ->and(Division::query()->whereKey($emptyDivision->id)->exists())->toBeFalse();
});

it('enforces nullable null-on-delete foreign key and shared media slots between homepage_media and homepage_slots', function () {
    $heroSlot = HomepageSlot::query()->create([
        'slot' => HomepagePosition::Hero,
        'homepage_media_id' => null,
    ]);

    expect($heroSlot->homepage_media_id)->toBeNull()
        ->and($heroSlot->homepageMedia)->toBeNull();

    $media = HomepageMedia::query()->create([
        'title' => 'Foto Utama OSIS',
        'position' => HomepagePosition::Hero,
        'image_path' => 'osis/homepage/hero-default.jpg',
    ]);

    $heroSlot->update(['homepage_media_id' => $media->id]);

    $bannerSlot = HomepageSlot::query()->create([
        'slot' => HomepagePosition::Banner,
        'homepage_media_id' => $media->id,
    ]);

    expect($heroSlot->fresh()->homepageMedia?->is($media))->toBeTrue()
        ->and($bannerSlot->fresh()->homepageMedia?->is($media))->toBeTrue()
        ->and($media->slots()->count())->toBe(2);

    expect($media->delete())->toBeTrue();

    expect($heroSlot->fresh()->homepage_media_id)->toBeNull()
        ->and($heroSlot->fresh()->homepageMedia)->toBeNull()
        ->and($bannerSlot->fresh()->homepage_media_id)->toBeNull()
        ->and($bannerSlot->fresh()->homepageMedia)->toBeNull();
});

it('persists backed enums as english strings, preserves indonesian labels, casts to enum instances, and rejects invalid values', function () {
    expect(Gender::Male->label())->toBe('Ikhwan')
        ->and(Gender::Female->label())->toBe('Akhwat')
        ->and(TransactionType::Income->label())->toBe('Pemasukan')
        ->and(TransactionType::Expense->label())->toBe('Pengeluaran')
        ->and(HomepagePosition::Hero->label())->toBe('Hero Utama')
        ->and(HomepagePosition::Banner->label())->toBe('Banner Pengenalan');

    $division = Division::query()->create([
        'name' => 'Divisi Keagamaan',
        'sort_order' => 2,
    ]);

    $member = Member::query()->create([
        'division_id' => $division->id,
        'name' => 'Aisyah Humaira',
        'gender' => 'female',
        'vision_mission' => 'Tata kelola rapi.',
    ]);

    $media = HomepageMedia::query()->create([
        'title' => 'Banner Utama',
        'position' => 'banner',
        'image_path' => 'osis/homepage/banner.jpg',
    ]);

    $slot = HomepageSlot::query()->create([
        'slot' => 'hero',
        'homepage_media_id' => $media->id,
    ]);

    $transaction = FinanceTransaction::query()->create([
        'transaction_date' => '2026-01-15',
        'transaction_type' => 'income',
        'category' => 'Dana Bantuan Sekolah',
        'description' => 'Alokasi semester genap',
        'amount' => 3500000,
    ]);

    expect(DB::table('members')->where('id', $member->id)->value('gender'))->toBe('female')
        ->and(DB::table('homepage_media')->where('id', $media->id)->value('position'))->toBe('banner')
        ->and(DB::table('homepage_slots')->where('id', $slot->id)->value('slot'))->toBe('hero')
        ->and(DB::table('finance_transactions')->where('id', $transaction->id)->value('transaction_type'))->toBe('income');

    expect($member->fresh()->gender)->toBe(Gender::Female)
        ->and($media->fresh()->position)->toBe(HomepagePosition::Banner)
        ->and($slot->fresh()->slot)->toBe(HomepagePosition::Hero)
        ->and($transaction->fresh()->transaction_type)->toBe(TransactionType::Income);

    expect(fn () => new Member(['gender' => 'ikhwan']))->toThrow(ValueError::class)
        ->and(fn () => new HomepageMedia(['position' => 'sidebar']))->toThrow(ValueError::class)
        ->and(fn () => new HomepageSlot(['slot' => 'footer']))->toThrow(ValueError::class)
        ->and(fn () => new FinanceTransaction(['transaction_type' => 'pemasukan']))->toThrow(ValueError::class);

    $validator = Validator::make([
        'gender' => 'unknown',
        'position' => 'footer',
        'transaction_type' => 'debt',
    ], [
        'gender' => [Rule::enum(Gender::class)],
        'position' => [Rule::enum(HomepagePosition::class)],
        'transaction_type' => [Rule::enum(TransactionType::class)],
    ]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->keys())->toBe(['gender', 'position', 'transaction_type']);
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

    $article = NewsArticle::query()->create([
        'title' => 'Pelantikan Pengurus OSIS',
        'slug' => '  Pelantikan-Pengurus-OSIS  ',
        'content' => 'Isi berita lengkap.',
        'published_date' => '2026-02-24',
    ]);

    expect($article->slug)->toBe('pelantikan-pengurus-osis');

    expect(fn () => NewsArticle::query()->create([
        'title' => 'Pelantikan Pengurus OSIS',
        'slug' => 'PELANTIKAN-PENGURUS-OSIS',
        'content' => 'Duplikat slug.',
        'published_date' => '2026-02-25',
    ]))->toThrow(QueryException::class);

    $division = Division::query()->create([
        'name' => '  Divisi Pendidikan  ',
        'sort_order' => 3,
    ]);

    expect($division->name)->toBe('Divisi Pendidikan')
        ->and($division->name_key)->toBe('divisi pendidikan');

    expect(fn () => Division::query()->create([
        'name' => 'DIVISI PENDIDIKAN',
        'sort_order' => 4,
    ]))->toThrow(QueryException::class);

    HomepageSlot::query()->create([
        'slot' => HomepagePosition::Hero,
        'homepage_media_id' => null,
    ]);

    expect(fn () => HomepageSlot::query()->create([
        'slot' => HomepagePosition::Hero,
        'homepage_media_id' => null,
    ]))->toThrow(QueryException::class);
});

it('enforces case-insensitive division name uniqueness via name_key across engines while preserving display casing', function () {
    $bph = Division::query()->create([
        'name' => '  Badan Pengurus Harian  ',
        'name_key' => 'manual-override-ignored',
        'sort_order' => 1,
    ]);

    expect($bph->fresh()->name)->toBe('Badan Pengurus Harian')
        ->and($bph->fresh()->name_key)->toBe('badan pengurus harian')
        ->and($bph->toArray())->not->toHaveKey('name_key');

    expect(fn () => Division::query()->create([
        'name' => 'badan pengurus harian',
        'sort_order' => 2,
    ]))->toThrow(QueryException::class);

    expect(fn () => Division::query()->create([
        'name' => ' BADAN PENGURUS HARIAN ',
        'sort_order' => 3,
    ]))->toThrow(QueryException::class);

    $otherDivision = Division::query()->create([
        'name' => 'Divisi Humas & Dakwah',
        'sort_order' => 2,
    ]);

    expect($otherDivision->name)->toBe('Divisi Humas & Dakwah')
        ->and($otherDivision->name_key)->toBe('divisi humas & dakwah');

    $bph->update([
        'name' => '  Badan Pengurus Inti  ',
        'name_key' => 'another-ignored-override',
    ]);

    expect($bph->fresh()->name)->toBe('Badan Pengurus Inti')
        ->and($bph->fresh()->name_key)->toBe('badan pengurus inti');

    expect(fn () => Division::query()->create([
        'name' => 'BADAN PENGURUS INTI',
        'sort_order' => 4,
    ]))->toThrow(QueryException::class);

    $reused = Division::query()->create([
        'name' => 'Badan Pengurus Harian',
        'sort_order' => 5,
    ]);

    expect($reused->name)->toBe('Badan Pengurus Harian')
        ->and($reused->name_key)->toBe('badan pengurus harian');
});

it('persists news_articles, gallery_items, pillars, and finance_transactions attributes with expected types and casts', function () {
    $article = NewsArticle::query()->create([
        'title' => 'Musabaqah Hifdzil Quran',
        'slug' => 'musabaqah-hifdzil-quran',
        'content' => "Paragraf pertama.\n\nParagraf kedua.",
        'image_path' => null,
        'published_date' => '2026-02-16',
    ]);

    $galleryItem = GalleryItem::query()->create([
        'title' => 'Upacara Pelantikan',
        'image_path' => 'osis/gallery/pelantikan.jpg',
        'description' => 'Momen pengukuhan pengurus OSIS.',
    ]);

    $pillar = Pillar::query()->create([
        'title' => 'Karakter Qurani & Adab',
        'description' => 'Menjadikan nilai Al-Quran sebagai fondasi.',
        'avatar_path' => null,
        'sort_order' => 1,
    ]);

    $transaction = FinanceTransaction::query()->create([
        'transaction_date' => '2026-02-05',
        'transaction_type' => TransactionType::Expense,
        'category' => 'Bakti Sosial',
        'description' => 'Paket sembako Jumat Berkah',
        'amount' => 5000000000,
    ]);

    expect($article->fresh()->published_date)->toBeInstanceOf(CarbonImmutable::class)
        ->and($article->fresh()->published_date->toDateString())->toBe('2026-02-16')
        ->and($article->fresh()->image_path)->toBeNull()
        ->and($galleryItem->fresh()->image_path)->toBe('osis/gallery/pelantikan.jpg')
        ->and($pillar->fresh()->sort_order)->toBe(1)
        ->and($pillar->fresh()->avatar_path)->toBeNull()
        ->and($transaction->fresh()->transaction_date)->toBeInstanceOf(CarbonImmutable::class)
        ->and($transaction->fresh()->amount)->toBe(5000000000);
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

        expect(Schema::connection('domain_rollback_sqlite')->hasTable('finance_transactions'))->toBeTrue()
            ->and(Schema::connection('domain_rollback_sqlite')->hasTable('members'))->toBeTrue();

        foreach (array_reverse($migrationFiles) as $file) {
            (require $file)->down();
        }

        foreach (['divisions', 'members', 'news_articles', 'gallery_items', 'pillars', 'homepage_media', 'homepage_slots', 'finance_transactions'] as $table) {
            expect(Schema::connection('domain_rollback_sqlite')->hasTable($table))->toBeFalse();
        }

        foreach ($migrationFiles as $file) {
            (require $file)->up();
        }

        expect(Schema::connection('domain_rollback_sqlite')->hasTable('homepage_slots'))->toBeTrue();
    } finally {
        DB::setDefaultConnection($originalDefault);
        DB::purge('domain_rollback_sqlite');
    }
});
