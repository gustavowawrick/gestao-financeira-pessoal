<?php

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(now()->setDate(2025, 1, 31)->startOfDay());
    $this->owner = User::factory()->create();
});

test('the summary requires a session', function () {
    $this->get('/api/summary')->assertUnauthorized();
});

test('an empty account has six chronological months and no extra envelope', function (string $query) {
    $series = [];
    foreach (['2024-08', '2024-09', '2024-10', '2024-11', '2024-12', '2025-01'] as $month) {
        $series[] = ['month' => $month, 'income_cents' => 0, 'expense_cents' => 0];
    }

    $this->actingAs($this->owner)->getJson('/api/summary'.$query)
        ->assertOk()->assertExactJson([
            'month' => '2025-01',
            'income_cents' => 0,
            'expense_cents' => 0,
            'balance_cents' => 0,
            'expenses_by_category' => [],
            'last_6_months' => $series,
        ]);
})->with(['', '?month=']);

test('only valid calendar months are accepted', function (string $month) {
    $this->actingAs($this->owner)->getJson('/api/summary?month='.$month)
        ->assertUnprocessable()->assertJsonValidationErrors('month');
})->with(['2024-13', '2024-00', '2025-1', '202501', '2025-01-01']);

test('monthly totals are private and expenses are grouped by descending amount', function () {
    $small = Category::factory()->for($this->owner)->create();
    $large = Category::factory()->for($this->owner)->create();
    $income = Category::factory()->for($this->owner)->create(['type' => 'income']);
    foreach ([
        [$small, '2024-12-01', 300], [$large, '2024-12-31', 210], [$large, '2024-12-10', 110],
        [$income, '2024-12-31', 500], [$income, '2025-01-01', 900], [$small, '2025-02-01', 999],
        [$income, '2024-08-01', 2], [$income, '2024-07-31', 333],
    ] as [$category, $date, $amount]) {
        Transaction::factory()->forCategory($category)->create(['occurred_on' => $date, 'amount_cents' => $amount]);
    }
    Transaction::factory()->create(['occurred_on' => '2024-12-15', 'amount_cents' => 50000]);

    $this->actingAs($this->owner)->getJson('/api/summary?month=2024-12')
        ->assertOk()->assertJsonPath('month', '2024-12')
        ->assertJsonPath('income_cents', 500)->assertJsonPath('expense_cents', 620)
        ->assertJsonPath('balance_cents', -120)
        ->assertJsonPath('expenses_by_category', [
            ['category_id' => $large->id, 'name' => $large->name, 'color' => $large->color, 'total_cents' => 320],
            ['category_id' => $small->id, 'name' => $small->name, 'color' => $small->color, 'total_cents' => 300],
        ])->assertJsonCount(6, 'last_6_months')
        ->assertJsonPath('last_6_months.0.income_cents', 2)
        ->assertJsonPath('last_6_months.1.income_cents', 0)
        ->assertJsonPath('last_6_months.4.expense_cents', 620)
        ->assertJsonPath('last_6_months.5.income_cents', 900)
        ->assertJsonPath('last_6_months.5.expense_cents', 0);
    $this->getJson('/api/summary')->assertJsonPath('balance_cents', 900)
        ->assertJsonPath('expenses_by_category', []);
});

test('the chosen month can be outside the series and include more than one page', function () {
    $category = Category::factory()->for($this->owner)->create();
    Transaction::factory()->forCategory($category)->count(22)->create([
        'occurred_on' => '2024-02-29', 'amount_cents' => 100000000,
    ]);
    Transaction::factory()->create(['occurred_on' => '2024-02-29', 'amount_cents' => 100]);
    $this->actingAs($this->owner)->getJson('/api/summary?month=2024-02')
        ->assertOk()->assertJsonPath('expense_cents', 2200000000)
        ->assertJsonPath('balance_cents', -2200000000)
        ->assertJsonPath('expenses_by_category.0.total_cents', 2200000000)
        ->assertJsonPath('last_6_months.0.month', '2024-08')
        ->assertJsonPath('last_6_months.5.month', '2025-01')
        ->assertJsonPath('last_6_months.*.expense_cents', [0, 0, 0, 0, 0, 0]);
});

test('moving an expense to income in another year updates both months and the chart', function () {
    $expense = Category::factory()->for($this->owner)->create();
    $income = Category::factory()->for($this->owner)->create(['type' => 'income']);
    $this->actingAs($this->owner);
    $payload = [
        'description' => 'Ajuste', 'type' => 'expense', 'category_id' => $expense->id,
        'amount_cents' => 4290, 'occurred_on' => '2024-12-31',
    ];
    $id = $this->postJson('/api/transactions', $payload)->assertCreated()->json('data.id');
    $this->getJson('/api/summary?month=2024-12')->assertOk()
        ->assertJsonPath('balance_cents', -4290)
        ->assertJsonPath('expenses_by_category.0.total_cents', 4290);

    $this->putJson("/api/transactions/$id", [
        'type' => 'income', 'category_id' => $income->id,
        'amount_cents' => 1, 'occurred_on' => '2025-01-01',
    ] + $payload)->assertOk();

    $this->getJson('/api/summary?month=2024-12')->assertOk()
        ->assertJsonPath('balance_cents', 0)
        ->assertJsonPath('expenses_by_category', [])
        ->assertJsonPath('last_6_months.4.expense_cents', 0)
        ->assertJsonPath('last_6_months.5.income_cents', 1);
    $this->getJson('/api/summary')->assertOk()->assertJsonPath('balance_cents', 1);

    $this->deleteJson("/api/transactions/$id")->assertNoContent();
    $this->getJson('/api/summary')->assertOk()
        ->assertJsonPath('balance_cents', 0)
        ->assertJsonPath('last_6_months.5.income_cents', 0);
});
