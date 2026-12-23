<?php

namespace App\Services;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

final class FinancialWrite
{
    // O SQLite decide o resultado final se outra requisição gravar após a validação.
    private const FOREIGN_KEY = 'FOREIGN KEY constraint failed';

    private const CATEGORY_NAME = 'UNIQUE constraint failed: categories.user_id, categories.type, categories.name';

    /**
     * @template T
     *
     * @param  Closure(): T  $write
     * @return T
     */
    public static function run(Closure $write, ?string $linkedField = null): mixed
    {
        try {
            return $write();
        } catch (QueryException $error) {
            $constraint = $error->errorInfo[2] ?? null;

            if ($constraint === self::CATEGORY_NAME) {
                throw ValidationException::withMessages(['name' => 'Já existe uma categoria com esse nome e tipo.']);
            }

            if ($constraint !== self::FOREIGN_KEY || $linkedField === null) {
                throw $error;
            }

            $message = match ($linkedField) {
                'type' => 'Não é possível mudar o tipo de uma categoria com transações.',
                'category' => 'Não é possível excluir uma categoria com transações.',
                'category_id' => 'A categoria mudou ou foi excluída. Selecione outra categoria do mesmo tipo.',
                default => throw $error,
            };

            throw ValidationException::withMessages([$linkedField => $message]);
        }
    }
}
