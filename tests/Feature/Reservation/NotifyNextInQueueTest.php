<?php

namespace Tests\Feature\Reservation;

use App\Src\Business\Actions\Reservation\NotifyNextInQueue;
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

class NotifyNextInQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifies_the_oldest_waiting_member_and_sends_book_and_expiry_in_mail(): void
    {
        Mail::fake();
        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

        $book = Book::factory()->create([
            'title' => 'The Test Book',
        ]);
        $oldestMember = User::factory()->create();
        $nextMember = User::factory()->create();
        $oldestReservation = Reservation::factory()
            ->for($oldestMember)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Waiting,
                'created_at' => now()->subMinutes(2),
            ]);
        $nextReservation = Reservation::factory()
            ->for($nextMember)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Waiting,
                'created_at' => now()->subMinute(),
            ]);

        app(NotifyNextInQueue::class)->handle($book->id);

        $this->assertSame(ReservationStatus::Notified, $oldestReservation->fresh()->status);
        $this->assertSame(ReservationStatus::Waiting, $nextReservation->fresh()->status);
        $this->assertSame(
            '2026-12-24 10:00:00',
            $oldestReservation->fresh()->expires_at->format('Y-m-d H:i:s')
        );
        Mail::assertQueued(ReservedBookAvailable::class, function (ReservedBookAvailable $mail) use ($oldestMember, $book): bool {
            $mail->assertSeeInHtml($book->title);
            $mail->assertSeeInHtml('2026-12-24 10:00');

            return $mail->hasTo($oldestMember->email);
        });
    }

    public function test_releases_only_on_hold_copies_in_excess_of_notified_reservations(): void
    {
        Mail::fake();

        $book = Book::factory()->create();
        $member = User::factory()->create();
        Copy::factory()->count(2)->for($book)->create([
            'status' => CopyStatus::OnHold,
        ]);
        Reservation::factory()
            ->for($member)
            ->for($book)
            ->create([
                'status' => ReservationStatus::Notified,
                'notified_at' => now(),
                'expires_at' => now()->addHours(48),
            ]);

        app(NotifyNextInQueue::class)->handle($book->id);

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
        Mail::assertNothingQueued();
    }
}
