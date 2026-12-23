<?php

use App\Actions\CreateDefaultCategories;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('each user receives the ten default categories', function () {
    foreach (User::factory()->count(2)->create() as $user) {
        (new CreateDefaultCategories)->execute($user);
        $categories = $user->categories;

        expect($categories)->toHaveCount(10)
            ->and($categories->where('type', TransactionType::Income)->pluck('name')->all())
            ->toEqualCanonicalizing(['Salário', 'Freela', 'Outros'])
            ->and($categories->where('type', TransactionType::Expense)->pluck('name')->all())
            ->toEqualCanonicalizing(['Moradia', 'Alimentação', 'Transporte', 'Saúde', 'Lazer', 'Educação', 'Outros']);

        foreach ($categories as $category) {
            expect($category->color)->toMatch('/^#[0-9a-f]{6}$/i')
                ->and($category->user->is($user))->toBeTrue();
        }
    }
});

test('category names must be unique within one user and type', function () {
    $category = Category::factory()->create();
    Category::factory()->for($category->user)->create(['name' => $category->name]);
})->throws(UniqueConstraintViolationException::class);

test('transactions preserve their owner, category, cents and calendar date', function () {
    $transaction = Transaction::factory()->create([
        'type' => TransactionType::Income,
        'amount_cents' => 123456,
        'occurred_on' => '2024-02-29',
    ])->refresh();

    expect($transaction->amount_cents)->toBe(123456)
        ->and($transaction->occurred_on->toDateString())->toBe('2024-02-29')
        ->and($transaction->type)->toBe(TransactionType::Income)
        ->and($transaction->category->type)->toBe($transaction->type)
        ->and($transaction->category->user->is($transaction->user))->toBeTrue()
        ->and($transaction->category->transactions->sole()->is($transaction))->toBeTrue()
        ->and($transaction->user->transactions->sole()->is($transaction))->toBeTrue();
});

test('the database rejects transactions with a mismatched category', function (string $field) {
    $category = Category::factory()->create();
    $invalid = $field === 'type' ? TransactionType::Income : User::factory()->create()->id;

    expect(fn () => Transaction::factory()->forCategory($category)->create([$field => $invalid]))
        ->toThrow(QueryException::class, 'FOREIGN KEY constraint failed');
})->with(['type', 'user_id']);

test('linked categories allow renaming but prevent deletion and type changes', function () {
    $category = Transaction::factory()->create()->category;
    $category->update(['name' => 'Livros', 'color' => '#345678']);

    expect($category->refresh()->name)->toBe('Livros')
        ->and($category->color)->toBe('#345678');
    expect(fn () => $category->delete())->toThrow(QueryException::class, 'FOREIGN KEY constraint failed');
    expect(fn () => $category->update(['type' => TransactionType::Income]))
        ->toThrow(QueryException::class, 'FOREIGN KEY constraint failed');
});

test('deleting a user removes only their financial records', function () {
    $first = Transaction::factory()->create();
    $second = Transaction::factory()->create();

    $category = $first->category;
    $first->user->delete();

    $this->assertModelMissing($first);
    $this->assertModelMissing($category);
    $this->assertModelExists($second);
    $this->assertModelExists($second->category);
});
