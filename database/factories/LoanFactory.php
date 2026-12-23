<?php

namespace Database\Factories;

use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    protected $model = Loan::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $borrowedAt = now();

        return [
            'user_id' => User::factory(),
            'copy_id' => Copy::factory(),
            'borrowed_at' => $borrowedAt,
            'due_at' => $borrowedAt->copy()->addDays(14),
            'returned_at' => null,
            'renewals_count' => 0,
        ];
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes) => [
            'returned_at' => now(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'borrowed_at' => now()->subDays(15),
            'due_at' => now()->subDay(),
            'returned_at' => null,
        ]);
    }
}
