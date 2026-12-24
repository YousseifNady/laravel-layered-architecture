<?php

namespace Tests\Feature\Reservation;

use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginateBookReservationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_active_book_reservations_in_queue_order_with_pagination(): void
    {
        $member = $this->authenticateAsMember();
        $this->travelTo(Carbon::parse('2026-12-23 09:00:00'));
        $book = Book::factory()->create();
        $createdAt = Carbon::parse('2026-12-22 09:00:00');
        Reservation::factory()
            ->for($member)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Waiting,
                'created_at' => $createdAt,
            ]);
        $secondInQueue = Reservation::factory()
            ->for($member)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Notified,
                'created_at' => $createdAt,
            ]);
        Reservation::factory()
            ->for($member)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Cancelled,
                'created_at' => $createdAt->copy()->subDay(),
            ]);

        $response = $this->getJson("/api/v1/books/{$book->id}/reservations?per_page=1&page=2");

        $response->assertOk()
            ->assertJsonPath('data.0.id', $secondInQueue->id)
            ->assertJsonPath('data.0.status', ReservationStatus::Notified->value)
            ->assertJsonPath('pagination.meta.current_page', 2)
            ->assertJsonPath('pagination.meta.total', 2);

        $defaultPageResponse = $this->getJson("/api/v1/books/{$book->id}/reservations");

        $defaultPageResponse->assertOk()
            ->assertJsonPath('pagination.meta.current_page', 1)
            ->assertJsonPath('pagination.meta.per_page', 15);
    }

    public function test_returns_404_when_the_book_does_not_exist(): void
    {
        $this->authenticateAsMember();

        $this->getJson('/api/v1/books/999/reservations')->assertNotFound();
    }

    public function test_returns_422_when_the_reservation_page_is_invalid(): void
    {
        $this->authenticateAsMember();

        $this->getJson('/api/v1/books/1/reservations?page=0')->assertUnprocessable();
    }
}
