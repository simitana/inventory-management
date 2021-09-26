<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class WarehouseStockLevelRecord extends Model
{
    protected $table = 'warehouse_stock_levels';

    protected $fillable = [
        'product_id',
        'warehouse_id',
        'quantity',
        'reserved',
    ];
}
