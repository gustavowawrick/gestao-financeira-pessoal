<?php

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FinancialWrite;
use App\Services\SummaryService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->category = Category::factory()->for($this->owner)->create();
});

// Intercala uma segunda escrita após a validação, sem depender de temporizadores.
test('a category linked just before a change preserves its history', function (string $method, string $field) {
    $category = $this->category;
    $link = fn () => Transaction::factory()->forCategory($category)->create();

    if ($method === 'PUT') {
        Category::updating($link);
    } else {
        Category::deleting($link);
    }

    $this->json($method, "/api/categories/$category->id", [
        'name' => 'Livros', 'type' => 'income', 'color' => '#1155AA',
    ])->assertUnprocessable()->assertJsonValidationErrors($field);

    $this->assertDatabaseHas('categories', ['id' => $category->id, 'type' => 'expense']);
    $this->assertDatabaseHas('transactions', ['category_id' => $category->id]);
})->with([['PUT', 'type'], ['DELETE', 'category']]);

test('a competing category name is reported on the name field', function (bool $editing) {
    $payload = ['type' => 'expense', 'name' => 'Livros', 'color' => '#1155AA'];
    Category::saving(function () use ($payload) {
        DB::table('categories')->insert($payload + ['user_id' => $this->owner->id]);
    });

    $response = $editing
        ? $this->putJson('/api/categories/'.$this->category->id, $payload)
        : $this->postJson('/api/categories', $payload);

    $response->assertUnprocessable()->assertJsonValidationErrors('name');
    expect($this->owner->categories()->where('name', 'Livros')->count())->toBe(1);
    expect($this->category->fresh()->name)->toBe($this->category->name);
})->with([false, true]);

test('a category removed after validation cannot receive a transaction', function (bool $editing) {
    $target = Category::factory()->for($this->owner)->create();
    $row = $editing ? Transaction::factory()->forCategory($this->category)->create() : null;
    Transaction::saving(fn () => $target->delete());
    $payload = [
        'category_id' => $target->id, 'type' => 'expense', 'amount_cents' => 4290,
        'description' => 'Almoço', 'occurred_on' => today()->toDateString(),
    ];

    $response = $row
        ? $this->putJson('/api/transactions/'.$row->id, $payload)
        : $this->postJson('/api/transactions', $payload);

    $response->assertUnprocessable()->assertJsonValidationErrors('category_id');
    $this->assertDatabaseCount('transactions', $editing ? 1 : 0);
    if ($row) {
        expect($row->fresh()->getAttributes())->toEqual($row->getAttributes());
    }
})->with([false, true]);

test('unrelated database failures are not converted to validation errors', function () {
    expect(fn () => FinancialWrite::run(
        fn () => DB::table('categories')->insert(['user_id' => $this->owner->id]),
        'type',
    ))->toThrow(QueryException::class);
});

test('summary reads share a transaction distinct from the test wrapper', function () {
    $level = DB::transactionLevel();
    $reads = [];
    DB::listen(function (QueryExecuted $query) use (&$reads) {
        if (str_contains($query->sql, 'from "transactions"')) {
            $reads[] = $query->connection->transactionLevel();
        }
    });

    app(SummaryService::class)->forUser($this->owner);

    expect($reads)->toBe([$level + 1, $level + 1])
        ->and(DB::transactionLevel())->toBe($level);
});

test('an unknown foreign key conflict preserves the original database error', function () {
    Transaction::factory()->forCategory($this->category)->create();

    expect(fn () => FinancialWrite::run(fn () => $this->category->delete(), 'other'))
        ->toThrow(QueryException::class, 'FOREIGN KEY constraint failed');

    $this->assertModelExists($this->category);
    $this->assertDatabaseCount('transactions', 1);
});
