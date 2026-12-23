<?php

namespace Tests\Feature\Loan;

use App\Src\Business\Events\Loan\BookReturned;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ReturnCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_librarian_can_return_any_members_loan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 09:00:00'));
        $this->authenticateAsLibrarian();
        $loan = $this->createLoan(User::factory()->create());
        Event::fake([BookReturned::class]);

        $response = $this->postJson("/api/v1/loans/{$loan->id}/return");

        $response->assertOk();
        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'returned_at' => '2026-12-23 09:00:00',
        ]);
        Event::assertDispatched(BookReturned::class);
    }

    public function test_returns_403_when_a_member_tries_to_return_a_loan(): void
    {
        $this->authenticateAsMember();
        $loan = $this->createLoan(User::factory()->create());

        $this->postJson("/api/v1/loans/{$loan->id}/return")->assertForbidden();

        $this->assertNull($loan->fresh()->returned_at);
    }

    public function test_creates_a_fine_for_a_loan_returned_one_hour_late(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $this->authenticateAsLibrarian();
        $loan = $this->createOverdueLoan(now()->subHour());

        $response = $this->postJson("/api/v1/loans/{$loan->id}/return");

        $response->assertOk();
        $this->assertDatabaseHas('fines', [
            'loan_id' => $loan->id,
            'user_id' => $loan->user_id,
            'amount' => 100,
            'paid_at' => null,
        ]);
    }

    public function test_creates_a_fine_for_a_loan_returned_one_day_late(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $this->authenticateAsLibrarian();
        $loan = $this->createOverdueLoan(now()->subDay());

        $response = $this->postJson("/api/v1/loans/{$loan->id}/return");

        $response->assertOk();
        $this->assertDatabaseHas('fines', [
            'loan_id' => $loan->id,
            'user_id' => $loan->user_id,
            'amount' => 100,
            'paid_at' => null,
        ]);
    }

    public function test_caps_the_overdue_fine_at_the_book_price_after_twenty_days(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $this->authenticateAsLibrarian();
        $loan = $this->createOverdueLoan(now()->subDays(21), dailyFineRate: 100, bookPrice: 2000);

        $response = $this->postJson("/api/v1/loans/{$loan->id}/return");

        $response->assertOk();
        $this->assertDatabaseHas('fines', [
            'loan_id' => $loan->id,
            'amount' => 2000,
        ]);
    }

    public function test_does_not_create_a_fine_when_a_loan_is_returned_on_time(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $this->authenticateAsLibrarian();
        $loan = $this->createLoan(User::factory()->create());

        $response = $this->postJson("/api/v1/loans/{$loan->id}/return");

        $response->assertOk();
        $this->assertDatabaseCount('fines', 0);
    }

    private function createLoan(User $owner): Loan
    {
        $book = Book::factory()->create();
        $copy = Copy::factory()->for($book)->create();

        return Loan::factory()
            ->for($owner)
            ->for($copy)
            ->create([
                'due_at' => now()->addDay(),
            ]);
    }

    private function createOverdueLoan(
        Carbon $dueAt,
        int $dailyFineRate = 100,
        int $bookPrice = 5000
    ): Loan {
        $user = User::factory()->create();
        $book = Book::factory()->create([
            'daily_fine_rate' => $dailyFineRate,
            'price' => $bookPrice,
        ]);
        $copy = Copy::factory()->for($book)->loaned()->create();

        return Loan::factory()
            ->overdue()
            ->for($user)
            ->for($copy)
            ->create(['due_at' => $dueAt]);
    }
}
