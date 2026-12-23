<?php

namespace Tests\Feature\Loan;

use App\Src\Business\Events\Loan\BookReturned;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ReturnCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_librarian_can_return_any_members_loan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 09:00:00'));
        $this->authenticateAsLibrarian();
        $loan = $this->createLoan(User::factory()->create());
        Event::fake([BookReturned::class]);

        $response = $this->postJson("/api/v1/loans/{$loan->id}/return");

        $response->assertOk();
        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'returned_at' => '2026-12-23 09:00:00',
        ]);
        Event::assertDispatched(BookReturned::class);
    }

    public function test_returns_403_when_a_member_tries_to_return_a_loan(): void
    {
        $this->authenticateAsMember();
        $loan = $this->createLoan(User::factory()->create());

        $this->postJson("/api/v1/loans/{$loan->id}/return")->assertForbidden();

        $this->assertNull($loan->fresh()->returned_at);
    }

    private function createLoan(User $owner): Loan
    {
        $book = Book::factory()->create();
        $copy = Copy::factory()->for($book)->create();

        return Loan::factory()
            ->for($owner)
            ->for($copy)
            ->create([
                'due_at' => now()->addDay(),
            ]);
    }
}
