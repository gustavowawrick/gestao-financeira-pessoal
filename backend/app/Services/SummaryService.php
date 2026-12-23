<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * @phpstan-type Month array{month: string, income_cents: int, expense_cents: int}
 * @phpstan-type Expense array{category_id: int, name: string, color: string, total_cents: int}
 * @phpstan-type Summary array{month: string, income_cents: int, expense_cents: int, balance_cents: int, expenses_by_category: list<Expense>, last_6_months: list<Month>}
 */
class SummaryService
{
    /** @return Summary */
    public function forUser(User $user, ?string $month = null): array
    {
        // As duas consultas devem observar a mesma versão dos lançamentos.
        return $user->getConnection()->transaction(fn () => $this->readSummary($user, $month));
    }

    /** @return Summary */
    private function readSummary(User $user, ?string $month): array
    {
        $current = CarbonImmutable::now()->startOfMonth();
        $selected = $month ? CarbonImmutable::createFromFormat('!Y-m', $month) : $current;
        $first = $current->subMonths(5);
        $range = [$selected->toDateString(), $selected->endOfMonth()->toDateString()];

        // O filtro afeta o resumo, mas a série sempre termina no mês atual.
        $totals = $user->transactions()
            ->where(function (Builder $query) use ($first, $current, $range) {
                $query->whereBetween('occurred_on', [$first->toDateString(), $current->endOfMonth()->toDateString()])
                    ->orWhereBetween('occurred_on', $range);
            })
            ->toBase()
            ->selectRaw('substr(occurred_on, 1, 7) as month, type, sum(amount_cents) as total')
            ->groupBy('month', 'type')
            ->get();

        $byMonth = [];
        foreach ($totals as $row) {
            $byMonth[$row->month][$row->type.'_cents'] = (int) $row->total;
        }

        $empty = ['income_cents' => 0, 'expense_cents' => 0];
        $series = [];
        for ($i = 0; $i < 6; $i++) {
            $key = $first->addMonths($i)->format('Y-m');
            $series[] = ['month' => $key] + ($byMonth[$key] ?? []) + $empty;
        }

        $key = $selected->format('Y-m');
        $values = ($byMonth[$key] ?? []) + $empty;

        return [
            'month' => $key,
            'income_cents' => $values['income_cents'],
            'expense_cents' => $values['expense_cents'],
            'balance_cents' => $values['income_cents'] - $values['expense_cents'],
            'expenses_by_category' => $this->expensesByCategory($user, $range),
            'last_6_months' => $series,
        ];
    }

    /**
     * @param  array{string, string}  $range
     * @return list<Expense>
     */
    private function expensesByCategory(User $user, array $range): array
    {
        return $user->transactions()
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->where('transactions.type', TransactionType::Expense->value)
            ->whereBetween('occurred_on', $range)
            ->toBase()
            ->select('category_id', 'categories.name', 'categories.color')
            ->selectRaw('sum(amount_cents) as total_cents')
            ->groupBy('category_id', 'categories.name', 'categories.color')
            ->orderByDesc('total_cents')
            ->orderBy('category_id')
            ->get()
            ->map(fn ($row) => [
                'category_id' => (int) $row->category_id,
                'name' => $row->name,
                'color' => $row->color,
                'total_cents' => (int) $row->total_cents,
            ])->all();
    }
}
