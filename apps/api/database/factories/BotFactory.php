<?php

namespace Database\Factories;

use App\Models\Bot;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Bot>
 */
class BotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->words(2, true).' bot',
            'public_key' => 'pk_'.Str::lower(Str::random(32)),
            'settings' => Bot::defaultSettings(),
            'allowed_domains' => ['localhost', '127.0.0.1'],
            'embedding_model' => 'fake-embedding',
            'embedding_dim' => (int) config('ai.embedding_dim', 32),
        ];
    }
}
