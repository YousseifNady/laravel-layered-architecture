<?php

namespace App\Src\Presentation\Http\Requests\Fine;

use App\Src\Presentation\Http\Requests\Concerns\HasPaginationInputs;
use Illuminate\Foundation\Http\FormRequest;

class IndexFinesRequest extends FormRequest
{
    use HasPaginationInputs;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $paid = match ($this->input('paid')) {
            true, 1, '1', 'true' => true,
            false, 0, '0', 'false' => false,
            default => null,
        };

        if ($paid !== null) {
            $this->merge(['paid' => $paid]);
        }
    }

    public function rules(): array
    {
        return [
            ...$this->paginationRules(),
            'paid' => ['sometimes', 'boolean'],
        ];
    }
}
