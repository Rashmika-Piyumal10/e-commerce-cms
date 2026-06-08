<?php

namespace App\Application\Stripe;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MarkOrderPaidHandler
{
    public function __invoke(string $orderId, ?string $paymentIntentId = null): ?Order
    {
        return DB::transaction(function () use ($orderId, $paymentIntentId) {
            $order = Order::withoutGlobalScopes()->find($orderId);
            if (! $order) {
                return null;
            }
            if ($order->payment_status->value === 'paid') {
                return $order;
            }

            $order->update([
                'status' => 'paid',
                'payment_status' => 'paid',
                'payment_intent_id' => $paymentIntentId,
                'placed_at' => $order->placed_at ?? now(),
            ]);

            foreach (($order->line_items ?? []) as $line) {
                if (empty($line['product_id']) || empty($line['quantity'])) {
                    continue;
                }
                $affected = DB::table('products')
                    ->where('id', $line['product_id'])
                    ->where('store_id', $order->store_id)
                    ->where('inventory_quantity', '>=', $line['quantity'])
                    ->update([
                        'inventory_quantity' => DB::raw('inventory_quantity - '.(int) $line['quantity']),
                    ]);

                if ($affected === 0) {
                    Log::warning('Possible oversell on order paid', [
                        'order_id' => $order->id,
                        'product_id' => $line['product_id'],
                        'qty' => $line['quantity'],
                    ]);
                }
            }

            return $order;
        });
    }
}
