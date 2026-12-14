<?php

use Illuminate\Support\Facades\Route;

test('root route serves the public beranda page', function () {
    expect(Route::has('home'))->toBeTrue()
        ->and(route('home'))->toBe(url('/'));

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('home'));
});
