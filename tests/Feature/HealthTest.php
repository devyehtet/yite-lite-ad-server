<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_check_is_up(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_home_sends_people_to_the_admin(): void
    {
        $this->get('/')->assertRedirect('/admin');
    }
}
