<?php

namespace App\Src\Presentation\Http\Requests\Loan;

use App\Src\Presentation\Http\Requests\Concerns\HasPaginationInputs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexLoansRequest extends FormRequest
{
    use HasPaginationInputs;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            ...$this->paginationRules(),
            'status' => ['sometimes', Rule::in(['active', 'returned'])],
        ];
    }
}
