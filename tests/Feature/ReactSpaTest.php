<?php

namespace Tests\Feature;

use Tests\TestCase;

class ReactSpaTest extends TestCase
{
    public function test_root_redirects_to_react_application(): void
    {
        $this->get('/')->assertRedirect('/app');
    }

    public function test_react_application_shell_is_available_to_guests_and_deep_links(): void
    {
        $this->withoutVite();

        $this->get('/app')
            ->assertOk()
            ->assertSee('id="root"', false)
            ->assertSee('window.__HELPBRIDGE__', false);

        $this->get('/app/requests/123/edit')
            ->assertOk()
            ->assertSee('id="root"', false);
    }
}
