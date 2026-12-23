<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    /** @return array<string, list<string|object>> */
    public function rules(): array
    {
        $unique = Rule::unique('categories', 'name')
            ->where('user_id', $this->user()->id)
            ->where('type', is_string($this->type) ? $this->type : '');

        if ($category = $this->route('category')) {
            $unique->ignore($category);
        }

        return [
            'name' => ['bail', 'required', 'string', 'max:50', $unique],
            'type' => ['bail', 'required', 'string', Rule::enum(TransactionType::class)],
            'color' => ['bail', 'required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Já existe uma categoria com esse nome e tipo.',
            'color.regex' => 'Informe a cor no formato #RRGGBB.',
        ];
    }
}
