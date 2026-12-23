<?php

namespace Tests\Feature\Reservation;

use App\Src\Business\Mail\Reservation\ReservedBookAvailable;
use App\Src\DataAccess\Enums\Copy\CopyStatus;
use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Reservation;
use App\Src\DataAccess\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CancelReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancelling_a_notified_reservation_notifies_the_next_member(): void
    {
        Mail::fake();

        $currentMember = $this->authenticateAsMember();
        $nextMember = User::factory()->create();
        $book = Book::factory()->create();
        $copy = Copy::factory()->for($book)->create([
            'status' => CopyStatus::OnHold,
        ]);
        $currentReservation = Reservation::factory()
            ->for($currentMember)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Notified,
                'notified_at' => now(),
                'expires_at' => now()->addHours(48),
            ]);
        $nextReservation = Reservation::factory()
            ->for($nextMember)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Waiting,
            ]);

        $response = $this->postJson("/api/v1/reservations/{$currentReservation->id}/cancel");

        $response->assertOk();
        $this->assertDatabaseHas('reservations', [
            'id' => $currentReservation->id,
            'status' => ReservationStatus::Cancelled->value,
        ]);
        $this->assertDatabaseHas('reservations', [
            'id' => $nextReservation->id,
            'status' => ReservationStatus::Notified->value,
        ]);
        $this->assertDatabaseHas('copies', [
            'id' => $copy->id,
            'status' => CopyStatus::OnHold->value,
        ]);
        Mail::assertQueued(ReservedBookAvailable::class, $nextMember->email);
    }

    public function test_cancelling_a_notified_reservation_releases_only_excess_on_hold_copies(): void
    {
        $cancelledMember = $this->authenticateAsMember();
        $remainingMember = User::factory()->create();
        $book = Book::factory()->create();
        Copy::factory()->count(2)->for($book)->create([
            'status' => CopyStatus::OnHold,
        ]);
        $cancelledReservation = Reservation::factory()
            ->for($cancelledMember)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Notified,
                'notified_at' => now(),
                'expires_at' => now()->addHours(48),
            ]);
        Reservation::factory()
            ->for($remainingMember)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Notified,
                'notified_at' => now(),
                'expires_at' => now()->addHours(48),
            ]);

        $this->postJson("/api/v1/reservations/{$cancelledReservation->id}/cancel")
            ->assertOk();

        $this->assertSame(
            1,
            Copy::query()
                ->where('book_id', $book->id)
                ->where('status', CopyStatus::OnHold)
                ->count()
        );
        $this->assertSame(
            1,
            Copy::query()
                ->where('book_id', $book->id)
                ->where('status', CopyStatus::Available)
                ->count()
        );
    }

    public function test_cancelling_the_last_notified_reservation_releases_its_on_hold_copy(): void
    {
        $user = $this->authenticateAsMember();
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
                'expires_at' => now()->addHours(48),
            ]);

        $this->postJson("/api/v1/reservations/{$reservation->id}/cancel")
            ->assertOk();

        $this->assertDatabaseHas('copies', [
            'id' => $copy->id,
            'status' => CopyStatus::Available->value,
        ]);
    }

    public function test_returns_409_when_cancelling_a_fulfilled_reservation(): void
    {
        $user = $this->authenticateAsMember();
        $book = Book::factory()->create();
        $reservation = Reservation::factory()
            ->for($user)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Fulfilled,
            ]);

        $this->postJson("/api/v1/reservations/{$reservation->id}/cancel")
            ->assertConflict();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Fulfilled->value,
        ]);
    }

    public function test_librarian_can_cancel_another_members_reservation(): void
    {
        $this->authenticateAsLibrarian();
        $book = Book::factory()->create();
        $reservation = Reservation::factory()
            ->for(User::factory()->create())
            ->for($book)
            ->create([
                'status' => ReservationStatus::Waiting,
            ]);

        $this->postJson("/api/v1/reservations/{$reservation->id}/cancel")
            ->assertOk();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Cancelled->value,
        ]);
    }
}
