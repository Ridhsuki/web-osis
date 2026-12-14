<?php

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

function assertErrorPage(int $status): void
{
    test("http {$status} responses render the styled error page", function () use ($status) {
        $path = match ($status) {
            403 => '/_test/forbidden',
            404 => '/halaman-yang-tidak-ada',
            419 => '/_test/expired',
            500 => '/_test/server-error',
        };

        Route::middleware('web')->get('/_test/forbidden', fn () => abort(403, 'Pesan rahasia 403'));
        Route::middleware('web')->get('/_test/expired', fn () => throw new TokenMismatchException('Pesan rahasia 419'));
        Route::middleware('web')->get('/_test/server-error', fn () => throw new RuntimeException('Pesan rahasia 500'));

        $this->get($path)
            ->assertStatus($status)
            ->assertInertia(fn (Assert $page) => $page
                ->component('errors/error')
                ->where('status', $status),
            )
            ->assertDontSee('Pesan rahasia');
    });
}

assertErrorPage(403);
assertErrorPage(404);
assertErrorPage(419);
assertErrorPage(500);

test('unknown news article slugs render the styled 404 error page', function () {
    $this->get('/berita/slug-yang-tidak-ada')
        ->assertStatus(404)
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/error')
            ->where('status', 404),
        );
});

test('inertia error requests receive a valid inertia page response with the original status', function () {
    $this->get('/halaman-yang-tidak-ada', ['X-Inertia' => 'true'])
        ->assertStatus(404)
        ->assertHeader('X-Inertia')
        ->assertJsonPath('component', 'errors/error')
        ->assertJsonPath('props.status', 404);
});

test('error pages never expose exception messages, stack traces, or debug data', function () {
    Route::middleware('web')->get('/_test/server-error', fn () => throw new RuntimeException('Kesalahan internal sangat rahasia'));

    $this->get('/_test/server-error')
        ->assertStatus(500)
        ->assertDontSee('Kesalahan internal sangat rahasia')
        ->assertDontSee('RuntimeException')
        ->assertDontSee('StackTrace')
        ->assertDontSee(base_path());
});

test('json requests keep their native json error responses', function () {
    $this->getJson('/halaman-yang-tidak-ada')
        ->assertStatus(404)
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonStructure(['message'])
        ->assertJsonMissingPath('component');
});

test('admin error responses keep their native handling instead of the public error page', function () {
    $this->get('/admin/halaman-yang-tidak-ada')
        ->assertStatus(404)
        ->assertDontSee('Kode kesalahan 404');
});

test('guest users are still redirected to login for protected routes', function () {
    $this->get('/settings/profile')
        ->assertRedirect('/login');
});

test('error page sources keep indonesian copy, recovery actions, and no debug rendering', function () {
    $page = file_get_contents(resource_path('js/pages/errors/error.tsx'));
    $layout = file_get_contents(resource_path('js/layouts/error-layout.tsx'));
    $app = file_get_contents(resource_path('js/app.tsx'));

    expect($page)
        ->toContain('Halaman tidak ditemukan')
        ->toContain('Anda tidak memiliki akses ke halaman ini')
        ->toContain('Sesi Anda telah kedaluwarsa')
        ->toContain('Terjadi kesalahan pada server')
        ->toContain('Kembali ke Beranda')
        ->toContain('Muat Ulang Halaman')
        ->toContain('window.location.reload()')
        ->toContain('motion-reduce:transition-none')
        ->not->toContain('exception.message')
        ->not->toContain('error.stack');

    expect($layout)
        ->toContain('Lompat ke konten utama')
        ->toContain('id="main-content"')
        ->toContain('OSIS SMP BQ');

    expect($app)
        ->toContain("import ErrorLayout from '@/layouts/error-layout';")
        ->toContain("case name.startsWith('errors/'):\n                return ErrorLayout;");
});
