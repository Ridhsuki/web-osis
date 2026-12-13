<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('guests receive 404 for the removed dashboard route', function () {
    expect(Route::has('dashboard'))->toBeFalse();

    $this->get('/dashboard')->assertNotFound();
});

test('authenticated users receive 404 for the removed dashboard route', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertNotFound();
});
