<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_returns_paginated_product_structure(): void
    {
        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonStructure([
                'data',
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => [
                    'current_page',
                    'from',
                    'last_page',
                    'links',
                    'path',
                    'per_page',
                    'to',
                    'total',
                ],
            ])
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 0);
    }

    public function test_list_paginates_ten_products_per_page(): void
    {
        Product::factory()->count(15)->create();

        $firstPage = $this->getJson('/api/products');

        $firstPage->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.id', Product::max('id'))
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 15);

        $secondPage = $this->getJson('/api/products?page=2');

        $secondPage->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 15);
    }

    public function test_search_filters_by_sku_or_name_and_preserves_query_in_pagination(): void
    {
        Product::factory()->count(12)->create([
            'name' => 'Pagination Produk',
            'is_active' => true,
        ]);
        Product::factory()->count(3)->create([
            'name' => 'Pagination Nonaktif',
            'is_active' => false,
        ]);
        Product::factory()->create([
            'sku' => 'ALPHA-001',
            'name' => 'Produk Alpha',
        ]);
        Product::factory()->create([
            'sku' => 'BETA-002',
            'name' => 'Produk Beta',
        ]);

        $this->getJson('/api/products?search=ALPHA')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'ALPHA-001')
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/products?search=Beta')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'BETA-002')
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/products?search=Tidak-Ada')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);

        $filtered = $this->getJson('/api/products?search=Pagination&is_active=1');

        $filtered->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.last_page', 2);

        $nextPageUrl = $filtered->json('links.next');

        $this->assertIsString($nextPageUrl);
        $this->assertStringContainsString('search=Pagination', $nextPageUrl);
        $this->assertStringContainsString('is_active=1', $nextPageUrl);
        $this->assertStringContainsString('page=2', $nextPageUrl);
    }

    public function test_filter_by_is_active_supports_one_zero_and_combination_with_search(): void
    {
        $active = Product::factory()->create([
            'sku' => 'MATCH-001',
            'name' => 'Produk Match Aktif',
            'is_active' => true,
        ]);
        $inactive = Product::factory()->create([
            'sku' => 'MATCH-002',
            'name' => 'Produk Match Nonaktif',
            'is_active' => false,
        ]);
        Product::factory()->create([
            'sku' => 'OTHER-001',
            'name' => 'Produk Lain',
            'is_active' => true,
        ]);

        $this->getJson('/api/products?is_active=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonFragment(['id' => $active->id]);

        $this->getJson('/api/products?is_active=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $inactive->id)
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/products?search=MATCH&is_active=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_invalid_query_filters_are_rejected_with_json_validation_errors(): void
    {
        $response = $this->getJson('/api/products?is_active=2&page=0&search='.str_repeat('a', 121));

        $response->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['search', 'is_active', 'page']])
            ->assertJsonValidationErrors(['search', 'is_active', 'page']);
    }

    public function test_store_creates_product_with_default_is_active_true(): void
    {
        $payload = [
            'sku' => 'SKU-001',
            'name' => 'Produk A',
            'price' => 15000,
            'stock' => 10,
        ];

        $response = $this->postJson('/api/products', $payload);

        $response->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'sku',
                    'name',
                    'price',
                    'stock',
                    'is_active',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonPath('data.sku', 'SKU-001')
            ->assertJsonPath('data.name', 'Produk A')
            ->assertJsonPath('data.price', '15000.00')
            ->assertJsonPath('data.stock', 10)
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('products', [
            'sku' => 'SKU-001',
            'name' => 'Produk A',
            'stock' => 10,
            'is_active' => true,
            'deleted_at' => null,
        ]);
    }

    public function test_store_accepts_explicit_is_active_false(): void
    {
        $response = $this->postJson('/api/products', [
            'sku' => 'SKU-INACTIVE',
            'name' => 'Produk Nonaktif',
            'price' => 2500.5,
            'stock' => 0,
            'is_active' => false,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.price', '2500.50')
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('products', [
            'sku' => 'SKU-INACTIVE',
            'is_active' => false,
        ]);
    }

    public function test_store_validation_returns_required_field_errors(): void
    {
        $response = $this->postJson('/api/products', []);

        $response->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['sku', 'name', 'price', 'stock']])
            ->assertJsonValidationErrors(['sku', 'name', 'price', 'stock']);
    }

    public function test_validation_errors_are_returned_as_json_without_accept_header(): void
    {
        $response = $this->post('/api/products', []);

        $response->assertStatus(422)
            ->assertHeader('content-type', 'application/json')
            ->assertJsonValidationErrors(['sku', 'name', 'price', 'stock']);
    }

    public function test_store_validation_rejects_invalid_types_lengths_and_ranges(): void
    {
        $response = $this->postJson('/api/products', [
            'sku' => str_repeat('A', 33),
            'name' => str_repeat('B', 121),
            'price' => -1,
            'stock' => -1,
            'is_active' => 'maybe',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['sku', 'name', 'price', 'stock', 'is_active']);

        $this->postJson('/api/products', [
            'sku' => 'SKU-DECIMAL',
            'name' => 'Produk Desimal',
            'price' => '10.999',
            'stock' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('price');

        $this->postJson('/api/products', [
            'sku' => 'SKU-NON-NUMERIC',
            'name' => 'Produk Non Numerik',
            'price' => 'gratis',
            'stock' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('price');

        $this->postJson('/api/products', [
            'sku' => 'SKU-FLOAT-STOCK',
            'name' => 'Produk Stok Desimal',
            'price' => 1000,
            'stock' => 1.5,
        ])->assertUnprocessable()->assertJsonValidationErrors('stock');
    }

    public function test_store_rejects_duplicate_sku_at_validation_level(): void
    {
        Product::factory()->create(['sku' => 'DUP-001']);

        $response = $this->postJson('/api/products', [
            'sku' => 'DUP-001',
            'name' => 'Produk Duplikat',
            'price' => 1000,
            'stock' => 1,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['sku' => 'sku']);

        $this->assertDatabaseCount('products', 1);
    }

    public function test_soft_deleted_sku_cannot_be_reused(): void
    {
        $product = Product::factory()->create(['sku' => 'TRASHED-001']);
        $product->delete();

        $response = $this->postJson('/api/products', [
            'sku' => 'TRASHED-001',
            'name' => 'Produk Baru',
            'price' => 1000,
            'stock' => 1,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('sku');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_show_returns_product_detail_and_not_found_for_missing_id(): void
    {
        $product = Product::factory()->create([
            'sku' => 'DETAIL-001',
            'name' => 'Produk Detail',
            'price' => 10000,
            'stock' => 7,
            'is_active' => true,
        ]);

        $this->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.sku', 'DETAIL-001')
            ->assertJsonPath('data.price', '10000.00')
            ->assertJsonPath('data.stock', 7)
            ->assertJsonPath('data.is_active', true);

        $this->getJson('/api/products/999999')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_update_changes_product_and_allows_its_own_sku(): void
    {
        $product = Product::factory()->create([
            'sku' => 'UPDATE-001',
            'name' => 'Nama Lama',
            'price' => 10000,
            'stock' => 2,
            'is_active' => true,
        ]);

        $response = $this->putJson("/api/products/{$product->id}", [
            'sku' => 'UPDATE-001',
            'name' => 'Nama Baru',
            'price' => 25000.5,
            'stock' => 5,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.sku', 'UPDATE-001')
            ->assertJsonPath('data.name', 'Nama Baru')
            ->assertJsonPath('data.price', '25000.50')
            ->assertJsonPath('data.stock', 5)
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'sku' => 'UPDATE-001',
            'name' => 'Nama Baru',
            'stock' => 5,
            'is_active' => true,
        ]);
    }

    public function test_update_preserves_is_active_when_omitted_and_updates_when_provided(): void
    {
        $product = Product::factory()->create(['is_active' => false]);

        $this->putJson("/api/products/{$product->id}", [
            'sku' => $product->sku,
            'name' => 'Tetap Nonaktif',
            'price' => 1000,
            'stock' => 1,
        ])->assertOk()->assertJsonPath('data.is_active', false);

        $this->putJson("/api/products/{$product->id}", [
            'sku' => $product->sku,
            'name' => 'Menjadi Aktif',
            'price' => 1000,
            'stock' => 1,
            'is_active' => true,
        ])->assertOk()->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'is_active' => true,
        ]);
    }

    public function test_update_validation_rejects_missing_fields_invalid_values_and_duplicate_sku(): void
    {
        $product = Product::factory()->create(['sku' => 'OWN-001']);
        $other = Product::factory()->create(['sku' => 'OTHER-002']);

        $this->putJson("/api/products/{$product->id}", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sku', 'name', 'price', 'stock']);

        $this->putJson("/api/products/{$product->id}", [
            'sku' => 'OWN-001',
            'name' => '',
            'price' => -10,
            'stock' => -1,
            'is_active' => 'invalid',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'price', 'stock', 'is_active']);

        $this->putJson("/api/products/{$product->id}", [
            'sku' => $other->sku,
            'name' => 'Duplikat',
            'price' => 1000,
            'stock' => 1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['sku' => 'sku']);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'sku' => 'OWN-001',
        ]);
    }

    public function test_update_returns_not_found_for_missing_product(): void
    {
        $this->putJson('/api/products/999999', [
            'sku' => 'MISSING-001',
            'name' => 'Tidak Ada',
            'price' => 1000,
            'stock' => 1,
        ])->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_delete_soft_deletes_and_hides_product_from_all_active_endpoints(): void
    {
        $product = Product::factory()->create([
            'sku' => 'DELETE-001',
            'name' => 'Produk Dihapus',
            'is_active' => true,
        ]);

        $this->deleteJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertExactJson(['data' => null]);

        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);

        $this->getJson('/api/products?search=DELETE&is_active=1')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);

        $this->getJson("/api/products/{$product->id}")
            ->assertNotFound();

        $this->putJson("/api/products/{$product->id}", [
            'sku' => 'DELETE-001',
            'name' => 'Coba Ubah',
            'price' => 1000,
            'stock' => 1,
        ])->assertNotFound();

        $this->deleteJson("/api/products/{$product->id}")
            ->assertNotFound();
    }
}
