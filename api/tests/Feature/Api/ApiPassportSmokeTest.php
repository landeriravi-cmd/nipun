<?php

/**
 * API smoke tests: Passport login + profile (no tenant / central mode).
 * TenantMiddleware is disabled so localhost tests do not require a seeded Institute.
 */

use Laravel\Passport\Passport;
use Modules\Authentication\Models\User;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function () {
    $this->withoutMiddleware(\App\Http\Middleware\TenantMiddleware::class);
    $this->artisan('passport:install', ['--force' => true, '--no-interaction' => true]);
});

test('POST /api/login returns success envelope and access_token for System Admin', function () {
    $user = User::factory()->create([
        'email' => 'smoke-passport@example.test',
        'user_type' => 'System Admin',
        'institute_id' => null,
        'branch_id' => null,
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'smoke-passport@example.test',
        'password' => '12345678',
    ]);

    $response->assertOk()
        ->assertJsonPath('status', true)
        ->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'access_token',
                'user',
            ],
            'errors',
        ]);
});

test('POST /api/login rejects invalid credentials with 401 JSON', function () {
    User::factory()->create([
        'email' => 'valid-user@example.test',
        'user_type' => 'System Admin',
        'institute_id' => null,
        'branch_id' => null,
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'valid-user@example.test',
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(Response::HTTP_UNAUTHORIZED)
        ->assertJsonPath('status', false)
        ->assertHeader('content-type', 'application/json');
});

test('GET /api/profile returns JSON when authenticated via Passport actingAs', function () {
    $user = User::factory()->create([
        'user_type' => 'System Admin',
        'institute_id' => null,
        'branch_id' => null,
    ]);

    Passport::actingAs($user, [], 'api');

    $response = $this->getJson('/api/profile');

    $response->assertOk()
        ->assertJsonPath('status', true)
        ->assertJsonStructure(['status', 'message', 'data', 'errors']);
});

test('GET /api/profile returns 401 when unauthenticated', function () {
    $response = $this->getJson('/api/profile');

    $response->assertStatus(Response::HTTP_UNAUTHORIZED)
        ->assertJsonPath('status', false);
});

test('GET /api/profile works with Bearer token from login', function () {
    User::factory()->create([
        'email' => 'bearer-flow@example.test',
        'user_type' => 'System Admin',
        'institute_id' => null,
        'branch_id' => null,
    ]);

    $login = $this->postJson('/api/login', [
        'email' => 'bearer-flow@example.test',
        'password' => '12345678',
    ]);

    $login->assertOk();
    $token = $login->json('data.access_token');
    expect($token)->not->toBeEmpty();

    $profile = $this->getJson('/api/profile', [
        'Authorization' => 'Bearer '.$token,
    ]);

    $profile->assertOk()->assertJsonPath('status', true);
});
