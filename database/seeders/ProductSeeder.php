<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed 30 sample products across a few categories, covering every availability state.
     */
    public function run(): void
    {
        $categories = Category::query()->get();

        if ($categories->isEmpty()) {
            $categories = Category::factory(5)->create();
        }

        Product::factory(20)->recycle($categories)->create();
        Product::factory(4)->lowStock()->recycle($categories)->create();
        Product::factory(4)->outOfStock()->recycle($categories)->create();
        Product::factory(2)->unavailable()->recycle($categories)->create();
    }
}
