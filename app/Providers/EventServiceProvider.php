<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use App\Events\NotificationCreated;
use App\Listeners\UpdateSubscriberStats;
use App\Listeners\CheckEscalation;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application events.
     *
     * Disables automatic event discovery to use explicit mappings.
     *
     * @return void
     */
    public function boot(): void
    {
        parent::boot();
        static::disableEventDiscovery();
    }

    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        NotificationCreated::class => [
            UpdateSubscriberStats::class,
            CheckEscalation::class, 
        ],
    ];
}