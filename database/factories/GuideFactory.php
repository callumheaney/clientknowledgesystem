<?php

namespace Database\Factories;

use App\Models\Collection;
use App\Models\Guide;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guide>
 */
class GuideFactory extends Factory
{
    public function definition(): array
    {
        return [
            'collection_id' => Collection::factory(),
            'title' => fake()->unique()->sentence(4),
            'description' => fake()->sentence(),
            'content' => "## Overview\n\n".fake()->paragraph()."\n\n## Steps\n\n1. ".fake()->sentence()."\n2. ".fake()->sentence(),
            'status' => Guide::STATUS_PUBLISHED,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => Guide::STATUS_DRAFT]);
    }
}
