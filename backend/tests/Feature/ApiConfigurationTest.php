<?php

use App\Models\User;

test('the application is healthy', function () {
    $this->get('/up')->assertOk();
});

test('the backend does not serve a welcome page', function () {
    $this->get('/')->assertNotFound();
});

test('unauthenticated requests receive a JSON error', function () {
    $this->getJson('/api/user')
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Não autenticado.']);
});

test('the API does not redirect guests when Accept is missing', function () {
    $this->get('/api/user')
        ->assertUnauthorized()
        ->assertHeaderMissing('Location')
        ->assertExactJson(['message' => 'Não autenticado.']);
});

test('unknown API routes return JSON even without Accept', function () {
    $this->get('/api/missing')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Recurso não encontrado.']);
});

test('the API exposes only the public fields of the signed-in user', function () {
    $user = User::factory()->make(['id' => 1]);

    $this->actingAs($user, 'web')
        ->getJson('/api/user')
        ->assertOk()
        ->assertExactJson(['data' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ]]);
});

test('Sanctum issues the CSRF cookie', function () {
    $this->get('/sanctum/csrf-cookie')
        ->assertNoContent()
        ->assertCookie('XSRF-TOKEN');
});
