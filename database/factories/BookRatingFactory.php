<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookRating;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookRating>
 */
class BookRatingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'user_id' => User::factory(),
            'rating' => fake()->numberBetween(BookRating::MIN_RATING, BookRating::MAX_RATING),
            'comment' => fake()->optional()->sentence(),
        ];
    }
}
