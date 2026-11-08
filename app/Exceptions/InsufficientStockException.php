<?php

namespace App\Exceptions;

use App\Models\Product;
use DomainException;

class InsufficientStockException extends DomainException
{
    public function __construct(public Product $product)
    {
        parent::__construct("Not enough stock for {$product->name}: only {$product->stock} available.");
    }
}
