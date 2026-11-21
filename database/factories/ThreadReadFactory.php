<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\ThreadRead;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ThreadRead>
 */
class ThreadReadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'thread_type' => 'event',
            'thread_id' => Event::factory(),
            'last_read_at' => now(),
        ];
    }
}
