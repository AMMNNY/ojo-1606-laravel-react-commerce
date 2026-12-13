<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommerceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_crud_validates_and_never_exposes_passwords(): void
    {
        $payload = ['name' => 'Ada Cotton', 'email' => 'ADA@example.com', 'password' => 'demo-password'];
        $response = $this->postJson('/api/users', $payload)
            ->assertCreated()
            ->assertJsonPath('data.email', 'ada@example.com')
            ->assertJsonMissingPath('data.password');
        $id = $response->json('data.id');

        $this->assertTrue(Hash::check($payload['password'], User::findOrFail($id)->password));
        $this->postJson('/api/users', $payload)->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->getJson('/api/users')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/users/{$id}")->assertOk()->assertJsonPath('data.name', 'Ada Cotton');
        $this->putJson("/api/users/{$id}", ['name' => 'Ada Green'])
            ->assertOk()->assertJsonPath('data.name', 'Ada Green');
        $this->deleteJson("/api/users/{$id}")->assertNoContent();
        $this->get("/api/users/{$id}")->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_catalog_images_are_created_preserved_replaced_and_removed(): void
    {
        Storage::fake('public');

        $category = $this->post('/api/categories', [
            'name' => 'Ceramics',
            'image' => $this->png(),
        ])->assertCreated()->json('data');
        $categoryId = $category['id'];
        $categoryImage = Category::findOrFail($categoryId)->image;
        $this->assertStringEndsWith('/storage/'.$categoryImage, $category['image_url']);
        Storage::disk('public')->assertExists($categoryImage);

        $this->post("/api/categories/{$categoryId}", [
            '_method' => 'PATCH',
            'image' => $this->png(),
        ])->assertOk();
        Storage::disk('public')->assertMissing($categoryImage);
        $categoryImage = Category::findOrFail($categoryId)->image;
        Storage::disk('public')->assertExists($categoryImage);

        $product = $this->post('/api/products', [
            'category_id' => $categoryId,
            'name' => 'Mug',
            'price' => '12.50',
            'image' => $this->png(),
        ])->assertCreated()
            ->assertJsonPath('data.category.name', 'Ceramics')
            ->assertJsonPath('data.price', '12.50')
            ->assertJsonPath('data.stock', 0)
            ->json('data');
        $productId = $product['id'];
        $previous = Product::findOrFail($productId)->image;
        Storage::disk('public')->assertExists($previous);

        $this->patchJson("/api/products/{$productId}", ['stock' => 8, 'image' => null])
            ->assertOk()->assertJsonPath('data.image_url', $product['image_url']);
        Storage::disk('public')->assertExists($previous);

        $this->post("/api/products/{$productId}", [
            '_method' => 'PATCH',
            'image' => $this->png(),
        ])->assertOk();
        $current = Product::findOrFail($productId)->image;
        Storage::disk('public')->assertMissing($previous);
        Storage::disk('public')->assertExists($current);

        $this->deleteJson("/api/categories/{$categoryId}")->assertConflict();
        Storage::disk('public')->assertExists($categoryImage);
        $this->deleteJson("/api/products/{$productId}")->assertNoContent();
        Storage::disk('public')->assertMissing($current);
        $this->deleteJson("/api/categories/{$categoryId}")->assertNoContent();
        Storage::disk('public')->assertMissing($categoryImage);
    }

    public function test_order_items_drive_order_totals_and_keep_the_sale_price(): void
    {
        $user = User::factory()->create(['name' => 'Sam Reed']);
        $product = Product::factory()->create(['name' => 'Kettle', 'price_cents' => 1099]);

        $orderId = $this->postJson('/api/orders', ['user_id' => $user->id])
            ->assertCreated()
            ->assertJsonPath('data.customer.name', 'Sam Reed')
            ->assertJsonPath('data.total', '0.00')
            ->json('data.id');

        $itemId = $this->postJson('/api/order-items', [
            'order_id' => $orderId,
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertCreated()
            ->assertJsonPath('data.unit_price', '10.99')
            ->assertJsonPath('data.line_total', '21.98')
            ->json('data.id');

        $this->patchJson("/api/products/{$product->id}", ['price' => '25.00'])->assertOk();
        $this->patchJson("/api/order-items/{$itemId}", ['quantity' => 3])
            ->assertOk()->assertJsonPath('data.line_total', '32.97');
        $this->getJson("/api/order-items/{$itemId}")->assertOk()->assertJsonPath('data.product.name', 'Kettle');
        $this->assertSame($product->id, Order::findOrFail($orderId)->products()->sole()->id);

        $this->patchJson("/api/orders/{$orderId}", ['status' => 'completed'])
            ->assertOk()->assertJsonPath('data.status', 'completed');
        $this->getJson("/api/orders/{$orderId}")->assertOk()
            ->assertJsonPath('data.items.0.product.name', 'Kettle')
            ->assertJsonPath('data.items.0.unit_price', '10.99')
            ->assertJsonPath('data.total', '32.97');

        $this->deleteJson("/api/products/{$product->id}")->assertConflict();
        $this->deleteJson("/api/users/{$user->id}")->assertConflict();
        $this->deleteJson("/api/order-items/{$itemId}")->assertNoContent();
        $this->getJson("/api/orders/{$orderId}")->assertJsonPath('data.total', '0.00');

        $item = OrderItem::factory()->create(['order_id' => $orderId, 'product_id' => $product->id]);
        $this->deleteJson("/api/orders/{$orderId}")->assertNoContent();
        $this->assertDatabaseMissing('order_items', ['id' => $item->id]);
    }

    public function test_dashboard_calculates_counts_and_returns_only_five_recent_orders(): void
    {
        $user = User::factory()->create(['name' => 'Lee Mercer']);
        $product = Product::factory()->create(['price_cents' => 125]);
        $latestId = null;

        for ($i = 0; $i < 6; $i++) {
            $order = Order::factory()->for($user)->create(['created_at' => now()->subDays(6 - $i)]);
            OrderItem::factory()->for($order)->for($product)->create(['quantity' => 2]);
            $latestId = $order->id;
        }

        $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.total_users', 1)
            ->assertJsonPath('data.total_categories', 1)
            ->assertJsonPath('data.total_products', 1)
            ->assertJsonPath('data.total_orders', 6)
            ->assertJsonPath('data.total_revenue', '15.00')
            ->assertJsonCount(5, 'data.latest_orders')
            ->assertJsonPath('data.latest_orders.0.id', $latestId)
            ->assertJsonPath('data.latest_orders.0.customer_name', 'Lee Mercer')
            ->assertJsonPath('data.latest_orders.0.total', '2.50');
    }

    public function test_invalid_inputs_and_pagination_return_json(): void
    {
        $this->postJson('/api/products', ['name' => 'Invalid', 'category_id' => 100, 'price' => '12.345'])
            ->assertUnprocessable()->assertJsonValidationErrors(['category_id', 'price']);
        $this->postJson('/api/order-items', ['order_id' => 100, 'product_id' => 100, 'quantity' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors(['order_id', 'product_id', 'quantity']);
        $this->post('/api/categories', ['name' => 'Invalid', 'image' => UploadedFile::fake()->create('notes.txt')])
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->get('/api/products?per_page=101')->assertUnprocessable()->assertJsonValidationErrors('per_page');

        Product::factory()->count(3)->create();
        $this->getJson('/api/products?per_page=2&page=2')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.current_page', 2);
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('image.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a5CsAAAAASUVORK5CYII='
        ));
    }
}
