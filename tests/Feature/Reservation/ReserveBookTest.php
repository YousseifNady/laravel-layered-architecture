<?php

namespace Tests\Feature\Reservation;

use App\Src\DataAccess\Enums\Copy\CopyStatus;
use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Reservation;
use App\Src\DataAccess\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReserveBookTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_waiting_reservation_with_201_when_no_copy_is_available(): void
    {
        $user = User::factory()->create();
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
        User::factory()->create();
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
        $user = User::factory()->create();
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
        User::factory()->create();

        $this->postJson('/api/v1/reservations', [
            'book_id' => 999,
        ])->assertNotFound();
    }
}
