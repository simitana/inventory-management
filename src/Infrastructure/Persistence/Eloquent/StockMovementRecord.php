<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class StockMovementRecord extends Model
{
    public $timestamps = false;

    protected $table = 'stock_movements';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'product_id',
        'warehouse_id',
        'quantity',
        'direction',
        'reason',
        'reference_id',
        'occurred_at',
    ];

    protected $casts = [
        'occurred_at' => 'immutable_datetime',
    ];
}
