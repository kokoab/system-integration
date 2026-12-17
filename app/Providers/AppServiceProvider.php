<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Outside production, stop on lazy loading and on attributes that aren't fillable.
        Model::shouldBeStrict(! $this->app->isProduction());

        Paginator::defaultView('pagination.default');

        // Five sign-in attempts a minute for each ID number from each address.
        RateLimiter::for('sign-in', fn (Request $request) => Limit::perMinute(5)
            ->by(Str::lower((string) $request->input('id_number')).'|'.$request->ip()));
    }
}
