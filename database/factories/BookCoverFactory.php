<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookCover;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCover>
 */
class BookCoverFactory extends Factory
{
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'cover_type' => BookCover::COVER_PAPERBACK,
            'price' => fake()->numberBetween(50000, 500000),
            'stock' => fake()->numberBetween(10, 100),
        ];
    }

    public function paperback(): static
    {
        return $this->state(fn (array $attributes): array => [
            'cover_type' => BookCover::COVER_PAPERBACK,
        ]);
    }

    public function hardcover(): static
    {
        return $this->state(fn (array $attributes): array => [
            'cover_type' => BookCover::COVER_HARDCOVER,
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock' => 0,
        ]);
    }

    public function lowStock(int $stock = 3): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock' => $stock,
        ]);
    }
}
