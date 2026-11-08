<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->sentence(3);

        return [
            'category_id' => Category::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1000, 9999),
            'author' => fake()->name(),
            'publisher' => fake()->company(),
            'isbn' => fake()->unique()->numerify('978##########'),
            'publish_year' => fake()->numberBetween(2000, 2024),
            'pages' => fake()->numberBetween(100, 1000),
            'price' => fake()->numberBetween(50000, 500000), 
            'stock' => fake()->numberBetween(10, 100),
            'description' => fake()->paragraph(),
            'image' => 'books/sample.jpg',
            'cover_type' => fake()->randomElement(['paperback', 'hardcover']),
            'is_active' => true,
        ];
    }
}
