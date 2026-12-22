<?php

namespace App\Src\Presentation\Http\Requests\Reservation;

use Illuminate\Foundation\Http\FormRequest;

class ReserveBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'book_id' => ['required', 'integer'],
        ];
    }
}
