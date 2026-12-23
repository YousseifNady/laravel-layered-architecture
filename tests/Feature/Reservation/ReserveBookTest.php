<?php

namespace Tests\Feature\Reservation;

use App\Src\Business\Actions\Reservation\ReserveBook;
use App\Src\Business\Exceptions\User\UserNotFoundException;
use App\Src\Business\Mail\Reservation\ReservedBookAvailable;
use App\Src\DataAccess\Enums\Copy\CopyStatus;
use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\Reservation;
use App\Src\DataAccess\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReserveBookTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_waiting_reservation_with_201_when_no_copy_is_available(): void
    {
        $user = $this->authenticateAsMember();
        $book = Book::factory()->create();

        $response = $this->postJson('/api/v1/reservations', [
            'book_id' => $book->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', ReservationStatus::Waiting->value);

        $this->assertDatabaseHas('reservations', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => ReservationStatus::Waiting->value,
        ]);
    }

    public function test_notifies_the_waiting_member_by_mail_when_a_loaned_copy_is_returned(): void
    {
        Mail::fake();
        $member = $this->authenticateAsMember();
        $book = Book::factory()->create();
        $copy = Copy::factory()->for($book)->loaned()->create();
        $borrower = User::factory()->create();
        $loan = Loan::factory()
            ->for($borrower)
            ->for($copy)
            ->create(['due_at' => now()->addDay()]);

        $this->postJson('/api/v1/reservations', [
            'book_id' => $book->id,
        ])->assertCreated();

        $reservation = Reservation::query()
            ->where('book_id', $book->id)
            ->where('user_id', $member->id)
            ->firstOrFail();

        $this->authenticateAsLibrarian();

        $this->postJson("/api/v1/loans/{$loan->id}/return")->assertOk();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Notified->value,
        ]);
        $this->assertDatabaseHas('copies', [
            'id' => $copy->id,
            'status' => CopyStatus::OnHold->value,
        ]);
        Mail::assertQueued(ReservedBookAvailable::class, fn (ReservedBookAvailable $mail): bool => $mail->hasTo($member->email));
    }

    public function test_returns_409_when_a_copy_is_available(): void
    {
        $this->authenticateAsMember();
        $book = Book::factory()->create();
        Copy::factory()->for($book)->create([
            'status' => CopyStatus::Available,
        ]);

        $response = $this->postJson('/api/v1/reservations', [
            'book_id' => $book->id,
        ]);

        $response->assertConflict();
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_returns_409_when_the_member_already_has_an_active_reservation(): void
    {
        $user = $this->authenticateAsMember();
        $book = Book::factory()->create();
        Reservation::factory()
            ->for($user)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Waiting,
            ]);

        $response = $this->postJson('/api/v1/reservations', [
            'book_id' => $book->id,
        ]);

        $response->assertConflict();
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_returns_404_when_the_book_does_not_exist(): void
    {
        $this->authenticateAsMember();

        $this->postJson('/api/v1/reservations', [
            'book_id' => 999,
        ])->assertNotFound();
    }

    public function test_throws_user_not_found_when_the_reservation_owner_does_not_exist(): void
    {
        $book = Book::factory()->create();

        $this->expectException(UserNotFoundException::class);

        app(ReserveBook::class)->handle(bookId: $book->id, userId: 999);
    }
}
