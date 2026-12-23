<?php

namespace Tests\Feature\Reservation;

use App\Src\Business\Actions\Reservation\ReserveBook;
use App\Src\Business\Exceptions\User\UserNotFoundException;
use App\Src\DataAccess\Enums\Copy\CopyStatus;
use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
