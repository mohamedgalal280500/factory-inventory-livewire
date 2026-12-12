<?php

namespace App\Exceptions;

use App\Models\Product;

final class ProductUnavailableException extends BusinessRuleException
{
    public static function archived(Product $product): self
    {
        return new self("{$product->name} ({$product->sku}) is archived.");
    }

    public static function notForSale(): self
    {
        return new self('One of the products is no longer available to order. Please review the order lines.');
    }

    public static function reserved(Product $product): self
    {
        return new self("{$product->name} ({$product->sku}) is reserved for open orders and cannot be archived yet.");
    }
}
