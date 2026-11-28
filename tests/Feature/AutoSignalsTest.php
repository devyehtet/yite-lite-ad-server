<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\AdStat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AutoSignalsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        TrustProxies::at('*');
    }

    private function ad(array $attrs = []): Ad
    {
        return Ad::create($attrs + ['advertiser' => 'Demo', 'title' => 'T', 'url' => 'https://example.com', 'cta' => 'Open']);
    }

    private function feed(string $query = '', array $headers = []): array
    {
        return $this->withHeaders($headers)->getJson('/api/v1/ads'.$query)->assertOk()->json();
    }

    public function test_country_comes_from_the_network_when_the_app_sends_none(): void
    {
        $th = $this->ad(['countries' => ['th']]);
        $this->ad(['countries' => ['jp']]);

        $feed = $this->feed('', ['CF-IPCountry' => 'TH']);
        $this->assertSame('th', $feed['country']);
        $this->assertSame([$th->id], array_column($feed['ads'], 'id'));
    }

    public function test_the_apps_country_wins_over_the_network(): void
    {
        $my = $this->ad(['countries' => ['my']]);
        $this->assertSame([$my->id], array_column($this->feed('?country=my', ['CF-IPCountry' => 'TH'])['ads'], 'id'));
    }

    public function test_time_of_day_targeting(): void
    {
        $lunch = $this->ad(['dayparts' => ['lunch']]);
        $this->ad(['dayparts' => ['night']]);

        $this->assertSame([$lunch->id], array_column($this->feed('?hour=12')['ads'], 'id'));
        $this->assertSame([], array_column($this->feed('?hour=8')['ads'], 'id'));
        $this->assertSame([], array_column($this->feed('')['ads'], 'id'));
    }

    public function test_automatic_interests_reach_interest_ads_without_gender_or_age(): void
    {
        $remit = $this->ad(['interests' => ['remittance'], 'countries' => ['th']]);
        $this->assertSame([$remit->id], array_column($this->feed('?i=remittance,jobs', ['CF-IPCountry' => 'TH'])['ads'], 'id'));
    }

    public function test_ads_people_click_get_more_weight(): void
    {
        $good = $this->ad(['weight' => 10]);
        $bad = $this->ad(['weight' => 10]);
        $day = now()->toDateString();
        DB::table('ad_stats')->insert([
            ['ad_id' => $good->id, 'day' => $day, 'event' => 'impression', 'gender' => '', 'age' => '', 'country' => 'th', 'count' => 2000],
            ['ad_id' => $good->id, 'day' => $day, 'event' => 'click', 'gender' => '', 'age' => '', 'country' => 'th', 'count' => 120],
            ['ad_id' => $bad->id, 'day' => $day, 'event' => 'impression', 'gender' => '', 'age' => '', 'country' => 'th', 'count' => 2000],
            ['ad_id' => $bad->id, 'day' => $day, 'event' => 'click', 'gender' => '', 'age' => '', 'country' => 'th', 'count' => 4],
        ]);

        $weights = collect($this->feed('', ['CF-IPCountry' => 'TH'])['ads'])->pluck('weight', 'id');
        $this->assertGreaterThan(15, $weights[$good->id]);
        $this->assertLessThanOrEqual(5, $weights[$bad->id]);
        $this->assertGreaterThanOrEqual(5, $weights[$bad->id]);
    }

    public function test_new_ads_are_not_judged_too_early(): void
    {
        $new = $this->ad(['weight' => 10]);
        AdStat::bump($new->id, 'impression', '', '', 'th');
        $this->assertEqualsWithDelta(10, collect($this->feed('', ['CF-IPCountry' => 'TH'])['ads'])->firstWhere('id', $new->id)['weight'], 1);
    }

    public function test_events_record_the_country(): void
    {
        $ad = $this->ad();
        $this->withHeaders(['CF-IPCountry' => 'MY'])->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click'])->assertOk();
        $this->assertDatabaseHas('ad_stats', ['ad_id' => $ad->id, 'event' => 'click', 'country' => 'my', 'count' => 1]);
    }
}
