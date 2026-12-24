<?php

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use NotificationChannels\WebPush\Events\NotificationFailed;
use NotificationChannels\WebPush\Events\NotificationSent;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Schema::defaultStringLength(191);

        Event::listen(NotificationFailed::class, fn ($e) => Log::warning('Web push rejected', [
            'reason' => $e->report->getReason(),
            'status' => $e->report->getResponse()?->getStatusCode(),
            'endpoint' => substr($e->report->getEndpoint(), 0, 60),
        ]));
        Event::listen(NotificationSent::class, fn ($e) => Log::info('Web push accepted', [
            'endpoint' => substr($e->report->getEndpoint(), 0, 60),
        ]));
    }

    protected function redirectTo()
    {
        return '/administrator/dashboard';
    }
}
