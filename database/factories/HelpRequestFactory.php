<?php

namespace Database\Factories;

use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class HelpRequestFactory extends Factory
{
    protected $model = HelpRequest::class;

    public function definition(): array
    {
        return [
            'requester_id' => User::factory()->requester(),
            'title' => fake()->randomElement(['区役所の手続き同行', '病院予約のサポート', '賃貸契約の確認']),
            'description' => fake()->paragraph(3),
            'location' => fake()->randomElement(['Tokyo', 'Osaka', 'Yokohama', 'Nagoya']),
            'preferred_datetime' => fake()->dateTimeBetween('+1 day', '+1 month'),
            'reward' => fake()->numberBetween(1000, 10000),
            'language' => fake()->randomElement(['English', 'Vietnamese', 'Chinese', 'Japanese']),
            'status' => HelpRequest::STATUS_OPEN,
        ];
    }
}
