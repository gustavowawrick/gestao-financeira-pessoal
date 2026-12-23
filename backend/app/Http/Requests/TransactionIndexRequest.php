<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionIndexRequest extends FormRequest
{
    /** @return array<string, list<string|object>> */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'type' => ['nullable', Rule::enum(TransactionType::class)],
            'category_id' => [
                'bail', 'nullable', 'integer',
                Rule::exists('categories', 'id')->where('user_id', $this->user()->id),
            ],
            'q' => ['nullable', 'string', 'max:120'],
            'page' => ['bail', 'sometimes', 'required', 'integer', 'between:1,2147483647'],
        ];
    }

    public function messages(): array
    {
        return [
            'month.date_format' => 'Informe o mês no formato AAAA-MM.',
            'category_id.exists' => 'Selecione uma categoria válida.',
            'page.between' => 'Informe uma página válida a partir de 1.',
        ];
    }
}
