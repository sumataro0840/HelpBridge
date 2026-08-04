<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ApplicationFactory extends Factory
{
    protected $model = Application::class;

    public function definition(): array
    {
        return [
            'help_request_id' => HelpRequest::factory(),
            'helper_id' => User::factory()->helper(),
            'comment' => fake()->paragraph(),
            'status' => Application::STATUS_PENDING,
        ];
    }
}
