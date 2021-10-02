<?php

declare(strict_types=1);

namespace Application\Queries;

final class GetProductInventoryQuery
{
    public function __construct(public string $productId)
    {
    }
}
