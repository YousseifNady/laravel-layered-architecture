<?php

namespace App\Src\Business\Actions\Fine;

use App\Src\Business\Exceptions\Fine\FineAlreadyPaidException;
use App\Src\Business\Exceptions\Fine\FineNotFoundException;
use App\Src\DataAccess\Models\Fine;
use Illuminate\Support\Facades\DB;

class PayFine
{
    public function handle(int $fineId)
    {
        DB::transaction(function () use ($fineId) {
            $fine = $this->findFineOrFail($fineId);

            $this->validateBeforePay($fine);

            $fine->update([
                'paid_at' => now(),
            ]);
        });
    }

    private function findFineOrFail(int $fineId): Fine
    {
        $fine = Fine::query()
            ->lockForUpdate()
            ->find($fineId);

        if (! $fine) {
            throw new FineNotFoundException;
        }

        return $fine;
    }

    private function validateBeforePay(Fine $fine)
    {
        $this->assertFineNotPaid($fine);
    }

    private function assertFineNotPaid(Fine $fine)
    {
        if (! empty($fine->paid_at)) {
            throw new FineAlreadyPaidException;
        }
    }
}
