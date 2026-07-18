<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::updateOrCreate(
            ['id' => 1],
            [
                'name' => 'Flash Sale Mechanical Keyboard',
                'price' => 100000.00,
                'inventory' => 100,
            ]
        );

        Product::updateOrCreate(
            ['id' => 2],
            [
                'name' => 'Wireless Mouse',
                'price' => 75000.00,
                'inventory' => 20,
            ]
        );
    }
}