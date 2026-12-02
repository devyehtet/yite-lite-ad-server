<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdStat;
use App\Models\Client;
use App\Support\Metrics;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $month = $this->month($request);
        $totals = $this->totals($month)->groupBy('client_id');

        $clients = Client::withCount('ads')->orderBy('name')->get()->map(function (Client $c) use ($totals) {
            $rows = $totals->get($c->id, collect());
            $c->metrics = new Metrics((int) $rows->sum('impressions'), (int) $rows->sum('clicks'), (int) $rows->sum('leads'), (int) $rows->sum('cost'));

            return $c;
        });

        return view('admin.clients.index', [
            'clients' => $clients,
            'month' => $month,
            'months' => collect(range(0, 11))->map(fn ($n) => now()->startOfMonth()->subMonths($n)->format('Y-m')),
        ]);
    }

    public function update(Request $request, Client $client)
    {
        $client->update($request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:clients,name,'.$client->id],
            'contact' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]));
        $client->ads()->update(['advertiser' => $client->name]);

        return back()->with('status', 'Saved · သိမ်းပြီးပါပြီ');
    }

    public function export(Request $request): StreamedResponse
    {
        $month = $this->month($request);
        $client = $request->filled('client') ? Client::findOrFail((int) $request->input('client')) : null;

        $rows = DB::table('ad_stats')
            ->join('ads', 'ads.id', '=', 'ad_stats.ad_id')
            ->leftJoin('clients', 'clients.id', '=', 'ads.client_id')
            ->whereBetween('ad_stats.day', [$month->toDateString(), $month->endOfMonth()->toDateString()])
            ->when($client, fn ($q) => $q->where('ads.client_id', $client->id))
            ->groupBy('ad_stats.day', 'ads.id', 'ads.title', 'ads.format', 'ads.buying_type', 'clients.name', 'ads.advertiser')
            ->orderBy('clients.name')->orderBy('ads.id')->orderBy('ad_stats.day')
            ->select(
                'ad_stats.day', 'ads.id as ad_id', 'ads.title', 'ads.format', 'ads.buying_type',
                DB::raw('COALESCE(clients.name, ads.advertiser) as client'),
                ...AdStat::sums(),
            )
            ->get();

        $name = 'yitelite-report-'.$month->format('Y-m').($client ? '-'.str($client->name)->slug() : '').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $cur = config('app.currency');
            fputcsv($out, ['Date', 'Client', 'Ad ID', 'Ad', 'Format', 'Buying type', 'Impressions', 'Clicks', 'CTR %', 'Leads', 'Lead rate %', "Spend ($cur)"]);
            $sum = ['i' => 0, 'c' => 0, 'l' => 0, 's' => 0];
            foreach ($rows as $r) {
                $m = Metrics::from($r);
                $sum['i'] += $m->impressions; $sum['c'] += $m->clicks; $sum['l'] += $m->leads; $sum['s'] += $m->cost;
                fputcsv($out, [$r->day, $this->cell($r->client), $r->ad_id, $this->cell($r->title), $r->format, strtoupper((string) $r->buying_type), $m->impressions, $m->clicks, $this->num($m->ctr()), $m->leads, $this->num($m->leadRate()), $this->num($m->spend())]);
            }
            $t = Metrics::from($sum);
            fputcsv($out, ['Total', '', '', '', '', '', $t->impressions, $t->clicks, $this->num($t->ctr()), $t->leads, $this->num($t->leadRate()), $this->num($t->spend())]);
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function totals(CarbonImmutable $month)
    {
        return DB::table('ad_stats')
            ->join('ads', 'ads.id', '=', 'ad_stats.ad_id')
            ->whereBetween('ad_stats.day', [$month->toDateString(), $month->endOfMonth()->toDateString()])
            ->groupBy('ads.client_id')
            ->select('ads.client_id', ...AdStat::sums())
            ->get();
    }

    private function month(Request $request): CarbonImmutable
    {
        $m = (string) $request->input('month');

        return preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/', $m)
            ? CarbonImmutable::createFromFormat('Y-m-d', $m.'-01')->startOfDay()
            : CarbonImmutable::now()->startOfMonth();
    }

    private function num(?float $v): string
    {
        return number_format($v ?? 0, 2, '.', '');
    }

    private function cell(?string $v): string
    {
        $v = (string) $v;

        return preg_match('/\A[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }
}
