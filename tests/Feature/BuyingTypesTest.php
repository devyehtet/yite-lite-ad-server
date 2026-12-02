<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\AdClick;
use App\Models\AdStat;
use App\Support\AdminAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyingTypesTest extends TestCase
{
    use RefreshDatabase;

    private const CID = '3f2b8c1e-5d4a-4b6f-9e8d-7c6b5a4f3e2d';

    private function owner(): static
    {
        return $this->withSession([AdminAuth::KEY => AdminAuth::session()]);
    }

    private function ad(array $attrs = []): Ad
    {
        return Ad::create($attrs + ['advertiser' => 'Acme', 'title' => 'T', 'url' => 'https://example.com', 'cta' => 'Open']);
    }

    private function cost(Ad $ad): int
    {
        return (int) AdStat::where('ad_id', $ad->id)->sum('cost');
    }

    public function test_cpm_charges_for_views_only(): void
    {
        $ad = $this->ad(['buying_type' => 'cpm', 'rate' => 5000]);
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'impression'])->assertOk();
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'impression'])->assertOk();
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click'])->assertOk();

        $this->assertSame(10000, $this->cost($ad));
    }

    public function test_cpc_charges_for_clicks_only(): void
    {
        $ad = $this->ad(['buying_type' => 'cpc', 'rate' => 150]);
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'impression']);
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click']);

        $this->assertSame(150000, $this->cost($ad));
    }

    public function test_a_lead_counts_once_per_click_and_charges_cpl(): void
    {
        $ad = $this->ad(['buying_type' => 'cpl', 'rate' => 3000]);
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click', 'cid' => self::CID])->assertOk();
        $this->assertSame(0, $this->cost($ad));

        $this->get('/api/v1/lead?cid='.self::CID)->assertOk()->assertHeader('Content-Type', 'image/gif');
        $this->getJson('/api/v1/lead?cid='.self::CID)->assertJson(['counted' => false]);

        $this->assertSame(1, (int) AdStat::where('ad_id', $ad->id)->where('event', 'lead')->sum('count'));
        $this->assertSame(3000000, $this->cost($ad));
    }

    public function test_unknown_bad_or_old_click_ids_are_not_counted(): void
    {
        $ad = $this->ad(['buying_type' => 'cpl', 'rate' => 3000]);
        $this->getJson('/api/v1/lead?cid=not-a-uuid')->assertJson(['counted' => false]);
        $this->getJson('/api/v1/lead?cid='.self::CID)->assertJson(['counted' => false]);

        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click', 'cid' => self::CID]);
        $this->travel(31)->days();
        $this->getJson('/api/v1/lead?cid='.self::CID)->assertJson(['counted' => false]);
        $this->assertSame(0, AdStat::where('event', 'lead')->count());
    }

    public function test_the_same_click_id_is_stored_once(): void
    {
        $ad = $this->ad();
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click', 'cid' => self::CID])->assertOk();
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click', 'cid' => self::CID])->assertOk();
        $this->assertSame(1, AdClick::count());
    }

    public function test_spending_the_budget_stops_the_ad(): void
    {
        $ad = $this->ad(['buying_type' => 'cpc', 'rate' => 500, 'budget' => 1000]);
        $this->getJson('/api/v1/ads')->assertJsonCount(1, 'ads');
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click']);
        $this->getJson('/api/v1/ads')->assertJsonCount(1, 'ads');
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click']);
        $this->getJson('/api/v1/ads')->assertJsonCount(0, 'ads');
    }

    public function test_paid_buying_types_need_a_rate(): void
    {
        $form = ['advertiser' => 'Acme', 'title' => 'T', 'cta' => 'Go', 'url' => 'https://example.com', 'color' => '#123456', 'weight' => 10, 'active' => 1];
        $this->owner()->post('/admin/ads', $form + ['buying_type' => 'cpl'])->assertSessionHasErrors('rate');
        $this->owner()->post('/admin/ads', $form + ['buying_type' => 'fixed', 'rate' => 99])->assertRedirect('/admin/ads');
        $this->assertNull(Ad::first()->rate);
        $this->owner()->post('/admin/ads', ['title' => 'Paid', 'buying_type' => 'cpl', 'rate' => 2500, 'budget' => 100000] + $form)->assertSessionHasNoErrors()->assertRedirect('/admin/ads');
        $this->assertSame('cpl', Ad::firstWhere('title', 'Paid')->buying_type);
    }

    public function test_dashboard_report_and_csv_show_leads_and_spend(): void
    {
        $ad = $this->ad(['buying_type' => 'cpl', 'rate' => 2000]);
        $ad->update(['client_id' => \App\Models\Client::named('Acme')->id]);
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'impression']);
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click', 'cid' => self::CID]);
        $this->get('/api/v1/lead?cid='.self::CID);

        $this->owner()->get('/admin/ads')->assertOk()->assertSee('Leads')->assertSee('2,000 MMK');
        $this->owner()->get("/admin/ads/{$ad->id}")->assertOk()->assertSee('ytlLead')->assertSee('CPL · 2,000 MMK per lead');
        $this->owner()->get('/admin/clients')->assertOk()->assertSee('2,000 MMK');

        $csv = $this->owner()->get('/admin/reports/export?month='.now()->format('Y-m'))->streamedContent();
        $this->assertStringContainsString('Spend (MMK)', $csv);
        $this->assertMatchesRegularExpression('/Total,,,,,,1,1,100\.00,1,100\.00,2000\.00/', $csv);
    }

    public function test_old_click_ids_are_pruned(): void
    {
        $ad = $this->ad();
        $this->postJson('/api/v1/events', ['ad_id' => $ad->id, 'event' => 'click', 'cid' => self::CID]);
        $this->travel(91)->days();
        $this->artisan('ads:prune-clicks')->assertSuccessful();
        $this->assertSame(0, AdClick::count());
    }
}
