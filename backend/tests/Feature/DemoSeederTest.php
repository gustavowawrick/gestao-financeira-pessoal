<?php

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('demo data spans six months, respects today and survives a second run', function () {
    $this->travelTo(now()->setDate(2025, 1, 1)->startOfDay());
    $other = User::factory()->create();
    $previous = getenv('DEMO_PASSWORD');
    $password = Str::random(24);
    try {
        putenv('DEMO_PASSWORD='.$password);
        $this->seed(DemoSeeder::class);
        $demo = User::where('email', DemoSeeder::EMAIL)->sole();
        $demo->update(['name' => 'Conta preservada']);
        $this->seed(DemoSeeder::class);
    } finally {
        putenv($previous === false ? 'DEMO_PASSWORD' : 'DEMO_PASSWORD='.$previous);
    }

    expect($demo->refresh()->name)->toBe('Conta preservada')
        ->and($demo->categories()->count())->toBe(10)
        ->and($demo->transactions()->count())->toBe(66)
        ->and($demo->transactions()->max('occurred_on'))->toBe('2025-01-01')
        ->and($other->transactions()->count())->toBe(0);

    $this->actingAs($demo)->getJson('/api/summary')->assertOk()
        ->assertJsonPath('last_6_months.*.income_cents', [525000, 612000, 515000, 616000, 572000, 655000])
        ->assertJsonCount(6, 'expenses_by_category');
});

test('the demo seeder never fills an existing account', function () {
    $user = User::factory()->create(['email' => DemoSeeder::EMAIL]);
    $this->seed(DemoSeeder::class);
    expect($user->categories()->count())->toBe(0)
        ->and($user->transactions()->count())->toBe(0);
});
