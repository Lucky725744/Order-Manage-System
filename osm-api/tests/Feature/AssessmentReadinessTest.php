<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_requires_authentication_and_returns_validation_errors_as_failures(): void
    {
        $this->getJson('/api/orders')->assertUnauthorized()->assertJsonPath('success', false);

        $this->seed(\Database\Seeders\AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/orders', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors']);

        $unassignedUser = User::factory()->create();
        $this->actingAs($unassignedUser, 'sanctum')->getJson('/api/orders')->assertForbidden();
    }

    public function test_login_me_and_logout_token_lifecycle(): void
    {
        $user = User::factory()->create(['password' => 'example-password', 'is_active' => true]);
        $login = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'example-password'])
            ->assertOk()->assertJsonPath('data.token_type', 'Bearer');
        $token = $login->json('data.token');

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_order_creation_calculates_prices_and_reserves_inventory(): void
    {
        $this->seed(\Database\Seeders\AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));
        $customer = Customer::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['unit_price' => 120, 'stock_quantity' => 10, 'is_active' => true]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'discount_amount' => '10.00',
            'tax_rate' => '5.0000',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);

        $response->assertCreated()->assertJsonPath('data.subtotal', '240.00')->assertJsonPath('data.total_amount', '241.50');
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $response->json('data.id'), 'to_status' => 'draft']);
        $orderId = $response->json('data.id');

        $this->getJson('/api/orders')->assertOk()
            ->assertJsonPath('data.data.0.id', $orderId)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.current_page', 1);
        $this->getJson('/api/products?per_page=10')->assertOk()
            ->assertJsonPath('data.data.0.id', $product->id)
            ->assertJsonPath('data.total', 1);
        $this->getJson('/api/customers?per_page=10')->assertOk()
            ->assertJsonPath('data.data.0.id', $customer->id)
            ->assertJsonPath('data.total', 1);

        $this->actingAs($user, 'sanctum')->postJson("/api/orders/{$orderId}/status", ['status' => 'pending'])
            ->assertOk()->assertJsonPath('data.status', 'pending');
        $this->postJson("/api/orders/{$orderId}/status", ['status' => 'completed'])
            ->assertUnprocessable()->assertJsonPath('success', false);
        $firstActivityPage = $this->getJson("/api/orders/{$orderId}/activity?per_page=2")
            ->assertOk()
            ->assertJsonStructure(['data' => ['events', 'next_cursor', 'has_more']])
            ->assertJsonPath('data.has_more', true);
        $secondActivityPage = $this->getJson("/api/orders/{$orderId}/activity?per_page=2&cursor=".$firstActivityPage->json('data.next_cursor'))
            ->assertOk()
            ->assertJsonPath('data.has_more', false);
        $this->assertCount(3, array_merge(
            $firstActivityPage->json('data.events'),
            $secondActivityPage->json('data.events'),
        ));
    }

    public function test_order_creation_rejects_insufficient_stock_without_creating_an_order(): void
    {
        $this->seed(\Database\Seeders\AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));
        $customer = Customer::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['stock_quantity' => 1, 'is_active' => true]);

        $this->actingAs($user, 'sanctum')->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'order_date' => now()->subDay()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['order_date']);

        $this->actingAs($user, 'sanctum')->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => '1.1']],
        ])->assertUnprocessable()->assertJsonValidationErrors(['items.0.quantity']);

        $this->actingAs($user, 'sanctum')->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertUnprocessable()->assertJsonPath('success', false);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $product->fresh()->stock_quantity);
    }

    public function test_edit_and_cancellation_reconcile_reserved_stock(): void
    {
        $this->seed(\Database\Seeders\AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));
        $customer = Customer::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['unit_price' => 20, 'stock_quantity' => 10, 'is_active' => true]);
        $this->actingAs($user, 'sanctum');

        $order = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated()->json('data');

        $this->patchJson("/api/orders/{$order['id']}", [
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
            'discount_amount' => '5.00',
        ])->assertOk()->assertJsonPath('data.total_amount', '55.00');
        $this->assertSame(7, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('audit_logs', [
            'subject_type' => \App\Models\Order::class,
            'subject_id' => $order['id'],
            'action' => 'order.items_updated',
        ]);

        $this->postJson("/api/orders/{$order['id']}/status", ['status' => 'cancelled'])->assertOk();
        $this->assertSame(10, $product->fresh()->stock_quantity);
    }
}
