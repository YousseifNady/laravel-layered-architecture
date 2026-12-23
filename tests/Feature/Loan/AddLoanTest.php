<?php

namespace Tests\Feature\Loan;

use App\Src\Business\Actions\Loan\AddLoan;
use App\Src\Business\Exceptions\User\UserNotFoundException;
use App\Src\DataAccess\Enums\Copy\CopyStatus;
use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\Reservation;
use App\Src\DataAccess\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AddLoanTest extends TestCase
{
    use RefreshDatabase;

    public function test_borrows_an_available_copy(): void
    {
        $user = $this->authenticateAsLibrarian();
        $book = Book::factory()->create();
        $copy = Copy::factory()->for($book)->create();

        $response = $this->borrowCopy($copy);

        $response->assertCreated();
        $this->assertDatabaseHas('loans', [
            'user_id' => $user->id,
            'copy_id' => $copy->id,
        ]);
        $this->assertDatabaseHas('copies', [
            'id' => $copy->id,
            'status' => CopyStatus::Loaned->value,
        ]);
    }

    public function test_returns_422_when_the_borrower_reaches_the_three_loan_limit(): void
    {
        $librarian = $this->authenticateAsLibrarian();
        $book = Book::factory()->create();
        $copies = Copy::factory()->count(4)->for($book)->loaned()->create();

        foreach ($copies->take(3) as $copy) {
            Loan::factory()
                ->for($librarian)
                ->for($copy)
                ->create();
        }

        $response = $this->borrowCopy($copies->last());

        $response->assertConflict();
        $this->assertDatabaseCount('loans', 3);
        $this->assertDatabaseHas('copies', [
            'id' => $copies->last()->id,
            'status' => CopyStatus::Loaned->value,
        ]);
    }

    public function test_returns_403_when_a_member_tries_to_create_a_loan(): void
    {
        $this->authenticateAsMember();
        $book = Book::factory()->create();
        $copy = Copy::factory()->for($book)->create();

        $this->borrowCopy($copy)->assertForbidden();

        $this->assertDatabaseCount('loans', 0);
    }

    public function test_throws_user_not_found_when_the_borrower_does_not_exist(): void
    {
        $book = Book::factory()->create();
        $copy = Copy::factory()->for($book)->create();

        $this->expectException(UserNotFoundException::class);

        app(AddLoan::class)->handle(
            userId: 999,
            copyId: $copy->id,
            borrowedAt: now()->toDateString(),
            dueAt: now()->addDays(7)->toDateString()
        );
    }

    public function test_borrows_an_on_hold_copy_for_its_member_and_fulfills_the_reservation(): void
    {
        $user = $this->authenticateAsLibrarian();
        $book = Book::factory()->create();
        $copy = Copy::factory()->for($book)->create([
            'status' => CopyStatus::OnHold,
        ]);
        $reservation = Reservation::factory()
            ->for($user)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Notified,
                'notified_at' => now(),
                'expires_at' => now()->addHour(),
            ]);

        $response = $this->borrowCopy($copy);

        $response->assertCreated();
        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Fulfilled->value,
        ]);
        $this->assertDatabaseHas('copies', [
            'id' => $copy->id,
            'status' => CopyStatus::Loaned->value,
        ]);
    }

    public function test_returns_409_when_another_member_tries_to_borrow_an_on_hold_copy(): void
    {
        $this->authenticateAsLibrarian();
        $reservationOwner = User::factory()->create();
        $book = Book::factory()->create();
        $copy = Copy::factory()->for($book)->create([
            'status' => CopyStatus::OnHold,
        ]);
        $reservation = Reservation::factory()
            ->for($reservationOwner)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Notified,
                'notified_at' => now(),
                'expires_at' => now()->addHour(),
            ]);

        $this->borrowCopy($copy)->assertConflict();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Notified->value,
        ]);
        $this->assertDatabaseCount('loans', 0);
    }

    public function test_returns_409_when_the_on_hold_reservation_has_expired(): void
    {
        $user = $this->authenticateAsLibrarian();
        $book = Book::factory()->create();
        $copy = Copy::factory()->for($book)->create([
            'status' => CopyStatus::OnHold,
        ]);
        $reservation = Reservation::factory()
            ->for($user)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Notified,
                'notified_at' => now()->subDays(3),
                'expires_at' => now()->subMinute(),
            ]);

        $this->borrowCopy($copy)->assertConflict();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Notified->value,
        ]);
        $this->assertDatabaseCount('loans', 0);
    }

    private function borrowCopy(Copy $copy): TestResponse
    {
        return $this->postJson('/api/v1/loans', [
            'copy_id' => $copy->id,
            'borrowed_at' => now()->toDateString(),
            'due_at' => now()->addDays(7)->toDateString(),
        ]);
    }
}
