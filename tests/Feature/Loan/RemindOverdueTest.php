<?php

namespace Tests\Feature\Loan;

use App\Src\Business\Mail\Loan\OverdueLoanReminder;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RemindOverdueTest extends TestCase
{
    use RefreshDatabase;

    public function test_console_command_queues_reminders_only_for_overdue_loans(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00'));
        $book = Book::factory()->create();

        foreach ([
            now()->subDay(),
            now()->subDay(),
            now(),
        ] as $dueAt) {
            $user = User::factory()->create();
            $copy = Copy::factory()->for($book)->create();
            Loan::factory()
                ->for($user)
                ->for($copy)
                ->create(['due_at' => $dueAt]);
        }
        Mail::fake();

        $this->artisan('library:remind-overdue')->assertSuccessful();

        Mail::assertQueuedCount(2);
        Mail::assertQueued(OverdueLoanReminder::class);
    }
}
