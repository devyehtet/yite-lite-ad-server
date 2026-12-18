<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_check_is_up(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_home_shows_the_yitelite_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('YiteLite', false)
            ->assertSee('မြန်မာကီးဘုတ်', false)
            ->assertSee('nonce="', false)
            ->assertSee('/privacy', false)
            ->assertDontSee('https://yitelite.net/privacy', false);
    }
}
