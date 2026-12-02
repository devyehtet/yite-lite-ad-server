<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\AdStat;
use App\Models\Client;
use App\Models\User;
use App\Support\AdminAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdsV12Test extends TestCase
{
    use RefreshDatabase;

    private function owner(): static
    {
        return $this->withSession([AdminAuth::KEY => AdminAuth::session()]);
    }

    private function form(array $attrs = []): array
    {
        return $attrs + ['advertiser' => 'Acme', 'title' => 'T', 'cta' => 'Go', 'url' => 'https://example.com/a?x=1#top', 'color' => '#123456', 'weight' => 10, 'active' => 1, 'utm' => 1];
    }

    private function ad(array $attrs = []): Ad
    {
        return Ad::create($attrs + ['advertiser' => 'Acme', 'title' => 'T', 'url' => 'https://example.com', 'cta' => 'Open']);
    }

    public function test_privacy_page_is_public_and_promises_no_typed_text(): void
    {
        config(['app.support_email' => 'help@example.com']);
        $this->get('/privacy')->assertOk()->assertSee('never sends what you type')->assertSee('help@example.com');
    }

    public function test_staff_log_in_with_email_and_cannot_manage_staff(): void
    {
        User::create(['name' => 'Ko Win', 'email' => 'win@example.com', 'password' => 'a-long-password', 'role' => 'staff']);

        $this->post('/admin/login', ['email' => 'win@example.com', 'password' => 'wrong-password'])->assertSessionHasErrors('password');
        $this->post('/admin/login', ['email' => 'WIN@example.com ', 'password' => 'a-long-password'])->assertRedirect('/admin/ads');
        $this->get('/admin/ads')->assertOk()->assertSee('Ko Win')->assertDontSee('/admin/users"', false);
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_removed_staff_and_changed_passwords_end_sessions(): void
    {
        $user = User::create(['name' => 'Ma KZ', 'email' => 'kz@example.com', 'password' => 'a-long-password', 'role' => 'staff']);
        $session = AdminAuth::session($user);
        $this->withSession([AdminAuth::KEY => $session])->get('/admin/ads')->assertOk();

        $user->update(['password' => 'another-long-password']);
        $this->withSession([AdminAuth::KEY => $session])->get('/admin/ads')->assertRedirect('/admin/login');

        $user->update(['active' => false]);
        $this->withSession([AdminAuth::KEY => AdminAuth::session($user->fresh())])->get('/admin/ads')->assertRedirect('/admin/login');
        $this->post('/admin/login', ['email' => 'kz@example.com', 'password' => 'another-long-password'])->assertSessionHasErrors('password');
    }

    public function test_owner_adds_and_removes_staff(): void
    {
        $this->owner()->post('/admin/users', ['name' => 'Ko Win', 'email' => 'Win@Example.com', 'password' => 'short', 'role' => 'staff'])->assertSessionHasErrors('password');
        $this->owner()->post('/admin/users', ['name' => 'Ko Win', 'email' => 'Win@Example.com', 'password' => 'a-long-password', 'role' => 'staff'])->assertRedirect();
        $user = User::firstWhere('email', 'win@example.com');
        $this->assertTrue($user->active);

        $this->owner()->get('/admin/users')->assertOk()->assertSee('win@example.com');
        $this->owner()->put("/admin/users/{$user->id}", ['active' => 0])->assertRedirect();
        $this->assertFalse($user->fresh()->active);
    }

    public function test_ad_form_shows_the_new_options(): void
    {
        Client::named('Acme');
        $this->owner()->get('/admin/ads/create')->assertOk()
            ->assertSee('Sponsored theme')->assertSee('name="daily_cap"', false)->assertSee('<option value="Acme">', false);
    }

    public function test_saving_an_ad_links_it_to_a_client(): void
    {
        $this->owner()->post('/admin/ads', $this->form())->assertRedirect('/admin/ads');
        $this->owner()->post('/admin/ads', $this->form(['title' => 'Second', 'advertiser' => ' Acme ']))->assertRedirect('/admin/ads');

        $this->assertSame(1, Client::count());
        $this->assertSame(2, Client::first()->ads()->count());
    }

    public function test_monthly_csv_counts_views_and_clicks_per_client(): void
    {
        $this->owner()->post('/admin/ads', $this->form(['title' => '=HYPERLINK("x")']));
        $ad = Ad::first();
        AdStat::bump($ad->id, 'impression', '', '');
        AdStat::bump($ad->id, 'impression', '', '');
        AdStat::bump($ad->id, 'click', '', '');

        $csv = $this->owner()->get('/admin/reports/export?month='.now()->format('Y-m').'&client='.$ad->client_id)
            ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->streamedContent();

        $this->assertStringContainsString('Acme', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertMatchesRegularExpression('/Total,,,,,,2,1,50\.00,0,0\.00,0\.00/', $csv);
        $this->owner()->get('/admin/clients')->assertOk()->assertSee('Acme');
    }

    public function test_feed_adds_utm_tags_unless_turned_off(): void
    {
        $this->owner()->post('/admin/ads', $this->form());
        $url = $this->getJson('/api/v1/ads')->json('ads.0.url');
        $this->assertSame('https://example.com/a?x=1&utm_source=yitelite&utm_medium=keyboard&utm_campaign=ad'.Ad::first()->id.'#top', $url);

        Ad::first()->update(['utm' => false]);
        $this->assertSame('https://example.com/a?x=1#top', $this->getJson('/api/v1/ads')->json('ads.0.url'));
    }

    public function test_daily_cap_is_sent_and_total_cap_stops_the_ad(): void
    {
        $ad = $this->ad(['daily_cap' => 3, 'max_impressions' => 100]);
        $this->getJson('/api/v1/ads')->assertJsonPath('ads.0.daily_cap', 3);

        AdStat::bump($ad->id, 'impression', '', '');
        DB()->table('ad_stats')->update(['count' => 100]);
        $this->getJson('/api/v1/ads')->assertJsonCount(0, 'ads');
    }

    public function test_sponsored_themes_come_separately_from_bar_ads(): void
    {
        $this->owner()->post('/admin/ads', $this->form(['format' => 'theme', 'title' => 'Acme Red']))->assertSessionHasErrors('theme_bg_top');
        $this->owner()->post('/admin/ads', $this->form([
            'format' => 'theme', 'title' => 'Acme Red',
            'theme_bg_top' => '#ffeeee', 'theme_bg_bottom' => '#ff8888', 'theme_key' => '#ffffff', 'theme_key_text' => '#330000', 'theme_accent' => '#cc0000',
        ]))->assertRedirect('/admin/ads');
        $this->owner()->post('/admin/ads', $this->form(['title' => 'Bar ad']));

        $json = $this->getJson('/api/v1/ads')->assertJsonCount(1, 'ads')->assertJsonCount(1, 'themes')->json();
        $this->assertSame('Bar ad', $json['ads'][0]['title']);
        $this->assertSame('theme', $json['themes'][0]['format']);
        $this->assertSame('#FFEEEE', $json['themes'][0]['theme']['bg_top']);
        $this->assertStringContainsString('utm_medium=keyboard_theme', $json['themes'][0]['url']);
    }
}

function DB()
{
    return \Illuminate\Support\Facades\DB::getFacadeRoot();
}
