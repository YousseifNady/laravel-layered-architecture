<?php

namespace Database\Factories;

use App\Src\DataAccess\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    protected $model = Book::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(),
            'author' => fake()->name(),
            'isbn' => fake()->unique()->isbn13(),
            'daily_fine_rate' => fake()->numberBetween(100, 1000),
            'price' => fake()->numberBetween(1000, 50000),
        ];
    }
}
