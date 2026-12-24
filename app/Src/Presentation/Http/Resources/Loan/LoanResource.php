<?php

namespace App\Src\Presentation\Http\Resources\Loan;

use App\Src\Presentation\Http\Resources\Fine\FineResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $fine = $this->fines->first();

        return [
            'id' => $this->id,
            'copy_id' => $this->copy_id,
            'due_at' => $this->due_at->toISOString(),
            'returned_at' => $this->returned_at?->toISOString(),
            'renewals_count' => $this->renewals_count,
            'fine' => $fine ? new FineResource($fine) : [],
        ];
    }
}
