<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $order = DB::transaction(function () use ($validated) {
            /*
             * Selalu kunci product dengan urutan ID yang konsisten.
             * Ini membantu mengurangi risiko deadlock ketika beberapa
             * order membeli banyak product secara bersamaan.
             */
            $requestedItems = collect($validated['items'])
                ->sortBy('product_id')
                ->values();

            $products = Product::query()
                ->whereIn('id', $requestedItems->pluck('product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $preparedItems = [];
            $totalAmountInCents = 0;

            foreach ($requestedItems as $item) {
                $product = $products->get($item['product_id']);
                $quantity = $item['quantity'];

                if ($product->inventory < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Insufficient inventory for product {$product->name}. "
                            . "Available: {$product->inventory}, requested: {$quantity}.",
                        ],
                    ]);
                }

                /*
                 * Hitung uang dalam satuan sen untuk menghindari
                 * akumulasi masalah floating-point.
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

                $product->decrement('inventory', $item['quantity']);

                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            return $order->load('items.product');
        }, attempts: 3);

        return response()->json([
            'message' => 'Order created successfully.',
            'data' => $order,
        ], 201);
    }

    private function formatMoney(int $amountInCents): string
    {
        return number_format($amountInCents / 100, 2, '.', '');
    }
}