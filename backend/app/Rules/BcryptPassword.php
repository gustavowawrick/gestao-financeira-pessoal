<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class BcryptPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // O limite do bcrypt é em bytes, inclusive para letras acentuadas.
        if (strlen($value) > 72 || str_contains($value, "\0")) {
            $fail('Use uma senha de até 72 bytes e sem caractere nulo.');
        }
    }
}
