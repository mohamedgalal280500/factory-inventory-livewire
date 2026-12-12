<?php

namespace App\Providers;

use App\Events\LowStockDetected;
use App\Listeners\NotifyManagersOfLowStock;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        LowStockDetected::class => [
            NotifyManagersOfLowStock::class,
        ],
    ];
}
