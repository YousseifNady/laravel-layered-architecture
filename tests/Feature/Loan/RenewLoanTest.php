<?php

namespace Tests\Feature\Loan;

use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\Reservation;
use App\Src\DataAccess\Models\User;
use App\Src\Presentation\Http\Resources\Loan\LoanResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RenewLoanTest extends TestCase
{
    use RefreshDatabase;

    public function test_renews_a_loan_from_its_previous_due_date_and_increments_count(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $loan = $this->createLoan([
            'due_at' => Carbon::parse('2026-12-30 10:00:00'),
        ]);

        $this->postJson($this->renewalUrl($loan))->assertOk();

        $renewedLoan = $loan->fresh();
        $this->assertSame('2027-01-13 10:00:00', $renewedLoan->due_at->format('Y-m-d H:i:s'));
        $this->assertSame(1, $renewedLoan->renewals_count);
    }

    public function test_allows_renewal_at_the_exact_due_time(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $loan = $this->createLoan([
            'due_at' => now(),
        ]);

        $this->postJson($this->renewalUrl($loan))->assertOk();

        $this->assertSame(1, $loan->fresh()->renewals_count);
    }

    public function test_returns_422_when_the_renewal_limit_is_reached(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $loan = $this->createLoan([
            'due_at' => Carbon::parse('2027-01-01 10:00:00'),
        ]);

        $this->postJson($this->renewalUrl($loan))->assertOk();
        $this->postJson($this->renewalUrl($loan))->assertOk();

        $dueAtAfterTwoRenewals = $loan->fresh()->due_at->format('Y-m-d H:i:s');
        $this->postJson($this->renewalUrl($loan))->assertUnprocessable();

        $renewedLoan = $loan->fresh();
        $this->assertSame('2027-01-29 10:00:00', $dueAtAfterTwoRenewals);
        $this->assertSame($dueAtAfterTwoRenewals, $renewedLoan->due_at->format('Y-m-d H:i:s'));
        $this->assertSame(2, $renewedLoan->renewals_count);
    }

    public function test_returns_422_when_the_loan_is_overdue(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $loan = $this->createLoan(factory: Loan::factory()->overdue());

        $this->postJson($this->renewalUrl($loan))->assertUnprocessable();

        $this->assertSame(0, $loan->fresh()->renewals_count);
    }

    public function test_returns_409_when_the_loan_has_already_been_returned(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $loan = $this->createLoan(factory: Loan::factory()->returned());

        $this->postJson($this->renewalUrl($loan))->assertConflict();

        $this->assertSame(0, $loan->fresh()->renewals_count);
    }

    public function test_returns_404_when_the_loan_does_not_exist(): void
    {
        $this->authenticateAsMember();

        $this->postJson('/api/v1/loans/999/renew')->assertNotFound();
    }

    public function test_librarian_can_renew_any_members_loan(): void
    {
        $librarian = $this->authenticateAsLibrarian();
        $loanOwner = User::factory()->create();
        $loan = $this->createLoan([], $loanOwner);

        $this->postJson($this->renewalUrl($loan))->assertOk();

        $this->assertSame(1, $loan->fresh()->renewals_count);
        $this->assertNotSame($librarian->id, $loan->user_id);
    }

    public function test_member_gets_404_when_renewing_another_members_loan(): void
    {
        $this->authenticateAsMember();
        $loan = $this->createLoan([], User::factory()->create());

        $this->postJson($this->renewalUrl($loan))->assertNotFound();
    }

    #[DataProvider('otherMemberReservationStatuses')]
    public function test_returns_409_when_another_member_has_a_reservation(ReservationStatus $status): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $loan = $this->createLoan();
        $otherMember = User::factory()->create();

        Reservation::factory()
            ->for($otherMember)
            ->for($loan->copy->book)
            ->create(['status' => $status]);

        $this->postJson($this->renewalUrl($loan))->assertConflict();

        $this->assertSame(0, $loan->fresh()->renewals_count);
    }

    public static function otherMemberReservationStatuses(): array
    {
        return [
            'waiting reservation' => [ReservationStatus::Waiting],
            'notified reservation' => [ReservationStatus::Notified],
        ];
    }

    #[DataProvider('sameMemberReservationStatuses')]
    public function test_renews_when_the_loan_owner_has_a_reservation(ReservationStatus $status): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $loan = $this->createLoan();

        Reservation::factory()
            ->for($loan->user)
            ->for($loan->copy->book)
            ->create(['status' => $status]);

        $this->postJson($this->renewalUrl($loan))->assertOk();

        $this->assertSame(1, $loan->fresh()->renewals_count);
    }

    public static function sameMemberReservationStatuses(): array
    {
        return [
            'waiting reservation' => [ReservationStatus::Waiting],
            'notified reservation' => [ReservationStatus::Notified],
        ];
    }

    public function test_renews_even_when_the_loan_owner_has_unpaid_fines(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $loan = $this->createLoan();
        $loan->fines()->create([
            'user_id' => $loan->user_id,
            'amount' => 101,
        ]);

        $this->postJson($this->renewalUrl($loan))->assertOk();

        $this->assertSame(1, $loan->fresh()->renewals_count);
    }

    public function test_loan_resource_includes_renewal_count(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $loan = $this->createLoan([
            'renewals_count' => 1,
        ])->load('fines');

        $resourceData = (new LoanResource($loan))->toArray(new Request);

        $this->assertSame(1, $resourceData['renewals_count']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createLoan(
        array $attributes = [],
        ?User $user = null,
        ?Factory $factory = null
    ): Loan {
        $user ??= $this->authenticateAsMember();
        $book = Book::factory()->create();
        $copy = Copy::factory()->for($book)->create();

        $factory ??= Loan::factory();

        return $factory
            ->for($user)
            ->for($copy)
            ->create($attributes);
    }

    private function renewalUrl(Loan $loan): string
    {
        return "/api/v1/loans/{$loan->id}/renew";
    }
}
