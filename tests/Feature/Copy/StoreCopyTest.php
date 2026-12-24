<?php

namespace Tests\Feature\Copy;

use App\Src\DataAccess\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_librarian_can_create_a_copy(): void
    {
        $this->authenticateAsLibrarian();
        $book = Book::factory()->create();

        $response = $this->postJson('/api/v1/copies', [
            'book_id' => $book->id,
            'barcode' => 'COPY-001',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('copies', [
            'book_id' => $book->id,
            'barcode' => 'COPY-001',
        ]);
    }

    public function test_returns_403_when_a_member_tries_to_create_a_copy(): void
    {
        $this->authenticateAsMember();
        $book = Book::factory()->create();

        $this->postJson('/api/v1/copies', [
            'book_id' => $book->id,
            'barcode' => 'COPY-001',
        ])->assertForbidden();

        $this->assertDatabaseCount('copies', 0);
    }
}
