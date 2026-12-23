<?php

namespace Tests\Feature\Reservation;

use App\Src\Business\Actions\Reservation\ExpireReservations;
use App\Src\Business\Mail\Reservation\ReservedBookAvailable;
use App\Src\DataAccess\Enums\Copy\CopyStatus;
use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Reservation;
use App\Src\DataAccess\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ExpireReservationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_expires_a_notified_reservation_and_notifies_the_next_waiting_member(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $book = Book::factory()->create();
        Copy::factory()->for($book)->create([
            'status' => CopyStatus::OnHold,
        ]);
        $expiredReservation = $this->createExpiredReservation($book);
        $waitingMember = User::factory()->create();
        $waitingReservation = Reservation::factory()
            ->for($waitingMember)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Waiting,
            ]);
        Mail::fake();

        app(ExpireReservations::class)->handle();

        $this->assertSame(ReservationStatus::Expired, $expiredReservation->fresh()->status);
        $this->assertSame(ReservationStatus::Notified, $waitingReservation->fresh()->status);
        $this->assertSame(CopyStatus::OnHold, Copy::query()->firstOrFail()->status);
        Mail::assertQueued(ReservedBookAvailable::class, function (ReservedBookAvailable $mail) use ($waitingMember): bool {
            return $mail->hasTo($waitingMember->email);
        });
    }

    public function test_releases_the_on_hold_copy_when_no_waiting_member_remains(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $book = Book::factory()->create();
        $copy = Copy::factory()->for($book)->create([
            'status' => CopyStatus::OnHold,
        ]);
        $expiredReservation = $this->createExpiredReservation($book);
        $cancelledReservation = Reservation::factory()
            ->for($book)
            ->create([
                'status' => ReservationStatus::Cancelled,
                'notified_at' => now()->subDays(3),
                'expires_at' => now()->subMinute(),
            ]);
        Mail::fake();

        app(ExpireReservations::class)->handle();

        $this->assertSame(ReservationStatus::Expired, $expiredReservation->fresh()->status);
        $this->assertSame(ReservationStatus::Cancelled, $cancelledReservation->fresh()->status);
        $this->assertSame(CopyStatus::Available, $copy->fresh()->status);
        Mail::assertNothingQueued();
    }

    public function test_expires_more_than_ten_reservations_in_multiple_chunks(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $book = Book::factory()->create();
        Reservation::factory()
            ->count(11)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Notified,
                'notified_at' => now()->subDays(3),
                'expires_at' => now()->subMinute(),
            ]);

        app(ExpireReservations::class)->handle();

        $this->assertSame(
            11,
            Reservation::query()
                ->where('book_id', $book->id)
                ->where('status', ReservationStatus::Expired)
                ->count()
        );
    }

    private function createExpiredReservation(Book $book): Reservation
    {
        return Reservation::factory()
            ->for($book)
            ->create([
                'status' => ReservationStatus::Notified,
                'notified_at' => now()->subDays(3),
                'expires_at' => now()->subMinute(),
            ]);
    }
}
