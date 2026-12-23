<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionRequest extends FormRequest
{
    /** @return array<string, list<string|object>> */
    public function rules(): array
    {
        return [
            'type' => ['bail', 'required', 'string', Rule::enum(TransactionType::class)],
            'category_id' => [
                'bail', 'required', 'integer:strict',
                Rule::exists('categories', 'id')
                    ->where('user_id', $this->user()->id)
                    ->where('type', is_string($this->type) ? $this->type : ''),
            ],
            'amount_cents' => ['bail', 'required', 'integer:strict', 'between:1,100000000'],
            'description' => ['bail', 'required', 'string', 'max:120'],
            'occurred_on' => [
                'bail', 'required', 'date_format:Y-m-d',
                'before_or_equal:'.today()->addYearNoOverflow()->toDateString(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'Selecione uma categoria sua do mesmo tipo da transação.',
            'amount_cents.between' => 'Informe entre 1 e 100.000.000 de centavos.',
            'occurred_on.date_format' => 'Informe uma data válida no formato AAAA-MM-DD.',
            'occurred_on.before_or_equal' => 'A data pode estar no máximo um ano no futuro.',
        ];
    }
}
