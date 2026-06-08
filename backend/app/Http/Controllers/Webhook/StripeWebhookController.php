<?php

namespace App\Http\Controllers\Webhook;

use App\Application\Stripe\MarkOrderPaidHandler;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\WebhookEvent;
use App\Support\StoreContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, MarkOrderPaidHandler $handler): JsonResponse
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $secret = config('services.stripe.webhook_secret');

        if ($secret) {
            try {
                $event = \Stripe\Webhook::constructEvent($payload, $sigHeader, $secret);
            } catch (\Throwable $e) {
                Log::warning('Stripe webhook signature verification failed: '.$e->getMessage());

                return response()->json(['message' => 'Invalid signature.'], 400);
            }
        } else {
            $event = json_decode($payload, true);
        }

        $eventId = $event['id'] ?? $event->id ?? null;
        $eventType = $event['type'] ?? $event->type ?? null;

        if (! $eventId || ! $eventType) {
            return response()->json(['message' => 'Malformed event.'], 400);
        }

        if (WebhookEvent::find($eventId)) {
            return response()->json(['ok' => true, 'idempotent' => true]);
        }

        WebhookEvent::create([
            'id' => $eventId,
            'source' => 'stripe',
            'type' => $eventType,
        ]);

        $object = $event['data']['object'] ?? $event->data->object ?? [];
        $object = json_decode(json_encode($object), true);

        switch ($eventType) {
            case 'checkout.session.completed':
                $storeId = $object['metadata']['store_id'] ?? null;
                $orderId = $object['metadata']['order_id'] ?? null;
                $paymentIntent = $object['payment_intent'] ?? null;

                if ($storeId && ($store = Store::find($storeId))) {
                    StoreContext::set($store);
                }
                if ($orderId) {
                    $handler($orderId, $paymentIntent);
                }
                break;

            case 'invoice.paid':
            case 'customer.subscription.updated':
                // Hook point: extend store subscription. Not needed for the live demo.
                break;

            case 'customer.subscription.deleted':
                $customerId = $object['customer'] ?? null;
                if ($customerId) {
                    Store::query()
                        ->where('stripe_customer_id', $customerId)
                        ->update(['plan_code' => 'free']);
                }
                break;
        }

        return response()->json(['ok' => true]);
    }
}
