<?php

namespace Tests\Feature\Fine;

use App\Src\DataAccess\Models\Fine;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayFineTest extends TestCase
{
    use RefreshDatabase;

    public function test_pays_an_unpaid_fine_and_records_the_full_payment(): void
    {
        $this->authenticateAsLibrarian();
        $this->travelTo(Carbon::parse('2026-12-23 08:00:00'));
        $fine = Fine::factory()->create([
            'amount' => 500,
        ]);

        $this->postJson("/api/v1/fines/{$fine->id}/pay")->assertOk();

        $this->assertDatabaseHas('fines', [
            'id' => $fine->id,
            'paid_at' => '2026-12-23 08:00:00',
        ]);
        $this->assertSame(500, $fine->fresh()->amount);
    }

    public function test_returns_403_when_a_member_tries_to_pay_a_fine(): void
    {
        $this->authenticateAsMember();
        $fine = Fine::factory()->create([
            'paid_at' => null,
        ]);

        $this->postJson("/api/v1/fines/{$fine->id}/pay")->assertForbidden();

        $this->assertNull($fine->fresh()->paid_at);
    }

    public function test_returns_409_when_paying_a_fine_that_is_already_paid(): void
    {
        $this->authenticateAsLibrarian();
        $paidAt = Carbon::parse('2026-12-20 08:00:00');
        $fine = Fine::factory()->create([
            'paid_at' => $paidAt,
        ]);

        $this->postJson("/api/v1/fines/{$fine->id}/pay")->assertConflict();

        $this->assertSame(
            '2026-12-20 08:00:00',
            $fine->fresh()->paid_at->format('Y-m-d H:i:s')
        );
    }

    public function test_returns_404_when_the_fine_does_not_exist(): void
    {
        $this->authenticateAsLibrarian();

        $this->postJson('/api/v1/fines/999/pay')->assertNotFound();
    }
}
