<?php

namespace Database\Factories;

use App\Models\HelpRequest;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MessageFactory extends Factory
{
    protected $model = Message::class;

    public function definition(): array
    {
        return [
            'help_request_id' => HelpRequest::factory(),
            'application_id' => null,
            'sender_id' => User::factory(),
            'body' => fake()->paragraph(),
        ];
    }
}
