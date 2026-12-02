<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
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
            $c->impressions = (int) $rows->sum('impressions');
            $c->clicks = (int) $rows->sum('clicks');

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
            ->groupBy('ad_stats.day', 'ads.id', 'ads.title', 'ads.format', 'clients.name', 'ads.advertiser')
            ->orderBy('clients.name')->orderBy('ads.id')->orderBy('ad_stats.day')
            ->select(
                'ad_stats.day', 'ads.id as ad_id', 'ads.title', 'ads.format',
                DB::raw('COALESCE(clients.name, ads.advertiser) as client'),
                DB::raw("SUM(CASE WHEN ad_stats.event = 'impression' THEN ad_stats.count ELSE 0 END) as impressions"),
                DB::raw("SUM(CASE WHEN ad_stats.event = 'click' THEN ad_stats.count ELSE 0 END) as clicks"),
            )
            ->get();

        $name = 'yitelite-report-'.$month->format('Y-m').($client ? '-'.str($client->name)->slug() : '').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Client', 'Ad ID', 'Ad', 'Format', 'Impressions', 'Clicks', 'CTR %']);
            $sum = ['i' => 0, 'c' => 0];
            foreach ($rows as $r) {
                $sum['i'] += $r->impressions;
                $sum['c'] += $r->clicks;
                fputcsv($out, [$r->day, $this->cell($r->client), $r->ad_id, $this->cell($r->title), $r->format, $r->impressions, $r->clicks, $this->ctr($r->clicks, $r->impressions)]);
            }
            fputcsv($out, ['Total', '', '', '', '', $sum['i'], $sum['c'], $this->ctr($sum['c'], $sum['i'])]);
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function totals(CarbonImmutable $month)
    {
        return DB::table('ad_stats')
            ->join('ads', 'ads.id', '=', 'ad_stats.ad_id')
            ->whereBetween('ad_stats.day', [$month->toDateString(), $month->endOfMonth()->toDateString()])
            ->groupBy('ads.client_id')
            ->select('ads.client_id',
                DB::raw("SUM(CASE WHEN ad_stats.event = 'impression' THEN ad_stats.count ELSE 0 END) as impressions"),
                DB::raw("SUM(CASE WHEN ad_stats.event = 'click' THEN ad_stats.count ELSE 0 END) as clicks"))
            ->get();
    }

    private function month(Request $request): CarbonImmutable
    {
        $m = (string) $request->input('month');

        return preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/', $m)
            ? CarbonImmutable::createFromFormat('Y-m-d', $m.'-01')->startOfDay()
            : CarbonImmutable::now()->startOfMonth();
    }

    private function ctr(int $clicks, int $shown): string
    {
        return $shown ? number_format($clicks / $shown * 100, 2) : '0.00';
    }

    private function cell(?string $v): string
    {
        $v = (string) $v;

        return preg_match('/\A[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }
}
