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
            ->assertDontSee('https://yitelite.net/privacy', false)
            ->assertSee('id="contact"', false)
            ->assertSee('/logo/navlogo.png', false)
            ->assertSee('/logo/fav.jpg', false);
    }

    public function test_thank_you_page_is_public(): void
    {
        $this->get('/thank-you')
            ->assertOk()
            ->assertSee('ကျေးဇူးတင်ပါတယ်', false)
            ->assertSee('nonce="', false)
            ->assertSee('href="/"', false)
            ->assertDontSee('https://yitelite.net/', false)
            ->assertSee('/logo/fav.jpg', false);
    }
}
