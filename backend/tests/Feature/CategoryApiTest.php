<?php

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->payload = ['name' => 'Livros', 'color' => '#1155AA', 'type' => 'expense'];
});

test('categories require authentication', function () {
    $this->getJson('/api/categories')->assertUnauthorized();
    $this->postJson('/api/categories', $this->payload)->assertUnauthorized();
});

test('the owner can create, read, edit and delete an unused category', function () {
    $other = User::factory()->create();
    $this->actingAs($this->owner);
    $id = $this->postJson('/api/categories', $this->payload + ['user_id' => $other->id])
        ->assertCreated()->json('data.id');
    $this->assertDatabaseHas('categories', ['id' => $id, 'user_id' => $this->owner->id]);
    $url = "/api/categories/$id";
    $this->getJson($url)->assertOk()->assertExactJson(['data' => ['id' => $id] + $this->payload]);
    $this->putJson($url, ['type' => 'income'] + $this->payload)
        ->assertOk()->assertJsonPath('data.type', 'income');
    $this->deleteJson($url)->assertNoContent();
    $this->assertDatabaseMissing('categories', ['id' => $id]);
});

test('lists exclude other users and support type filters', function () {
    Category::factory()->create();
    $expense = Category::factory()->for($this->owner)->create();
    Category::factory()->for($this->owner)->create(['type' => 'income']);
    $this->actingAs($this->owner);
    $this->getJson('/api/categories')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/categories?type=expense')->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $expense->id);
    $this->getJson('/api/categories?type=invalid')->assertUnprocessable()->assertJsonValidationErrors('type');
});

test('access checks precede validation and distinguish missing resources', function (string $method) {
    $foreign = Category::factory()->create();
    $this->actingAs($this->owner);
    $this->json($method, "/api/categories/$foreign->id")
        ->assertForbidden()->assertExactJson(['message' => 'Acesso negado.']);
    $this->json($method, '/api/categories/99999')->assertNotFound();
    $this->assertModelExists($foreign);
})->with(['GET', 'PUT', 'DELETE']);

test('names are scoped by owner and type and ignore the current record', function () {
    Category::factory()->create($this->payload);
    $this->actingAs($this->owner);
    $id = $this->postJson('/api/categories', $this->payload)->assertCreated()->json('data.id');
    $this->putJson("/api/categories/$id", $this->payload)->assertOk();
    $this->postJson('/api/categories', $this->payload)->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->postJson('/api/categories', ['type' => 'income'] + $this->payload)->assertCreated();
    $this->putJson("/api/categories/$id", ['type' => 'income'] + $this->payload)
        ->assertUnprocessable()->assertJsonValidationErrors('name');
});

test('invalid category data is rejected', function (array $data) {
    $this->actingAs($this->owner)->postJson('/api/categories', $data)
        ->assertUnprocessable()->assertJsonValidationErrors(['name', 'type', 'color']);
    $this->assertDatabaseCount('categories', 0);
})->with([
    [[]],
    [['name' => str_repeat('a', 51), 'type' => 'invalid', 'color' => '#ABC']],
    [['name' => ' ', 'type' => ['income'], 'color' => '#GGGGGG']],
]);

test('used categories can change name and color but cannot change type or be deleted', function () {
    $category = Category::factory()->for($this->owner)->create();
    Transaction::factory()->forCategory($category)->create();
    $url = "/api/categories/$category->id";
    $this->actingAs($this->owner);
    $this->putJson($url, $this->payload)->assertOk();
    $this->putJson($url, ['type' => 'income'] + $this->payload)
        ->assertUnprocessable()->assertJsonValidationErrors('type');
    $this->deleteJson($url)->assertUnprocessable()->assertJsonValidationErrors('category');
    $this->assertDatabaseHas('categories', ['id' => $category->id] + $this->payload);
});
