<?php

namespace App\Http\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationBell extends Component
{
    private const VISIBLE = 5;

    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function render(): View
    {
        return view('livewire.notification-bell', [
            'unreadCount' => Auth::user()->unreadNotifications()->count(),
            'notifications' => Auth::user()->unreadNotifications()->limit(self::VISIBLE)->get(),
        ]);
    }
}
