<?php

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(now()->setDate(2024, 2, 29)->startOfDay());
    $this->owner = User::factory()->create();
    $this->category = Category::factory()->for($this->owner)->create();
    $this->payload = [
        'category_id' => $this->category->id,
        'type' => 'expense',
        'amount_cents' => 123456,
        'description' => 'Mercado',
        'occurred_on' => '2024-02-29',
    ];
});

test('all transaction endpoints require authentication', function () {
    foreach (['GET', 'POST', 'PUT', 'DELETE'] as $method) {
        $url = in_array($method, ['PUT', 'DELETE']) ? '/api/transactions/1' : '/api/transactions';
        $this->json($method, $url)->assertUnauthorized();
    }
    $this->getJson('/api/transactions/1')->assertUnauthorized();
});

test('owners manage amounts and dates without exposing or accepting internal fields', function () {
    $this->actingAs($this->owner);
    $other = User::factory()->create();
    $response = $this->postJson('/api/transactions', $this->payload + ['user_id' => $other->id])->assertCreated();
    $id = $response->json('data.id');
    $url = "/api/transactions/$id";
    $expected = ['data' => [
        'id' => $id,
        'type' => 'expense',
        'description' => 'Mercado',
        'amount_cents' => 123456,
        'occurred_on' => '2024-02-29',
        'category' => $this->category->only(['id', 'name', 'color']),
    ]];
    $response->assertExactJson($expected);
    $this->getJson($url)->assertOk()->assertExactJson($expected);

    $income = Category::factory()->for($this->owner)->create(['type' => 'income']);
    $this->putJson($url, [
        'type' => 'income', 'category_id' => $income->id, 'user_id' => $other->id,
        'amount_cents' => 100000000, 'occurred_on' => '2025-02-28',
    ] + $this->payload)->assertOk()->assertJsonPath('data.category.id', $income->id)
        ->assertJsonPath('data.amount_cents', 100000000);
    $this->assertDatabaseHas('transactions', ['id' => $id, 'user_id' => $this->owner->id]);
    $this->deleteJson($url)->assertNoContent();
    $this->assertDatabaseMissing('transactions', ['id' => $id]);
});

test('ownership precedes validation and missing IDs return 404', function (string $method) {
    $foreign = Transaction::factory()->create();
    $this->actingAs($this->owner);
    $this->json($method, "/api/transactions/$foreign->id")->assertForbidden();
    $this->json($method, '/api/transactions/99999')->assertNotFound();
    $this->assertModelExists($foreign);
})->with(['GET', 'PUT', 'DELETE']);

test('invalid amounts, dates, descriptions and types are rejected', function (string $field, mixed $value) {
    $this->actingAs($this->owner)->postJson('/api/transactions', [$field => $value] + $this->payload)
        ->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->assertDatabaseCount('transactions', 0);
})->with([
    ['amount_cents', 0], ['amount_cents', -1], ['amount_cents', 100000001],
    ['amount_cents', 1.25], ['amount_cents', true], ['amount_cents', '100'],
    ['occurred_on', '2025-03-01'], ['occurred_on', '2024-02-30'], ['occurred_on', '2024-2-1'],
    ['description', str_repeat('a', 121)], ['description', ' '], ['type', 'invalid'],
]);

test('invalid categories cannot be assigned on creation or update', function () {
    $this->actingAs($this->owner);
    $transaction = Transaction::factory()->forCategory($this->category)->create();
    $other = Category::factory()->create();
    $wrongType = Category::factory()->for($this->owner)->create(['type' => 'income']);
    foreach ([$other->id, $wrongType->id, 99999] as $id) {
        $payload = ['category_id' => $id] + $this->payload;
        $this->postJson('/api/transactions', $payload)->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->putJson("/api/transactions/$transaction->id", $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('category_id');
    }
    expect($transaction->refresh()->category_id)->toBe($this->category->id);
    $this->assertDatabaseCount('transactions', 1);
});

test('monthly pages are private, stable and bounded by calendar dates', function () {
    $this->actingAs($this->owner);
    $factory = Transaction::factory()->forCategory($this->category);
    $last = $factory->create(['occurred_on' => '2024-02-29']);
    $rows = $factory->count(20)->create(['occurred_on' => '2024-02-01']);
    $factory->create(['occurred_on' => '2024-03-01']);
    $factory->create(['occurred_on' => '2024-01-31']);
    Transaction::factory()->create(['occurred_on' => '2024-02-29']);
    $this->getJson('/api/transactions')->assertOk()->assertJsonCount(20, 'data')
        ->assertJsonPath('meta.total', 21)->assertJsonPath('meta.per_page', 20)
        ->assertJsonPath('data.0.id', $last->id)->assertJsonPath('data.1.id', $rows->last()->id)
        ->assertJsonStructure(['data', 'links', 'meta']);
    $this->getJson('/api/transactions?month=&page=2')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $rows->first()->id);
});

test('filters combine across the year boundary and treat wildcards as text', function () {
    $this->actingAs($this->owner);
    $factory = Transaction::factory()->forCategory($this->category);
    $match = $factory->create(['occurred_on' => '2023-12-31', 'description' => 'Desconto 10%']);
    $factory->create(['occurred_on' => '2024-01-01', 'description' => 'Desconto 10%']);
    $factory->create(['occurred_on' => '2023-12-01', 'description' => 'Desconto 100']);
    Transaction::factory()->for($this->owner)->create([
        'occurred_on' => '2023-12-01', 'type' => 'income', 'description' => 'Desconto 10%',
    ]);
    $url = '/api/transactions?month=2023-12';
    $this->getJson($url.'&type=income')->assertJsonCount(1, 'data');
    $this->getJson($url.'&category_id='.$this->category->id)->assertJsonCount(2, 'data');
    $this->getJson($url.'&type=expense&q=10%25&category_id='.$this->category->id)
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $match->id);
});

test('invalid query parameters return validation errors', function () {
    $other = Category::factory()->create();
    $this->actingAs($this->owner)
        ->getJson("/api/transactions?month=2024-13&type=other&category_id=$other->id&page=0&q[]=x")
        ->assertUnprocessable()->assertJsonValidationErrors(['month', 'type', 'category_id', 'page', 'q']);
});
