<?php

namespace App\Src\Presentation\Http\Requests\Loan;

use Illuminate\Foundation\Http\FormRequest;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'copy_id' => ['required', 'integer'],
            'borrowed_at' => ['required', 'date', 'date_format:Y-m-d', 'before:due_at'],
            'due_at' => ['required', 'date', 'date_format:Y-m-d', 'after:borrowed_at'],
        ];
    }
}
