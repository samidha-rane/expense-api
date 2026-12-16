<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', Rule::exists('categories', 'id')->where('user_id', $this->user()->id)],
            'amount'      => ['required', 'integer', 'min:1'],
            'note'        => ['nullable', 'string', 'max:255'],
            'spent_on'    => ['required', 'date'],
        ];
    }
}