<?php

use App\Enums\Gender;
use App\Enums\HomepagePosition;
use App\Enums\MediaDirectory;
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
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoContentSeeder;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\FinanceTransactionSeeder;
use Database\Seeders\GalleryItemSeeder;
use Database\Seeders\HomepageMediaSeeder;
use Database\Seeders\HomepageSlotSeeder;
use Database\Seeders\MemberSeeder;
use Database\Seeders\NewsArticleSeeder;
use Database\Seeders\PillarSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

beforeEach(function () {
    config([
        'seeding.users' => [],
        'seeding.invalid' => false,
        'seeding.demo' => null,
    ]);
});

function runInEnvironment(string $environment, callable $callback): void
{
    $originalEnvironment = app()->environment();
    app()->detectEnvironment(static fn (): string => $environment);

    try {
        $callback();
    } finally {
        app()->detectEnvironment(static fn (): string => (string) $originalEnvironment);
    }
}

function assertOnlyStructuralHomepageSlotsExist(): void
{
    expect(Division::query()->count())->toBe(0)
        ->and(Member::query()->count())->toBe(0)
        ->and(NewsArticle::query()->count())->toBe(0)
        ->and(GalleryItem::query()->count())->toBe(0)
        ->and(Pillar::query()->count())->toBe(0)
        ->and(HomepageMedia::query()->count())->toBe(0)
        ->and(HomepageSlot::query()->count())->toBe(2)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->count())->toBe(1)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->count())->toBe(1)
        ->and(HomepageSlot::query()->whereNotNull('homepage_media_id')->count())->toBe(0)
        ->and(FinanceTransaction::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
}

it('seeds prototype-equivalent entity counts, relationships, finance totals, and zero user accounts in local environment', function () {
    Storage::fake('public');

    runInEnvironment('local', function (): void {
        $this->seed(DatabaseSeeder::class);
    });

    expect(User::query()->count())->toBe(0)
        ->and(Division::query()->count())->toBe(4)
        ->and(Member::query()->count())->toBe(8)
        ->and(NewsArticle::query()->count())->toBe(5)
        ->and(GalleryItem::query()->count())->toBe(6)
        ->and(Pillar::query()->count())->toBe(3)
        ->and(HomepageMedia::query()->count())->toBe(2)
        ->and(HomepageSlot::query()->count())->toBe(2)
        ->and(FinanceTransaction::query()->count())->toBe(5);

    expect(Member::query()->where('gender', Gender::Male)->count())->toBe(4)
        ->and(Member::query()->where('gender', Gender::Female)->count())->toBe(4);

    foreach (Division::query()->with('members')->get() as $division) {
        expect($division->members)->toHaveCount(2);
    }

    $heroSlot = HomepageSlot::query()->where('slot', HomepagePosition::Hero)->with('homepageMedia')->sole();
    $bannerSlot = HomepageSlot::query()->where('slot', HomepagePosition::Banner)->with('homepageMedia')->sole();

    expect($heroSlot->homepageMedia)->not->toBeNull()
        ->and($heroSlot->homepageMedia?->position)->toBe(HomepagePosition::Hero)
        ->and($bannerSlot->homepageMedia)->not->toBeNull()
        ->and($bannerSlot->homepageMedia?->position)->toBe(HomepagePosition::Banner);

    $incomeTotal = (int) FinanceTransaction::query()
        ->where('transaction_type', TransactionType::Income)
        ->sum('amount');
    $expenseTotal = (int) FinanceTransaction::query()
        ->where('transaction_type', TransactionType::Expense)
        ->sum('amount');

    expect($incomeTotal)->toBe(4950000)
        ->and($expenseTotal)->toBe(2875000)
        ->and($incomeTotal - $expenseTotal)->toBe(2075000);
});

