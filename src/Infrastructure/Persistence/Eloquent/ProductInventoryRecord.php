<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class ProductInventoryRecord extends Model
{
    protected $table = 'product_inventories';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $primaryKey = 'product_id';

    protected $fillable = [
        'product_id',
        'sku',
        'name',
        'barcode',
        'category',
    ];
}
