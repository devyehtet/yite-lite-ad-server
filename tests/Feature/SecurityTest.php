<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Support\AdminAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function ad(array $attrs = []): Ad
    {
        return Ad::create($attrs + ['advertiser' => 'Demo', 'title' => 'T', 'url' => 'https://example.com', 'cta' => 'Open']);
    }

    private function form(array $attrs = []): array
    {
        return $attrs + ['advertiser' => 'Demo', 'title' => 'T', 'cta' => 'Go', 'url' => 'https://example.com', 'color' => '#123456', 'weight' => 10];
    }

    public function test_login_limit_holds_when_the_forwarded_address_changes(): void
    {
        config(['app.admin_password' => 'secret123']);
        for ($n = 1; $n <= 5; $n++) {
            $this->withHeaders(['X-Forwarded-For' => "10.0.0.$n"])->post('/admin/login', ['password' => 'nope'])->assertRedirect();
        }
        $this->withHeaders(['X-Forwarded-For' => '10.0.0.99'])->post('/admin/login', ['password' => 'secret123'])->assertStatus(429);
    }

    public function test_a_forged_host_does_not_bypass_the_login_limit(): void
    {
        config(['app.admin_password' => 'secret123']);
        for ($n = 1; $n <= 6; $n++) {
            $last = $this->withHeaders(['Host' => 'x.on-forge.com', 'X-Forwarded-For' => "10.0.1.$n"])
                ->post('http://x.on-forge.com/admin/login', ['password' => 'nope']);
        }
        $last->assertStatus(429);
    }

    public function test_production_needs_a_hashed_password(): void
    {
        config(['app.admin_password' => 'secret123', 'app.admin_password_hash' => '']);
        $this->app['env'] = 'production';
        $this->assertFalse(AdminAuth::check('secret123'));

        config(['app.admin_password_hash' => Hash::make('a long password')]);
        $this->assertTrue(AdminAuth::check('a long password'));
        $this->assertFalse(AdminAuth::check('secret123'));
        $this->app['env'] = 'testing';
    }

    public function test_changing_the_password_ends_old_sessions(): void
    {
        config(['app.admin_password' => 'first']);
        $session = AdminAuth::session();
        $this->withSession(['yitelite_admin' => $session])->get('/admin/ads')->assertOk();
        config(['app.admin_password' => 'second']);
        $this->withSession(['yitelite_admin' => $session])->get('/admin/ads')->assertRedirect('/admin/login');
    }

    public function test_sessions_expire_and_forged_ones_fail(): void
    {
        $session = AdminAuth::session();
        $this->travel(13)->hours();
        $this->withSession(['yitelite_admin' => $session])->get('/admin/ads')->assertRedirect('/admin/login');
        $this->withSession(['yitelite_admin' => true])->get('/admin/ads')->assertRedirect('/admin/login');
    }

    public function test_every_admin_route_needs_a_login(): void
    {
        $ad = $this->ad();
        $this->get('/admin/ads/create')->assertRedirect('/admin/login');
        $this->get("/admin/ads/{$ad->id}")->assertRedirect('/admin/login');
        $this->post('/admin/ads', $this->form())->assertRedirect('/admin/login');
        $this->put("/admin/ads/{$ad->id}", $this->form())->assertRedirect('/admin/login');
        $this->patch("/admin/ads/{$ad->id}/toggle")->assertRedirect('/admin/login');
        $this->delete("/admin/ads/{$ad->id}")->assertRedirect('/admin/login');
        $this->get('/admin/settings')->assertRedirect('/admin/login');
        $this->assertDatabaseCount('ads', 1);
    }

    public function test_array_input_does_not_break_the_api(): void
    {
        $this->getJson('/api/v1/ads?i[]=x&g[]=y&hour[]=1&country[]=th')->assertOk();
        $this->postJson('/api/v1/events', ['ad_id' => ['x'], 'event' => 'click'])->assertStatus(422);
        $this->post('/admin/login', ['password' => ['x']])->assertSessionHasErrors('password');
    }

    public function test_events_for_paused_or_missing_ads_are_refused(): void
    {
        $ad = $this->ad(['active' => false]);
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click'])->assertNotFound();
        $this->postJson('/api/v1/events', ['ad_id' => 9999, 'event' => 'click'])->assertNotFound();
        $this->assertDatabaseCount('ad_stats', 0);
    }

    public function test_clicks_are_limited_per_ad(): void
    {
        $ad = $this->ad();
        for ($n = 0; $n < 20; $n++) {
            $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click'])->assertOk();
        }
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click'])->assertStatus(429);
    }

    public function test_country_header_is_ignored_without_a_trusted_proxy(): void
    {
        $this->ad(['countries' => ['th']]);
        $this->withHeaders(['CF-IPCountry' => 'TH'])->getJson('/api/v1/ads')->assertOk()->assertJsonCount(0, 'ads');
    }

    public function test_unsafe_links_and_files_are_refused(): void
    {
        $this->withSession(['yitelite_admin' => AdminAuth::session()]);
        foreach (['javascript:alert(1)', 'http://example.com', 'intent://x'] as $url) {
            $this->post('/admin/ads', $this->form(['url' => $url]))->assertSessionHasErrors('url');
        }
        $this->post('/admin/ads', $this->form(['color' => 'red;background:url(x)']))->assertSessionHasErrors('color');
        $this->post('/admin/ads', $this->form(['image' => UploadedFile::fake()->create('x.svg', 1, 'image/svg+xml')]))->assertSessionHasErrors('image');
        $this->post('/admin/ads', $this->form(['image' => UploadedFile::fake()->create('x.php', 1, 'image/png')]))->assertSessionHasErrors('image');
        $this->assertDatabaseCount('ads', 0);
    }

    public function test_ad_text_is_escaped(): void
    {
        $this->ad(['title' => '<script>alert(1)</script>']);
        $this->withSession(['yitelite_admin' => AdminAuth::session()])->get('/admin/ads')
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_pages_send_security_headers(): void
    {
        $response = $this->get('/admin/login')->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
