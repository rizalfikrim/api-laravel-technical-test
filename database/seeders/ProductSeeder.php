<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'sku' => 'PRD-001',
                'name' => 'Wireless Mouse Logitech M185',
                'price' => 135000,
                'stock' => 40,
                'is_active' => true,
            ],
            [
                'sku' => 'PRD-002',
                'name' => 'Mechanical Keyboard Keychron K2',
                'price' => 1250000,
                'stock' => 18,
                'is_active' => true,
            ],
            [
                'sku' => 'PRD-003',
                'name' => 'Monitor LED 24 Inch Samsung',
                'price' => 1899000,
                'stock' => 12,
                'is_active' => true,
            ],
            [
                'sku' => 'PRD-004',
                'name' => 'Laptop Stand Aluminum',
                'price' => 175000,
                'stock' => 30,
                'is_active' => true,
            ],
            [
                'sku' => 'PRD-005',
                'name' => 'USB-C Hub 7 Port',
                'price' => 285000,
                'stock' => 22,
                'is_active' => true,
            ],
            [
                'sku' => 'PRD-006',
                'name' => 'Headset Gaming HyperX',
                'price' => 650000,
                'stock' => 15,
                'is_active' => true,
            ],
            [
                'sku' => 'PRD-007',
                'name' => 'Webcam Full HD 1080p',
                'price' => 420000,
                'stock' => 20,
                'is_active' => true,
            ],
            [
                'sku' => 'PRD-008',
                'name' => 'Flashdisk 64GB SanDisk',
                'price' => 95000,
                'stock' => 60,
                'is_active' => true,
            ],
            [
                'sku' => 'PRD-009',
                'name' => 'SSD NVMe 512GB',
                'price' => 725000,
                'stock' => 14,
                'is_active' => true,
            ],
            [
                'sku' => 'PRD-010',
                'name' => 'Kabel HDMI 2 Meter',
                'price' => 75000,
                'stock' => 50,
                'is_active' => true,
            ],
            [
                'sku' => 'PRD-011',
                'name' => 'Printer Inkjet Canon',
                'price' => 1650000,
                'stock' => 8,
                'is_active' => true,
            ],
            [
                'sku' => 'PRD-012',
                'name' => 'Speaker Bluetooth JBL',
                'price' => 890000,
                'stock' => 10,
                'is_active' => true,
            ],
            [
                'sku' => 'PRD-013',
                'name' => 'Mousepad XL Gaming',
                'price' => 85000,
                'stock' => 45,
                'is_active' => false,
            ],
            [
                'sku' => 'PRD-014',
                'name' => 'Cooling Pad Laptop',
                'price' => 210000,
                'stock' => 0,
                'is_active' => false,
            ],
            [
                'sku' => 'PRD-015',
                'name' => 'Lampu Meja LED',
                'price' => 155000,
                'stock' => 25,
                'is_active' => false,
            ],
        ];

        foreach ($products as $product) {
            $model = Product::withTrashed()->firstOrNew(['sku' => $product['sku']]);
            $model->fill($product);
            $model->deleted_at = null;
            $model->save();
        }
    }
}
