<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'uid' => 'updated_user',
                'email' => 'test@example.com',
                'preferred_locale' => 'en',
                'residence_prefecture' => '東京都',
                'languages' => ['日本語', '英語', '簡体字中国語'],
                'bio' => 'I can help with city office visits.',
                'social_links' => [
                    'x' => 'https://x.com/helpbridge',
                    'instagram' => '',
                    'facebook' => '',
                    'linkedin' => 'https://www.linkedin.com/in/helpbridge',
                ],
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('updated_user', $user->uid);
        $this->assertSame('test@example.com', $user->email);
        $this->assertSame('en', $user->preferred_locale);
        $this->assertSame('東京都', $user->residence_prefecture);
        $this->assertSame('日本語, 英語, 簡体字中国語', $user->languages);
        $this->assertSame([
            'x' => 'https://x.com/helpbridge',
            'linkedin' => 'https://www.linkedin.com/in/helpbridge',
        ], $user->social_links);
        $this->assertNull($user->email_verified_at);
    }

    public function test_profile_update_validates_locale_language_and_social_links(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => 'Test User',
                'uid' => $user->uid,
                'email' => $user->email,
                'preferred_locale' => 'fr',
                'residence_prefecture' => '東京',
                'languages' => ['フランス語'],
                'bio' => '',
                'social_links' => ['x' => 'not-a-url'],
            ])
            ->assertSessionHasErrors(['preferred_locale', 'residence_prefecture', 'languages.0', 'social_links.x'])
            ->assertRedirect('/profile');
    }

    public function test_user_can_switch_locale(): void
    {
        $user = User::factory()->create(['preferred_locale' => 'ja']);

        $this->actingAs($user)
            ->patch(route('locale.update'), ['locale' => 'vi'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('vi', $user->refresh()->preferred_locale);
        $this->assertSame('vi', session('locale'));

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk();

        $this->assertSame('vi', App::getLocale());
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'uid' => $user->uid,
                'email' => $user->email,
                'preferred_locale' => $user->preferred_locale,
                'residence_prefecture' => $user->residence_prefecture,
                'languages' => $user->languageList(),
                'bio' => $user->bio,
                'social_links' => $user->social_links,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
