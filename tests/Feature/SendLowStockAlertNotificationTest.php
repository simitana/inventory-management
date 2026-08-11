<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Listeners\SendLowStockAlertNotification;
use App\Notifications\LowStockAlertNotification;
use Domain\Events\LowStockAlertRaised;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\WarehouseId;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class SendLowStockAlertNotificationTest extends TestCase
{
    public function test_it_notifies_the_configured_recipient(): void
    {
        Config::set('inventory.low_stock_alert_recipient', 'warehouse-manager@example.com');
        Notification::fake();

        $event = new LowStockAlertRaised(
            ProductId::generate(),
            WarehouseId::generate(),
            new Quantity(5),
            new Quantity(10)
        );

        (new SendLowStockAlertNotification())->handle($event);

        Notification::assertSentOnDemand(
            LowStockAlertNotification::class,
            function (LowStockAlertNotification $notification, array $channels, $notifiable) {
                return $notifiable->routes['mail'] === 'warehouse-manager@example.com';
            }
        );
    }

    public function test_it_does_nothing_when_no_recipient_is_configured(): void
    {
        Config::set('inventory.low_stock_alert_recipient', null);
        Notification::fake();

        $event = new LowStockAlertRaised(
            ProductId::generate(),
            WarehouseId::generate(),
            new Quantity(5),
            new Quantity(10)
        );

        (new SendLowStockAlertNotification())->handle($event);

        Notification::assertNothingSent();
    }
}
