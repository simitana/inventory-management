<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Notifications\LowStockAlertNotification;
use Domain\Events\LowStockAlertRaised;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class SendLowStockAlertNotification implements ShouldQueue
{
    public function handle(LowStockAlertRaised $event): void
    {
        $recipient = config('inventory.low_stock_alert_recipient');

        if (empty($recipient)) {
            return;
        }

        Notification::route('mail', $recipient)
            ->notify(new LowStockAlertNotification($event));
    }
}
