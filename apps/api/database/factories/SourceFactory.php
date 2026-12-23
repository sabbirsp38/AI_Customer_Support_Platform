<?php

namespace Database\Factories;

use App\Models\Bot;
use App\Models\Organization;
use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Source>
 */
class SourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'bot_id' => Bot::factory(),
            'type' => 'faq',
            'name' => fake()->sentence(3),
            'uri' => null,
            'status' => 'queued',
            'metadata' => ['question' => fake()->sentence(), 'answer' => fake()->paragraph()],
        ];
    }
}
