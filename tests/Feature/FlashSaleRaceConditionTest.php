<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FlashSaleRaceConditionTest extends TestCase
{
    public function test_inventory_never_becomes_negative_during_flash_sale(): void
    {
        $baseUrl = rtrim(
            env('RACE_TEST_BASE_URL', 'http://127.0.0.1:8000'),
            '/'
        );

        Order::query()->delete();

        $product = Product::query()->updateOrCreate(
            ['id' => 1],
            [
                'name' => 'Flash Sale Mechanical Keyboard',
                'price' => 100000,
                'inventory' => 5,
            ]
        );

        $responses = Http::pool(function (Pool $pool) use ($baseUrl, $product) {
            $requests = [];

            for ($i = 0; $i < 10; $i++) {
                $requests[] = $pool
                    ->asJson()
                    ->acceptJson()
                    ->timeout(15)
                    ->post("{$baseUrl}/api/orders", [
                        'items' => [
                            [
                                'product_id' => $product->id,
                                'quantity' => 1,
                            ],
                        ],
                    ]);
            }

            return $requests;
        });

        $statusCodes = collect($responses)
            ->map(fn ($response) => $response->status());

        $successCount = $statusCodes
            ->filter(fn (int $status) => $status === 201)
            ->count();

        $failureCount = $statusCodes
            ->filter(fn (int $status) => $status === 422)
            ->count();

        $product->refresh();

        $this->assertSame(
            5,
            $successCount,
            'Exactly five orders should succeed because only five units are available.'
        );

        $this->assertSame(
            5,
            $failureCount,
            'The remaining five orders should be rejected.'
        );

        $this->assertSame(
            0,
            $product->inventory,
            'Inventory must stop at zero.'
        );

        $this->assertGreaterThanOrEqual(
            0,
            $product->inventory,
            'Inventory must never become negative.'
        );

        $this->assertSame(
            5,
            Order::query()->count(),
            'Only successful requests should create orders.'
        );
    }
}