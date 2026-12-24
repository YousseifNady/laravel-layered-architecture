<?php

namespace Tests\Feature\Fine;

use App\Src\DataAccess\Models\Fine;
use App\Src\DataAccess\Models\Loan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginateFinesTest extends TestCase
{
    use RefreshDatabase;

    public function test_filters_paid_and_unpaid_fines(): void
    {
        $this->authenticateAsLibrarian();
        $unpaidFine = Fine::factory()->create([
            'paid_at' => null,
        ]);
        $paidFine = Fine::factory()->create([
            'paid_at' => Carbon::parse('2026-12-22 08:00:00'),
        ]);

        $unpaidResponse = $this->getJson('/api/v1/fines?paid=false');

        $unpaidResponse->assertOk()
            ->assertJsonPath('data.0.id', $unpaidFine->id)
            ->assertJsonPath('data.0.paid', false)
            ->assertJsonPath('pagination.meta.total', 1)
            ->assertJsonPath('pagination.meta.per_page', 15);

        $paidResponse = $this->getJson('/api/v1/fines?paid=true');

        $paidResponse->assertOk()
            ->assertJsonPath('data.0.id', $paidFine->id)
            ->assertJsonPath('data.0.paid', true)
            ->assertJsonPath('pagination.meta.total', 1);

        $this->getJson('/api/v1/fines?paid=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $paidFine->id)
            ->assertJsonPath('pagination.meta.total', 1);
    }

    public function test_member_sees_only_their_own_fines(): void
    {
        $member = $this->authenticateAsMember();
        $memberLoan = Loan::factory()->for($member)->create();
        $memberFine = $memberLoan->fines()->create([
            'user_id' => $member->id,
            'amount' => 100,
        ]);
        Fine::factory()->create(['paid_at' => null]);

        $this->getJson('/api/v1/fines?paid=false')
            ->assertOk()
            ->assertJsonPath('data.0.id', $memberFine->id)
            ->assertJsonPath('pagination.meta.total', 1);
    }

    public function test_returns_422_when_the_paid_filter_is_not_true_or_false(): void
    {
        $this->authenticateAsMember();

        $this->getJson('/api/v1/fines?paid=unknown')->assertUnprocessable();
    }
}
