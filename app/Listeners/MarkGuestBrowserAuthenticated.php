<?php

namespace App\Listeners;

use App\Services\Billing\GuestUsageAnalytics;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;

final class MarkGuestBrowserAuthenticated
{
    public function __construct(private GuestUsageAnalytics $analytics, private Request $request) {}

    public function handle(Login $event): void
    {
        if ($event->guard === 'web') $this->analytics->markAuthenticated($this->request);
    }
}
