<?php

namespace App\Src\Presentation\Http\Requests\Reservation;

use App\Src\Presentation\Http\Requests\Concerns\HasPaginationInputs;
use Illuminate\Foundation\Http\FormRequest;

class IndexBookReservationsRequest extends FormRequest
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
        ];
    }
}