it('bundles and copies local raster demo images onto the public disk without external urls', function () {
    Storage::fake('public');

    runInEnvironment('local', function (): void {
        $this->seed(DemoContentSeeder::class);
    });

    $disk = Storage::disk('public');

    foreach (Member::all() as $member) {
        expect(MediaDirectory::normalizeManagedPath($member->photo_path))->not->toBeNull()
            ->and($member->photo_path)->toStartWith('osis/members/')
            ->and($disk->exists($member->photo_path))->toBeTrue()
            ->and($member->photo_url)->toBe($disk->url($member->photo_path))
            ->and(getimagesize($disk->path($member->photo_path)))->not->toBeFalse();
    }

    foreach (NewsArticle::all() as $article) {
        expect(MediaDirectory::normalizeManagedPath($article->image_path))->not->toBeNull()
            ->and($article->image_path)->toStartWith('osis/news/')
            ->and($disk->exists($article->image_path))->toBeTrue()
            ->and($article->image_url)->toBe($disk->url($article->image_path))
            ->and(getimagesize($disk->path($article->image_path)))->not->toBeFalse();
    }

    foreach (GalleryItem::all() as $item) {
        expect(MediaDirectory::normalizeManagedPath($item->image_path))->not->toBeNull()
            ->and($item->image_path)->toStartWith('osis/gallery/')
            ->and($disk->exists($item->image_path))->toBeTrue()
            ->and($item->image_url)->toBe($disk->url($item->image_path))
            ->and(getimagesize($disk->path($item->image_path)))->not->toBeFalse();
    }

    foreach (Pillar::all() as $pillar) {
        expect(MediaDirectory::normalizeManagedPath($pillar->avatar_path))->not->toBeNull()
            ->and($pillar->avatar_path)->toStartWith('osis/pillars/')
            ->and($disk->exists($pillar->avatar_path))->toBeTrue()
            ->and($pillar->avatar_url)->toBe($disk->url($pillar->avatar_path))
            ->and(getimagesize($disk->path($pillar->avatar_path)))->not->toBeFalse();
    }

    foreach (HomepageMedia::all() as $media) {
        expect(MediaDirectory::normalizeManagedPath($media->image_path))->not->toBeNull()
            ->and($media->image_path)->toStartWith('osis/homepage/')
            ->and($disk->exists($media->image_path))->toBeTrue()
            ->and($media->image_url)->toBe($disk->url($media->image_path))
            ->and(getimagesize($disk->path($media->image_path)))->not->toBeFalse();
    }
});

it('is idempotent when DemoContentSeeder runs repeatedly', function () {
    Storage::fake('public');

    runInEnvironment('local', function (): void {
        $this->seed(DemoContentSeeder::class);
        $this->seed(DemoContentSeeder::class);
    });

    expect(Division::query()->count())->toBe(4)
        ->and(Member::query()->count())->toBe(8)
        ->and(NewsArticle::query()->count())->toBe(5)
        ->and(GalleryItem::query()->count())->toBe(6)
        ->and(Pillar::query()->count())->toBe(3)
        ->and(HomepageMedia::query()->count())->toBe(2)
        ->and(HomepageSlot::query()->count())->toBe(2)
        ->and(FinanceTransaction::query()->count())->toBe(5)
        ->and(User::query()->count())->toBe(0);
});

it('allows seeding in development environment when explicit flag is unset', function () {
    Storage::fake('public');

    runInEnvironment('development', function (): void {
        $this->seed(DatabaseSeeder::class);
    });

    expect(Division::query()->count())->toBe(4)
        ->and(Member::query()->count())->toBe(8)
        ->and(User::query()->count())->toBe(0);
});

