<?php

namespace App\Actions;

use App\Enums\TransactionType;
use App\Models\User;

class CreateDefaultCategories
{
    // Cores por categoria para a legenda dos gráficos, sempre acompanhadas do nome.
    private const EXPENSES = [
        'Moradia' => '#1D4ED8',
        'Alimentação' => '#C2410C',
        'Transporte' => '#0E7490',
        'Saúde' => '#BE123C',
        'Lazer' => '#7E22CE',
        'Educação' => '#854D0E',
        'Outros' => '#475569',
    ];

    private const INCOMES = [
        'Salário' => '#047857',
        'Freela' => '#4338CA',
        'Outros' => '#A21CAF',
    ];

    public function execute(User $user): void
    {
        foreach ([TransactionType::Expense, TransactionType::Income] as $type) {
            $categories = $type === TransactionType::Expense ? self::EXPENSES : self::INCOMES;

            foreach ($categories as $name => $color) {
                $user->categories()->create(compact('name', 'type', 'color'));
            }
        }
    }
}
