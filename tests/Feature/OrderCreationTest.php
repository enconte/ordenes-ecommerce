<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Order;
use App\Models\Product;

class OrderCreationTest extends TestCase
{
    /**
     * A basic feature test example.
     *
     * @return void
     */
    public function test_example()
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    /**
     * Test order creation with valid data.
     *
     * @return void
     */
    public function test_user_can_create_order()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 100]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/orders', [
                'shipping' => [
                    'line1' => '123 Main St',
                    'city' => 'Buenos Aires',
                    'state' => 'BA',
                    'zip' => '1000',
                    'country' => 'Argentina'
                ],
                'billing' => [
                    'line1' => '123 Main St',
                    'city' => 'Buenos Aires',
                    'state' => 'BA',
                    'zip' => '1000',
                    'country' => 'Argentina'
                ],
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2],
                ],
            ])
            ->assertStatus(201)
            ->assertJsonPath('total', 200);
    }

}
