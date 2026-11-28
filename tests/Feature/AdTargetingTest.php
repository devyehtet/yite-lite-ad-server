<?php

namespace Tests\Feature;

use App\Models\Ad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdTargetingTest extends TestCase
{
    use RefreshDatabase;

    private function ad(array $attrs = []): Ad
    {
        return Ad::create($attrs + ['advertiser' => 'Demo', 'title' => 'T', 'url' => 'https://example.com', 'cta' => 'Open']);
    }

    private function ids(string $query): array
    {
        return collect($this->getJson('/api/v1/ads'.$query)->assertOk()->json('ads'))->pluck('id')->sort()->values()->all();
    }

    public function test_people_who_share_nothing_only_get_untargeted_ads(): void
    {
        $open = $this->ad();
        $this->ad(['genders' => ['female']]);
        $this->ad(['interests' => ['food']]);

        $this->assertSame([$open->id], $this->ids(''));
    }

    public function test_gender_age_and_interest_rules_must_all_match(): void
    {
        $open = $this->ad();
        $beauty = $this->ad(['genders' => ['female'], 'ages' => ['18-24', '25-34'], 'interests' => ['beauty', 'fashion']]);
        $sports = $this->ad(['genders' => ['male'], 'interests' => ['sports']]);

        $this->assertSame([$open->id, $beauty->id], $this->ids('?g=female&age=25-34&i=fashion,food'));
        $this->assertSame([$open->id], $this->ids('?g=female&age=35-44&i=fashion'));
        $this->assertSame([$open->id], $this->ids('?g=female&age=25-34&i=food'));
        $this->assertSame([$open->id, $sports->id], $this->ids('?g=male&i=sports'));
    }

    public function test_country_and_language_rules(): void
    {
        $th = $this->ad(['countries' => ['th', 'my']]);
        $my = $this->ad(['languages' => ['my']]);

        $this->assertSame([$th->id, $my->id], $this->ids('?country=th&lang=my'));
        $this->assertSame([], $this->ids('?country=jp&lang=en'));
    }

    public function test_paused_and_expired_ads_are_not_served(): void
    {
        $this->ad(['active' => false]);
        $this->ad(['ends_at' => now()->subDay()]);
        $this->ad(['starts_at' => now()->addDay()]);
        $live = $this->ad();

        $this->assertSame([$live->id], $this->ids(''));
    }

    public function test_unknown_values_are_ignored(): void
    {
        $female = $this->ad(['genders' => ['female']]);
        $this->assertSame([], $this->ids('?g=robot&age=12'));
        $this->assertSame([$female->id], $this->ids('?g=female&age=12'));
    }

    public function test_events_are_counted_per_day_and_segment(): void
    {
        $ad = $this->ad();
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'impression', 'g' => 'female', 'age' => '25-34'])->assertOk();
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'impression', 'g' => 'female', 'age' => '25-34'])->assertOk();
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click'])->assertOk();
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'hack'])->assertStatus(422);

        $this->assertDatabaseHas('ad_stats', ['ad_id' => $ad->id, 'event' => 'impression', 'gender' => 'female', 'age' => '25-34', 'count' => 2]);
        $this->assertDatabaseHas('ad_stats', ['ad_id' => $ad->id, 'event' => 'click', 'gender' => '', 'age' => '', 'count' => 1]);
    }

    public function test_admin_pages_need_the_password(): void
    {
        config(['app.admin_password' => 'secret123']);
        $this->get('/admin/ads')->assertRedirect('/admin/login');
        $this->post('/admin/login', ['password' => 'nope'])->assertSessionHasErrors('password');
        $this->post('/admin/login', ['password' => 'secret123'])->assertRedirect('/admin/ads');
        $this->get('/admin/ads')->assertOk()->assertSee('New ad');
    }

    public function test_uploaded_images_go_to_the_ads_disk_and_into_the_feed(): void
    {
        config(['filesystems.ads_disk' => 's3']);
        \Illuminate\Support\Facades\Storage::fake('s3');

        $this->withSession(['yitelite_admin' => \App\Support\AdminAuth::session()])->post('/admin/ads', [
            'advertiser' => 'Demo', 'title' => 'Pic', 'cta' => 'Go', 'url' => 'https://example.com',
            'color' => '#123456', 'weight' => 10, 'active' => 1,
            'image' => \Illuminate\Http\UploadedFile::fake()->image('ad.png', 200, 200),
        ])->assertRedirect('/admin/ads');

        $ad = Ad::firstWhere('title', 'Pic');
        \Illuminate\Support\Facades\Storage::disk('s3')->assertExists($ad->image_path);
        $this->assertStringContainsString($ad->image_path, $this->getJson('/api/v1/ads')->json('ads.0.image'));
    }

    public function test_admin_can_create_a_targeted_ad(): void
    {
        $this->withSession(['yitelite_admin' => \App\Support\AdminAuth::session()])->post('/admin/ads', [
            'advertiser' => 'Demo', 'title' => 'Hello', 'cta' => 'Go', 'url' => 'https://example.com',
            'color' => '#123456', 'weight' => 10, 'active' => 1,
            'genders' => ['female'], 'ages' => ['18-24'], 'interests' => ['music', 'games'],
        ])->assertRedirect('/admin/ads');

        $ad = Ad::firstWhere('title', 'Hello');
        $this->assertSame(['female'], $ad->genders);
        $this->assertSame(['music', 'games'], $ad->interests);
        $this->assertNull($ad->countries);
    }
}
