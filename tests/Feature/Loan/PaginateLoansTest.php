<?php

namespace Tests\Feature\Loan;

use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginateLoansTest extends TestCase
{
    use RefreshDatabase;

    public function test_filters_active_loans_and_eager_loads_resource_relations(): void
    {
        $member = $this->authenticateAsMember();
        $this->travelTo(Carbon::parse('2026-12-23 09:00:00'));
        $firstActiveLoan = $this->createLoan([], $member);
        $secondActiveLoan = $this->createLoan([], $member);
        $this->createLoan(['returned_at' => now()], $member);
        $this->createLoan();
        $firstActiveLoan->fines()->create([
            'user_id' => $firstActiveLoan->user_id,
            'amount' => 500,
        ]);

        $response = $this->getJson('/api/v1/loans?status=active');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $secondActiveLoan->id)
            ->assertJsonPath('data.1.id', $firstActiveLoan->id)
            ->assertJsonPath('pagination.meta.total', 2)
            ->assertJsonPath('pagination.meta.per_page', 15);
    }

    public function test_filters_returned_loans(): void
    {
        $member = $this->authenticateAsMember();
        $this->travelTo(Carbon::parse('2026-12-23 09:00:00'));
        $returnedLoan = $this->createLoan([
            'returned_at' => now()->subDay(),
        ], $member);
        $activeLoan = $this->createLoan([], $member);
        $this->createLoan(['returned_at' => now()->subDay()]);

        $response = $this->getJson('/api/v1/loans?status=returned');

        $response->assertOk()
            ->assertJsonPath('data.0.id', $returnedLoan->id)
            ->assertJsonMissing(['id' => $activeLoan->id]);
    }

    public function test_returns_422_when_the_loan_status_filter_is_invalid(): void
    {
        $this->authenticateAsMember();

        $this->getJson('/api/v1/loans?status=xyz')->assertUnprocessable();
    }

    public function test_returns_422_when_per_page_exceeds_the_maximum(): void
    {
        $this->authenticateAsMember();

        $this->getJson('/api/v1/loans?per_page=101')->assertUnprocessable();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createLoan(array $attributes = [], ?User $user = null): Loan
    {
        $factory = Loan::factory();

        if ($user !== null) {
            $factory = $factory->for($user);
        }

        return $factory->create($attributes);
    }
}
