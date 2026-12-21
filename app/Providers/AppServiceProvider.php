<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        TrustProxies::at($this->trustedProxies());
        TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT);

        if ($this->app->isProduction()) {
            URL::forceHttps();
            config(['app.debug' => false]);
        }

        RateLimiter::for('admin-login', fn (Request $request) => [
            Limit::perMinute(5)->by('login-minute:'.$request->ip()),
            Limit::perHour(20)->by('login-hour:'.$request->ip()),
            Limit::perHour(200)->by('login-all'),
        ]);
        RateLimiter::for('contact', fn (Request $request) => Limit::perMinute(8)->by('contact:'.$request->ip()));
        RateLimiter::for('ad-leads', fn (Request $request) => Limit::perMinute(30)->by('lead:'.$request->ip()));
        RateLimiter::for('ad-feed', fn (Request $request) => Limit::perMinute(120)->by('feed:'.$request->ip()));
        RateLimiter::for('ad-events', function (Request $request) {
            $ad = is_scalar($request->input('ad_id')) ? (int) $request->input('ad_id') : 0;
            $click = $request->input('event') === 'click';

            return [
                Limit::perMinute(300)->by('events:'.$request->ip()),
                Limit::perMinute($click ? 20 : 120)->by('event:'.($click ? 'c' : 'i').":{$ad}:".$request->ip()),
            ];
        });
    }

    private function trustedProxies(): string
    {
        $proxies = (string) config('app.trusted_proxies');
        if (in_array($proxies, ['*', '**'], true) || ($proxies === '' && laravel_cloud())) {
            return 'REMOTE_ADDR';
        }

        return $proxies ?: '0.0.0.0/32';
    }
}
