<?php

use App\Enums\HomepagePosition;
use App\Enums\TransactionType;
use App\Models\Division;
use App\Models\FinanceTransaction;
use App\Models\GalleryItem;
use App\Models\HomepageMedia;
use App\Models\HomepageSlot;
use App\Models\Pillar;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\HomepageSlotSeeder;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('profile updates cannot mass assign protected user attributes', function () {
    $user = User::factory()->withTwoFactor()->create([
        'name' => 'Nama Awal',
        'username' => 'admin.awal',
        'email' => 'awal@example.test',
    ]);

    $original = $user->fresh();
    $originalPassword = $original->password;
    $originalSecret = $original->two_factor_secret;
    $originalRecoveryCodes = $original->two_factor_recovery_codes;
    $originalRememberToken = $original->remember_token;

    $response = $this->actingAs($original)->patch(route('profile.update'), [
        'name' => 'Nama Aman',
        'username' => 'admin.aman',
        'email' => 'aman@example.test',
        'id' => 999999,
        'password' => 'injected-password',
        'two_factor_secret' => 'injected-secret',
        'two_factor_recovery_codes' => 'injected-codes',
        'two_factor_confirmed_at' => '2000-01-01 00:00:00',
        'remember_token' => 'injected-token',
        'created_at' => '2000-01-01 00:00:00',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $fresh = $original->fresh();

    expect($fresh?->id)->toBe($original->id)
        ->and($fresh?->name)->toBe('Nama Aman')
        ->and($fresh?->username)->toBe('admin.aman')
        ->and($fresh?->email)->toBe('aman@example.test')
        ->and($fresh?->password)->toBe($originalPassword)
        ->and(Hash::check('password', (string) $fresh?->password))->toBeTrue()
        ->and($fresh?->two_factor_secret)->toBe($originalSecret)
        ->and($fresh?->two_factor_recovery_codes)->toBe($originalRecoveryCodes)
        ->and($fresh?->remember_token)->toBe($originalRememberToken)
        ->and($fresh?->created_at?->toDateTimeString())->not->toBe('2000-01-01 00:00:00');
});

test('division updates cannot overwrite the generated name key or protected attributes', function () {
    $user = User::factory()->withoutEmail()->create();
    $division = Division::factory()->create([
        'name' => 'Divisi Humas',
        'sort_order' => 1,
    ]);
    $division->forceFill([
        'created_at' => CarbonImmutable::parse('2026-01-01 08:00:00'),
    ])->saveQuietly();

    $originalId = $division->id;

    $response = $this->actingAs($user)->put(route('admin.divisions.update', $division), [
        'name' => 'Divisi Sosial',
        'sort_order' => 2,
        'id' => 999999,
        'name_key' => 'admin-controlled-key',
        'created_at' => '2000-01-01 00:00:00',
        'updated_at' => '2000-01-01 00:00:00',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.divisions.index'));

    $fresh = $division->fresh();

    expect($fresh?->id)->toBe($originalId)
        ->and($fresh?->name)->toBe('Divisi Sosial')
        ->and($fresh?->name_key)->toBe('divisi sosial')
        ->and($fresh?->sort_order)->toBe(2)
        ->and($fresh?->created_at?->toDateTimeString())->toBe('2026-01-01 08:00:00');
});

test('finance mutations cannot mass assign transaction identity or timestamps', function () {
    $user = User::factory()->withoutEmail()->create();
    $transaction = FinanceTransaction::factory()->income()->create([
        'transaction_date' => '2026-04-10',
        'category' => TransactionType::Income->categories()[0],
        'description' => 'Kas awal rapat',
        'amount' => 500_000,
    ]);
    $transaction->forceFill([
        'created_at' => CarbonImmutable::parse('2026-01-01 08:00:00'),
    ])->saveQuietly();

    $originalId = $transaction->id;

    $response = $this->actingAs($user)->put(route('admin.finance.update', $transaction), [
        'transaction_date' => '2026-04-12',
        'transaction_type' => TransactionType::Income->value,
        'category' => TransactionType::Income->categories()[1],
        'description' => 'Kas rapat diperbarui',
        'amount' => '750000',
        'id' => 999999,
        'created_at' => '2000-01-01 00:00:00',
        'updated_at' => '2000-01-01 00:00:00',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.finance.index'));

    $fresh = $transaction->fresh();

    expect($fresh?->id)->toBe($originalId)
        ->and($fresh?->description)->toBe('Kas rapat diperbarui')
        ->and($fresh?->amount)->toBe(750_000)
        ->and($fresh?->created_at?->toDateTimeString())->toBe('2026-01-01 08:00:00');
});

test('homepage slot activation uses the route-bound media and ignores injected media ids', function () {
    $this->seed(HomepageSlotSeeder::class);

    $user = User::factory()->withoutEmail()->create();
    $media = HomepageMedia::factory()->hero()->create();
    $otherMedia = HomepageMedia::factory()->hero()->create();
    $slot = HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole();

    $response = $this->actingAs($user)->post(route('admin.homepage-media.activate', $media), [
        'slot' => HomepagePosition::Hero->value,
        'homepage_media_id' => $otherMedia->id,
        'media_id' => $otherMedia->id,
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.homepage-media.index'));

    expect($slot->fresh()?->homepage_media_id)->toBe($media->id)
        ->and($slot->fresh()?->homepage_media_id)->not->toBe($otherMedia->id);
});

test('web csrf middleware rejects missing or mismatched tokens and accepts a matching token header', function () {
    $originalEnvironment = $this->app['env'];
    $this->app['env'] = 'production';

    try {
        expect($this->app->make(Kernel::class)->getMiddlewareGroups()['web'])
            ->toContain(PreventRequestForgery::class);

        $session = $this->app['session']->driver();
        $session->start();
        $session->put('_token', 'known-csrf-token');

        $middleware = $this->app->make(PreventRequestForgery::class);
        $passThrough = static fn (): Response => response('ok');

        $missingToken = Request::create('/admin/divisi', 'POST', [
            'name' => 'Divisi Aman',
            'sort_order' => 1,
        ]);
        $missingToken->setLaravelSession($session);

        expect(fn () => $middleware->handle($missingToken, $passThrough))
            ->toThrow(TokenMismatchException::class);

        $wrongToken = Request::create('/admin/divisi', 'POST', [
            '_token' => 'wrong-token',
            'name' => 'Divisi Aman',
            'sort_order' => 1,
        ]);
        $wrongToken->setLaravelSession($session);

        expect(fn () => $middleware->handle($wrongToken, $passThrough))
            ->toThrow(TokenMismatchException::class);

        $validToken = Request::create(
            '/admin/divisi',
            'POST',
            ['name' => 'Divisi Aman', 'sort_order' => 1],
            [],
            [],
            ['HTTP_X_CSRF_TOKEN' => 'known-csrf-token'],
        );
        $validToken->setLaravelSession($session);

        expect($middleware->handle($validToken, $passThrough)->getContent())->toBe('ok');
    } finally {
        $this->app['env'] = $originalEnvironment;
    }
});

test('editable public and admin content preserves xss payloads as literal text data', function () {
    Storage::fake('public');

    $scriptPayload = '<script>alert(1)</script>';
    $imagePayload = '<img src=x onerror=alert(1)>';

    $galleryItem = GalleryItem::factory()->create([
        'title' => $scriptPayload,
        'description' => $imagePayload,
        'image_path' => 'osis/gallery/placeholder.jpg',
    ]);
    $pillar = Pillar::factory()->create([
        'title' => $imagePayload,
        'description' => $scriptPayload,
    ]);

    $this->get(route('gallery.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('gallery/index')
            ->where('items.0.id', $galleryItem->id)
            ->where('items.0.title', $scriptPayload)
            ->where('items.0.description', $imagePayload),
        );

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->where('pillars.0.id', $pillar->id)
            ->where('pillars.0.title', $imagePayload)
            ->where('pillars.0.description', $scriptPayload),
        );

    $this->actingAs(User::factory()->withoutEmail()->create())
        ->get(route('admin.gallery.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/gallery/index')
            ->where('items.0.id', $galleryItem->id)
            ->where('items.0.title', $scriptPayload)
            ->where('items.0.description', $imagePayload),
        );
});

test('frontend source renders user content without raw html except trusted server-generated two factor svg', function () {
    $resourceFiles = collect(File::allFiles(resource_path('js')));

    foreach ($resourceFiles as $file) {
        if ($file->getFilename() === 'two-factor-setup-modal.tsx') {
            continue;
        }

        $source = file_get_contents($file->getPathname());

        expect($source)->not->toContain('dangerouslySetInnerHTML')
            ->not->toContain('.innerHTML')
            ->not->toContain('.outerHTML')
            ->not->toContain('insertAdjacentHTML')
            ->not->toContain('document.write(')
            ->not->toContain('eval(')
            ->not->toContain('new Function');
    }

    $twoFactorModal = file_get_contents(resource_path('js/components/two-factor-setup-modal.tsx'));

    expect($twoFactorModal)
        ->toContain('__html: qrCodeSvg')
        ->not->toContain('user.');

    $user = User::factory()->withTwoFactor()->create([
        'username' => 'x"><script>alert(1)</script>',
    ]);
    $response = $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->getJson(route('two-factor.qr-code'));

    $response->assertOk()
        ->assertJsonStructure(['svg', 'url']);

    $svg = (string) $response->json('svg');

    expect($svg)
        ->toStartWith('<svg')
        ->not->toContain('<script')
        ->not->toContain('alert(1)')
        ->not->toContain('onerror=')
        ->not->toContain('onload=')
        ->not->toContain('foreignObject');
});

test('session configuration and response cookies enforce http_only, same_site lax, json serialization, and configurable secure flag', function () {
    expect(config('session.http_only'))->toBeTrue()
        ->and(config('session.same_site'))->toBe('lax')
        ->and(config('session.serialization'))->toBe('json')
        ->and(config('session.path'))->toBe('/');

    $sessionCookieName = (string) config('session.cookie');

    $localResponse = $this->get(route('home'));
    $localResponse->assertOk();

    $localCookie = collect($localResponse->headers->getCookies())
        ->first(fn ($cookie): bool => $cookie->getName() === $sessionCookieName);

    expect($localCookie)->not->toBeNull()
        ->and($localCookie?->isHttpOnly())->toBeTrue()
        ->and($localCookie?->getSameSite())->toBe('lax');

    config(['session.secure' => true]);

    $productionResponse = $this->get(route('home'));
    $productionResponse->assertOk();

    $productionCookie = collect($productionResponse->headers->getCookies())
        ->first(fn ($cookie): bool => $cookie->getName() === $sessionCookieName);

    expect($productionCookie)->not->toBeNull()
        ->and($productionCookie?->isSecure())->toBeTrue()
        ->and($productionCookie?->isHttpOnly())->toBeTrue()
        ->and($productionCookie?->getSameSite())->toBe('lax');
});

test('private local storage serve and upload routes reject unsigned requests', function () {
    $this->get('/storage/private-secret.txt')
        ->assertForbidden();

    $this->put('/storage/private-secret.txt', [
        'file' => 'malicious',
    ])->assertForbidden();
});

test('two factor management endpoints reject guests and require password confirmation for authenticated users', function (string $method, string $routeName) {
    $this->call($method, route($routeName))
        ->assertRedirect(route('login'));

    $user = User::factory()->withoutEmail()->create();

    $this->actingAs($user)
        ->call($method, route($routeName))
        ->assertRedirect(route('password.confirm'));
})->with([
    'enable two factor' => ['POST', 'two-factor.enable'],
    'confirm two factor' => ['POST', 'two-factor.confirm'],
    'disable two factor' => ['DELETE', 'two-factor.disable'],
    'qr code' => ['GET', 'two-factor.qr-code'],
    'secret key' => ['GET', 'two-factor.secret-key'],
    'recovery codes' => ['GET', 'two-factor.recovery-codes'],
    'regenerate recovery codes' => ['POST', 'two-factor.regenerate-recovery-codes'],
]);

test('all mutating application routes use the web middleware group with csrf protection', function () {
    $webMiddleware = $this->app->make(Kernel::class)->getMiddlewareGroups()['web'] ?? [];

    expect($webMiddleware)->toContain(PreventRequestForgery::class);

    $mutatingRoutes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(function ($route): bool {
            $methods = array_diff($route->methods(), ['GET', 'HEAD', 'OPTIONS']);

            if ($methods === []) {
                return false;
            }

            $uri = $route->uri();

            return ! str_starts_with($uri, '_boost/')
                && ! str_starts_with($uri, '_inertia/')
                && $route->getName() !== 'storage.local.upload';
        })
        ->values();

    expect($mutatingRoutes)->not->toBeEmpty();

    foreach ($mutatingRoutes as $route) {
        expect($route->gatherMiddleware())->toContain('web')
            ->and($route->excludedMiddleware())->not->toContain(PreventRequestForgery::class);
    }
});
