<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $catalog = [
                'Home & Living' => ['Arc Table Lamp', 'Stoneware Planter', 'Linen Throw', 'Oak Tray'],
                'Office' => ['Desk Pad', 'Daily Planner', 'Notebook Set', 'Pen Stand'],
                'Kitchen' => ['Ceramic Mug', 'Pour-Over Set', 'Serving Bowl', 'Glass Carafe'],
                'Travel' => ['Canvas Weekender', 'Packing Cubes', 'Travel Tumbler', 'Passport Wallet'],
                'Accessories' => ['Canvas Tote', 'Leather Key Loop', 'Zip Pouch', 'Card Holder'],
                'Tech' => ['Laptop Stand', 'Braided USB Cable', 'Desk Charger', 'Cable Organizer'],
            ];

            $customers = User::factory()->count(12)->create();
            foreach ($catalog as $name => $names) {
                $category = Category::firstOrCreate(
                    ['name' => $name],
                    Category::factory()->raw(['name' => $name]),
                );

                foreach ($names as $productName) {
                    Product::firstOrCreate(
                        ['category_id' => $category->id, 'name' => $productName],
                        Product::factory()->for($category)->raw(['name' => $productName]),
                    );
                }
            }

            $products = Product::all();
            for ($i = 0; $i < 18; $i++) {
                $date = fake()->dateTimeBetween('-21 days');
                $order = Order::factory()->for($customers->random())->create([
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                foreach ($products->random(fake()->numberBetween(1, 4)) as $product) {
                    OrderItem::factory()->for($order)->for($product)->create([
                        'unit_price_cents' => $product->price_cents,
                        'created_at' => $date,
                        'updated_at' => $date,
                    ]);
                }
            }
        });
    }
}
