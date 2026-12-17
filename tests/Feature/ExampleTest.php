<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The restaurant dashboard is available.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertSee('Punto de venta');
    }

    public function test_a_sale_decreases_product_stock_and_records_a_total(): void
    {
        $product = Product::query()->create([
            'name' => 'Chicharrón clásico',
            'category' => 'Chicharrones',
            'price' => '12.50',
            'stock' => 3,
        ]);

        $response = $this->post(route('orders.store'), [
            'items' => [$product->id => 2],
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 1]);
        $this->assertDatabaseHas('orders', ['total' => '25.00', 'payment_method' => 'cash']);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'product_name' => 'Chicharrón clásico',
            'quantity' => 2,
            'subtotal' => '25.00',
        ]);
    }

    public function test_a_sale_cannot_exceed_available_stock(): void
    {
        $product = Product::query()->create([
            'name' => 'Chicharrón clásico',
            'category' => 'Chicharrones',
            'price' => '12.50',
            'stock' => 1,
        ]);

        $response = $this->from(route('dashboard'))->post(route('orders.store'), [
            'items' => [$product->id => 2],
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect(route('dashboard'))->assertSessionHasErrors('items');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 1]);
    }
}
