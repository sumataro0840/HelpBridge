<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\Tweet;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $requester = User::factory()->requester()->create([
            'name' => 'Test User',
            'uid' => 'test_user',
            'email' => 'test@example.com',
            'languages' => '英語, 日本語',
        ]);

        $helper = User::factory()->helper()->create([
            'name' => 'Helper User',
            'uid' => 'helper_user',
            'email' => 'helper@example.com',
            'languages' => '日本語, 英語',
        ]);

        HelpRequest::factory()
            ->count(10)
            ->for($requester, 'requester')
            ->create();

        $matchedRequest = HelpRequest::factory()
            ->for($requester, 'requester')
            ->create(['status' => HelpRequest::STATUS_MATCHED]);

        $application = Application::factory()
            ->for($matchedRequest)
            ->for($helper, 'helper')
            ->create(['status' => Application::STATUS_ACCEPTED]);

        $matchedRequest->update(['matched_application_id' => $application->id]);

        Tweet::factory()
            ->count(6)
            ->recycle([$requester, $helper])
            ->create();
    }
}
