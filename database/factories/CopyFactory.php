<?php

namespace Database\Factories;

use App\Src\DataAccess\Enums\Copy\CopyStatus;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Copy>
 */
class CopyFactory extends Factory
{
    protected $model = Copy::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'barcode' => fake()->unique()->ean13(),
            'status' => CopyStatus::Available->value,
        ];
    }

    public function loaned(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CopyStatus::Loaned->value,
        ]);
    }
}
