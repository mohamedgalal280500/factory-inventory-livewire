<?php

namespace App\Exceptions;

use App\Models\Product;

final class InsufficientStockException extends BusinessRuleException
{
    public static function for(Product $product, int $requested): self
    {
        $message = sprintf(
            'Not enough %s (%s): %s requested, %s available.',
            $product->name,
            $product->sku,
            number_format($requested),
            number_format($product->available_quantity),
        );

        if ($product->quantity_reserved > 0) {
            $message .= sprintf(' %s reserved for orders.', number_format($product->quantity_reserved));
        }

        return new self($message);
    }
}
