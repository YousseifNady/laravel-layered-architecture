<?php

namespace Tests\Feature\Loan;

use App\Src\Business\Actions\Loan\RemindOverdueLoans;
use App\Src\Business\Mail\Loan\OverdueLoanReminder;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RemindOverdueLoansTest extends TestCase
{
    use RefreshDatabase;

    public function test_queues_overdue_reminders_in_chunks_of_ten_and_skips_due_now_or_returned_loans(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $book = Book::factory()->create([
            'title' => 'The Test Book',
        ]);
        $recipient = User::factory()->create();

        $this->createLoan($book, $recipient, [
            'due_at' => now()->subDay(),
        ]);

        for ($loanIndex = 0; $loanIndex < 10; $loanIndex++) {
            $this->createLoan($book, User::factory()->create(), [
                'due_at' => now()->subDay(),
            ]);
        }

        $this->createLoan($book, User::factory()->create(), [
            'due_at' => now(),
        ]);
        $this->createLoan($book, User::factory()->create(), [
            'due_at' => now()->subDay(),
            'returned_at' => now()->subMinute(),
        ]);
        Mail::fake();

        app(RemindOverdueLoans::class)->handle();

        Mail::assertQueuedCount(11);
        Mail::assertQueued(OverdueLoanReminder::class, function (OverdueLoanReminder $mail) use ($book, $recipient): bool {
            $mail->assertSeeInHtml($book->title);
            $mail->assertSeeInHtml('overdue');

            return $mail->hasTo($recipient->email);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createLoan(Book $book, User $user, array $attributes): Loan
    {
        $copy = Copy::factory()->for($book)->create();

        return Loan::factory()
            ->for($user)
            ->for($copy)
            ->create($attributes);
    }
}
