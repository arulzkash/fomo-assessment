<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOrderService
{
    /**
     * Create an order and safely decrement product inventory.
     *
     * @param array<int, array{
     *     product_id: int,
     *     quantity: int
     * }> $items
     */
    public function create(array $items): Order
    {
        return DB::transaction(function () use ($items): Order {
            /*
             * Products are always locked in ascending ID order.
             * Consistent lock ordering helps reduce deadlock risk
             * when orders contain multiple products.
             */
            $requestedItems = collect($items)
                ->sortBy('product_id')
                ->values();

            /*
             * lockForUpdate() creates a pessimistic database lock.
             * Other transactions trying to lock the same products
             * must wait until this transaction finishes.
             */
            $products = Product::query()
                ->whereIn('id', $requestedItems->pluck('product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $preparedItems = [];
            $totalAmountInCents = 0;

            /*
             * Validate every product before creating the order.
             * This avoids creating an empty or partially valid order.
             */
            foreach ($requestedItems as $item) {
                $product = $products->get($item['product_id']);
                $quantity = $item['quantity'];

                if ($product->inventory < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Insufficient inventory for product {$product->name}. "
                            . "Available: {$product->inventory}, "
                            . "requested: {$quantity}.",
                        ],
                    ]);
                }

                /*
                 * Calculate using the smallest currency unit.
                 * This reduces floating-point accumulation problems.
                 */
                $unitPriceInCents = (int) round(
                    ((float) $product->price) * 100
                );

                $subtotalInCents = $unitPriceInCents * $quantity;
                $totalAmountInCents += $subtotalInCents;

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $this->formatMoney($unitPriceInCents),
                    'subtotal' => $this->formatMoney($subtotalInCents),
                ];
            }

            $order = Order::create([
                'total_amount' => $this->formatMoney($totalAmountInCents),
                'status' => 'confirmed',
            ]);

            foreach ($preparedItems as $item) {
                $product = $item['product'];

                $product->decrement(
                    'inventory',
                    $item['quantity']
                );

                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            return $order->load('items.product');
        }, attempts: 3);
    }

    private function formatMoney(int $amountInCents): string
    {
        return number_format(
            $amountInCents / 100,
            2,
            '.',
            ''
        );
    }
}