<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\LowStockDetected;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Support\Facades\Notification;

final class NotifyManagersOfLowStock
{
    public function handle(LowStockDetected $event): void
    {
        $managers = User::query()->where('role', UserRole::Manager)->get();

        Notification::send($managers, new LowStockNotification($event->alert));
    }
}