it('seeds only structural homepage slots and no demo content or accounts in production even if demo flag is enabled', function () {
    Storage::fake('public');
    config(['seeding.demo' => true]);

    runInEnvironment('production', function (): void {
        foreach ([
            DatabaseSeeder::class,
            DemoContentSeeder::class,
            DivisionSeeder::class,
            MemberSeeder::class,
            NewsArticleSeeder::class,
            GalleryItemSeeder::class,
            PillarSeeder::class,
            HomepageMediaSeeder::class,
            HomepageSlotSeeder::class,
            FinanceTransactionSeeder::class,
        ] as $seederClass) {
            $this->artisan('db:seed', [
                '--class' => $seederClass,
                '--force' => true,
                '--no-interaction' => true,
            ])->assertSuccessful();
        }
    });

    assertOnlyStructuralHomepageSlotsExist();
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('seeds only structural homepage slots when demo seeding is explicitly disabled locally or omitted in testing', function () {
    Storage::fake('public');

    config(['seeding.demo' => false]);
    runInEnvironment('local', function (): void {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoContentSeeder::class);
    });

    assertOnlyStructuralHomepageSlotsExist();

    config(['seeding.demo' => null]);
    $this->seed(DatabaseSeeder::class);
    $this->seed(DemoContentSeeder::class);

    assertOnlyStructuralHomepageSlotsExist();
});

it('seeds demo content in non-production environments when explicitly enabled and preserves UserSeeder', function () {
    Storage::fake('public');
    config([
        'seeding.demo' => true,
        'seeding.users' => [[
            'name' => 'Admin OSIS',
            'username' => 'osis.admin',
            'email' => null,
            'password' => 'Strong-Pass-123!',
        ]],
    ]);

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(1)
        ->and(User::query()->where('username', 'osis.admin')->exists())->toBeTrue()
        ->and(Division::query()->count())->toBe(4)
        ->and(Member::query()->count())->toBe(8);
});

it('can seed MemberSeeder and HomepageSlotSeeder independently when local demo seeding is active', function () {
    Storage::fake('public');

    runInEnvironment('local', function (): void {
        $this->seed(MemberSeeder::class);
        $this->seed(HomepageSlotSeeder::class);
    });

    expect(Division::query()->count())->toBe(4)
        ->and(Member::query()->count())->toBe(8)
        ->and(HomepageMedia::query()->count())->toBe(2)
        ->and(HomepageSlot::query()->count())->toBe(2);
});

it('parses SEED_DEMO flag cleanly when configuration is cached', function (string $rawDemoValue, mixed $expectedValue) {
    $cachePath = storage_path('framework/testing/seeding-demo-config-'.Str::random(12).'.php');

    if (! is_dir(dirname($cachePath))) {
        mkdir(dirname($cachePath), 0755, true);
    }

    $process = new Process(
        [PHP_BINARY, base_path('artisan'), 'config:cache'],
        base_path(),
        [
            'APP_CONFIG_CACHE' => $cachePath,
            'SEED_DEMO' => $rawDemoValue,
        ],
    );

    try {
        $process->mustRun();

        $cachedConfig = require $cachePath;

        expect($cachedConfig['seeding']['demo'])->toBe($expectedValue);
    } finally {
        if (is_file($cachePath)) {
            unlink($cachePath);
        }
    }
})->with([
    'empty string' => ['', null],
    'boolean true' => ['true', true],
    'numeric one' => ['1', true],
    'boolean false' => ['false', false],
    'numeric zero' => ['0', false],
]);

it('reproduces prototype counts via artisan migrate:fresh --seed on local sqlite without creating accounts', function () {
    $sqlitePath = storage_path('framework/testing/demo-seed-'.Str::random(12).'.sqlite');
    $hadOsisDirectory = is_dir(storage_path('app/public/osis'));

    if (! is_dir(dirname($sqlitePath))) {
        mkdir(dirname($sqlitePath), 0755, true);
    }

    touch($sqlitePath);

    $process = new Process(
        [PHP_BINARY, base_path('artisan'), 'migrate:fresh', '--seed', '--no-interaction'],
        base_path(),
        [
            'APP_ENV' => 'local',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => $sqlitePath,
            'SEED_USERS' => '[]',
            'SEED_DEMO' => '',
        ],
    );

    try {
        $process->mustRun();

        $pdo = new PDO('sqlite:'.$sqlitePath);

        expect((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn())->toBe(0)
            ->and((int) $pdo->query('SELECT COUNT(*) FROM divisions')->fetchColumn())->toBe(4)
            ->and((int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn())->toBe(8)
            ->and((int) $pdo->query('SELECT COUNT(*) FROM news_articles')->fetchColumn())->toBe(5)
            ->and((int) $pdo->query('SELECT COUNT(*) FROM gallery_items')->fetchColumn())->toBe(6)
            ->and((int) $pdo->query('SELECT COUNT(*) FROM pillars')->fetchColumn())->toBe(3)
            ->and((int) $pdo->query('SELECT COUNT(*) FROM homepage_media')->fetchColumn())->toBe(2)
            ->and((int) $pdo->query('SELECT COUNT(*) FROM homepage_slots')->fetchColumn())->toBe(2)
            ->and((int) $pdo->query('SELECT COUNT(*) FROM finance_transactions')->fetchColumn())->toBe(5);
    } finally {
        if (is_file($sqlitePath)) {
            unlink($sqlitePath);
        }

        if (! $hadOsisDirectory && is_dir(storage_path('app/public/osis'))) {
            File::deleteDirectory(storage_path('app/public/osis'));
        }
    }
});
