<?php

namespace App\Src\Presentation\Http\Requests\Copy;

use Illuminate\Foundation\Http\FormRequest;

class StoreCopyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'book_id' => ['required', 'integer'],
            'barcode' => ['required', 'string', 'max:255']
        ];
    }
}
