<?php

namespace Tests\Feature;

use App\Src\Business\Enums\Copy\CopyStatus;
use App\Src\Business\Enums\Reservation\ReservationStatus;
use App\Src\Business\Enums\User\UserRole;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Fine;
use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\Reservation;
use App\Src\DataAccess\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataAccessModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_and_bidirectional_relationships_work(): void
    {
        $member = User::factory()->create();
        $librarian = User::factory()->librarian()->create();
        $book = Book::factory()->create();
        $copy = Copy::factory()->for($book)->create();
        $loan = Loan::factory()->for($member)->for($copy)->create();
        $fine = Fine::factory()->for($member)->for($loan)->create(['amount' => 1500]);
        $reservation = Reservation::factory()->for($member)->for($book)->create([
            'expires_at' => now()->addDays(2),
        ]);

        $this->assertSame(UserRole::Member, $member->role);
        $this->assertSame(UserRole::Librarian, $librarian->role);
        $this->assertSame(CopyStatus::Available, $copy->status);
        $this->assertSame(ReservationStatus::Waiting, $reservation->status);
        $this->assertSame(1500, $fine->amount);
        $this->assertNotNull($reservation->expires_at);

        $this->assertTrue($book->copies->contains($copy));
        $this->assertTrue($copy->book->is($book));
        $this->assertTrue($copy->loans->contains($loan));
        $this->assertTrue($loan->copy->is($copy));
        $this->assertTrue($loan->user->is($member));
        $this->assertTrue($member->loans->contains($loan));
        $this->assertTrue($loan->fines->contains($fine));
        $this->assertTrue($fine->loan->is($loan));
        $this->assertTrue($fine->user->is($member));
        $this->assertTrue($member->fines->contains($fine));
        $this->assertTrue($book->reservations->contains($reservation));
        $this->assertTrue($reservation->book->is($book));
        $this->assertTrue($member->reservations->contains($reservation));
        $this->assertTrue($reservation->user->is($member));
    }

    public function test_scopes_filter_correctly_and_preserve_relation_constraints(): void
    {
        $member = User::factory()->create();
        $otherMember = User::factory()->create();
        $book = Book::factory()->create();
        $otherBook = Book::factory()->create();

        $availableCopy = Copy::factory()->for($book)->create(['status' => CopyStatus::Available]);
        $loanedCopy = Copy::factory()->for($book)->create(['status' => CopyStatus::Loaned]);
        Copy::factory()->for($otherBook)->create(['status' => CopyStatus::Available]);

        $activeLoan = Loan::factory()->for($member)->for($loanedCopy)->create(['returned_at' => null]);
        Loan::factory()->for($member)->for($availableCopy)->create(['returned_at' => now()]);
        Loan::factory()->for($otherMember)->for($availableCopy)->create(['returned_at' => null]);

        $unpaidFine = Fine::factory()->for($member)->for($activeLoan)->create(['paid_at' => null]);
        Fine::factory()->for($member)->for($activeLoan)->create(['paid_at' => now()]);
        Fine::factory()->for($otherMember)->for($activeLoan)->create(['paid_at' => null]);

        $secondInQueue = Reservation::factory()->for($member)->for($book)->create([
            'status' => ReservationStatus::Waiting,
            'created_at' => now()->addMinute(),
        ]);
        $firstInQueue = Reservation::factory()->for($otherMember)->for($book)->create([
            'status' => ReservationStatus::Waiting,
            'created_at' => now(),
        ]);
        Reservation::factory()->for($member)->for($book)->create([
            'status' => ReservationStatus::Cancelled,
        ]);
        Reservation::factory()->for($member)->for($otherBook)->create([
            'status' => ReservationStatus::Waiting,
        ]);

        $this->assertSame([$availableCopy->id], $book->copies()->available()->pluck('id')->all());
        $this->assertSame([$loanedCopy->id], $book->copies()->active()->pluck('id')->all());
        $this->assertSame([$activeLoan->id], $member->loans()->active()->pluck('id')->all());
        $this->assertSame([$unpaidFine->id], $member->fines()->unpaid()->pluck('id')->all());
        $this->assertSame(
            [$firstInQueue->id, $secondInQueue->id],
            $book->reservations()->waiting()->pluck('id')->all()
        );
    }
}
