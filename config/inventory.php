<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Low stock threshold
    |--------------------------------------------------------------------------
    |
    | When a stock-affecting command leaves a product's available quantity
    | at or below this number in a given warehouse, a LowStockAlertRaised
    | domain event is published so a notification can be sent.
    |
    */
    'low_stock_threshold' => (int) env('LOW_STOCK_THRESHOLD', 10),

    /*
    |--------------------------------------------------------------------------
    | Low stock alert recipient
    |--------------------------------------------------------------------------
    |
    | Mail address notified when a low stock alert is raised. Leave empty to
    | disable the notification while still recording the domain event.
    |
    */
    'low_stock_alert_recipient' => env('LOW_STOCK_ALERT_RECIPIENT'),

];
