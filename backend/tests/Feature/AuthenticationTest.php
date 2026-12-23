<?php

use App\Actions\CreateDefaultCategories;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
    $this->registration = [
        'name' => 'Pessoa Teste',
        'email' => 'Teste@example.test',
        'password' => 'exemplo-123',
        'password_confirmation' => 'exemplo-123',
    ];
});

test('registration creates the account and categories and signs the user in', function () {
    $response = $this->postJson('/api/register', $this->registration)->assertCreated();
    $user = User::sole();
    $this->assertAuthenticatedAs($user, 'web');
    $response->assertExactJson(['data' => [
        'id' => $user->id,
        'name' => 'Pessoa Teste',
        'email' => 'teste@example.test',
        'timezone' => config('app.timezone'),
    ]]);
    expect(Hash::check('exemplo-123', $user->password))->toBeTrue()
        ->and($user->categories()->count())->toBe(10);
});

test('invalid registration leaves no records', function () {
    $this->postJson('/api/register', [
        'password' => 'abc',
        'password_confirmation' => 'def',
        'email' => 'erro',
    ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password'])
        ->assertJsonPath('errors.email.0', 'Informe um e-mail válido.');
    $this->assertDatabaseCount('users', 0);
});

test('registration rejects duplicate email and incorrect confirmation', function () {
    User::factory()->create(['email' => 'teste@example.test']);
    $this->registration['password_confirmation'] = 'diferente';
    $this->postJson('/api/register', $this->registration)
        ->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    $this->assertDatabaseCount('users', 1);
});

test('a provisioning failure rolls back the account', function () {
    $this->mock(CreateDefaultCategories::class)
        ->shouldReceive('execute')->once()->andThrow(new RuntimeException('Falha simulada'));
    $this->postJson('/api/register', $this->registration)->assertStatus(500);
    $this->assertDatabaseCount('users', 0);
    $this->assertGuest('web');
});

test('login and logout change the web session', function () {
    $user = User::factory()->create(['password' => 'exemplo-123']);
    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'exemplo-123'])
        ->assertOk()->assertJsonPath('data.id', $user->id);
    $this->assertAuthenticatedAs($user, 'web');
    $this->postJson('/api/logout')->assertNoContent();
    $this->assertGuest('web');
});

test('login failures are generic and rate limited', function () {
    $user = User::factory()->create();
    for ($i = 0; $i < 10; $i++) {
        $this->postJson('/api/login', [
            'email' => $i % 2 ? $user->email : 'ausente@example.test',
            'password' => 'incorreta',
        ])->assertUnprocessable()->assertJsonPath('errors.email.0', 'E-mail ou senha inválidos.');
    }
    $this->postJson('/api/login')->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertExactJson(['message' => 'Muitas tentativas. Aguarde um minuto e tente novamente.']);
});

test('the session endpoints reject inputs that bcrypt cannot represent', function (string $password) {
    $payload = array_replace($this->registration, [
        'password' => $password,
        'password_confirmation' => $password,
    ]);

    foreach (['register', 'login'] as $action) {
        $this->postJson('/api/'.$action, $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('password');
    }
    $this->assertDatabaseCount('users', 0);
})->with([str_repeat('a', 73), str_repeat('á', 37), "exemplo\0teste"]);

test('guests cannot log out', function () {
    $this->postJson('/api/logout')->assertUnauthorized();
});

test('requests outside the SPA cannot create accounts', function () {
    $this->withHeader('Origin', 'https://example.invalid')
        ->postJson('/api/register', $this->registration)->assertStatus(419);
    $this->assertDatabaseCount('users', 0);
});
