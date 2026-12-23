<?php

namespace Database\Seeders;

use App\Actions\CreateDefaultCategories;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public const EMAIL = 'demo@example.test';

    public function run(CreateDefaultCategories $defaults): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('A demonstração está disponível apenas em desenvolvimento e testes.');
        }

        if (User::where('email', self::EMAIL)->exists()) {
            $this->command->info('A conta de demonstração já existe. Nenhum dado foi alterado.');

            return;
        }

        $password = getenv('DEMO_PASSWORD') ?: $this->command->secret('Defina uma senha local de demonstração');
        if (! is_string($password) || mb_strlen($password) < 8 || strlen($password) > 72) {
            throw new RuntimeException('Escolha uma senha de demonstração com ao menos 8 caracteres e até 72 bytes.');
        }

        DB::transaction(function () use ($password, $defaults) {
            $user = User::create(['name' => 'Marina Demo', 'email' => self::EMAIL, 'password' => $password]);
            $defaults->execute($user);
            $categories = $user->categories()->get()->keyBy('name');
            $today = today()->toImmutable();

            for ($i = 0; $i < 6; $i++) {
                $month = $today->startOfMonth()->subMonths(5 - $i);
                foreach ($this->entries($i) as [$day, $categoryName, $description, $cents]) {
                    $category = $categories->get($categoryName)
                        ?? throw new RuntimeException("Categoria de demonstração ausente: $categoryName.");
                    $user->transactions()->create([
                        'category_id' => $category->id,
                        'type' => $category->type,
                        'description' => $description,
                        'amount_cents' => $cents,
                        'occurred_on' => $month->day($day)->min($today)->toDateString(),
                    ]);
                }
            }
        });

        $this->command->info('Conta de demonstração criada para '.self::EMAIL);
    }

    /** @return list<array{int, string, string, int}> */
    private function entries(int $month): array
    {
        return [
            [1, 'Salário', 'Salário mensal', $month < 3 ? 480000 : 530000],
            [3, 'Moradia', 'Aluguel', 165000],
            [5, 'Alimentação', 'Compras do mês', [58000, 82900, 63500, 71000, 52000, 67450][$month]],
            [7, 'Transporte', 'Recarga de transporte', 23500],
            [9, 'Saúde', 'Farmácia', [7600, 28300, 8900, 12300, 30100, 9800][$month]],
            [11, 'Educação', 'Curso de idiomas', 32000],
            [13, 'Moradia', 'Energia elétrica', 14200 + 950 * $month],
            [15, 'Freela', 'Projeto de ilustração', [45000, 132000, 35000, 86000, 42000, 125000][$month]],
            [17, 'Lazer', 'Passeio de fim de semana', [22000, 36500, 18000, 65000, 24800, 18000][$month]],
            [19, 'Alimentação', 'Feira do bairro', 12850],
            [21, 'Transporte', 'Aplicativo de transporte', 3650],
        ];
    }
}
