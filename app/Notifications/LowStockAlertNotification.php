<?php

declare(strict_types=1);

namespace App\Notifications;

use Domain\Events\LowStockAlertRaised;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowStockAlertNotification extends Notification
{
    use Queueable;

    public function __construct(private LowStockAlertRaised $event)
    {
    }

    /**
     * @return string[]
     */
    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Low stock alert')
            ->line(sprintf(
                'Product %s in warehouse %s has %d unit(s) available, at or below the threshold of %d.',
                $this->event->productId->value(),
                $this->event->warehouseId->value(),
                $this->event->currentQuantity->value(),
                $this->event->threshold->value()
            ));
    }
}
