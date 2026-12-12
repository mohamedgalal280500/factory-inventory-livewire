<?php

namespace App\Notifications;

use App\Models\LowStockAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class LowStockNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private LowStockAlert $alert)
    {
        // Alerts open inside a transaction: if it rolls back, nobody should hear about it.
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(): array
    {
        return ['database', 'mail'];
    }

    public function toMail(): MailMessage
    {
        $product = $this->alert->product;

        return (new MailMessage)
            ->subject("Low stock: {$product->name}")
            ->line("{$product->name} ({$product->sku}) is down to {$this->alert->available_quantity} {$product->unit->value} available.")
            ->line("Its reorder level is {$this->alert->reorder_level} {$product->unit->value}.")
            ->action('View product', route('products.show', $product));
    }

    /**
     * @return array{product_id: int, product_name: string, sku: string, available_quantity: int, unit: string}
     */
    public function toArray(): array
    {
        $product = $this->alert->product;

        return [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'available_quantity' => $this->alert->available_quantity,
            'unit' => $product->unit->value,
        ];
    }
}
