<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed realistic categories and products.
     *
     * Each product is [name, description, price, stock, is_available].
     *
     * @var array<string, list<array{0: string, 1: string, 2: float, 3: int, 4?: bool}>>
     */
    private const CATALOG = [
        'Electronics' => [
            ['Apple iPhone 15 128GB', ' 6.1-inch Super Retina XDR display, A16 Bionic chip and a 48MP main camera.', 799.00, 25],
            ['Samsung Galaxy S24', 'Dynamic AMOLED 2X display, Snapdragon 8 Gen 3 and an AI-enhanced camera system.', 749.99, 18],
            ['Sony WH-1000XM5 Headphones', 'Industry-leading noise cancelling wireless headphones with 30-hour battery life.', 349.99, 4],
            ['Apple AirPods Pro (2nd Gen)', 'Active noise cancellation, adaptive transparency and USB-C charging case.', 249.00, 40],
            ['Logitech MX Master 3S Mouse', 'Ergonomic wireless mouse with quiet clicks and 8K DPI tracking.', 99.99, 0],
            ['Anker 737 Power Bank 24,000mAh', '140W two-way fast charging power bank with smart digital display.', 109.99, 32],
        ],
        'Computers & Laptops' => [
            ['MacBook Air 13" M3', '13.6-inch Liquid Retina display, Apple M3 chip, 8GB RAM and 256GB SSD.', 1099.00, 14],
            ['Dell XPS 15', '15.6-inch OLED display, Intel Core i7, 16GB RAM and 512GB SSD.', 1599.99, 8],
            ['Lenovo ThinkPad E14', 'Business laptop with Ryzen 5, 16GB RAM and a durable spill-resistant keyboard.', 749.00, 3],
            ['Samsung 27" Odyssey Gaming Monitor', 'QHD 165Hz curved gaming monitor with 1ms response time.', 329.99, 20],
            ['Keychron K8 Wireless Keyboard', 'Tenkeyless hot-swappable mechanical keyboard with Bluetooth and RGB backlight.', 89.00, 45],
        ],
        'Home & Kitchen' => [
            ['Instant Pot Duo 7-in-1 6Qt', 'Electric pressure cooker, slow cooker, rice cooker, steamer and more.', 89.95, 30],
            ['Ninja Air Fryer Max XL', '5.5-quart air fryer that crisps, roasts, reheats and dehydrates.', 129.99, 22],
            ['Keurig K-Elite Coffee Maker', 'Single-serve K-Cup coffee maker with strong brew and iced settings.', 139.00, 2],
            ['Lodge 12" Cast Iron Skillet', 'Pre-seasoned cast iron skillet, ready to use on the stove, oven or campfire.', 34.90, 60],
            ['Dyson V8 Cordless Vacuum', 'Lightweight cordless vacuum with up to 40 minutes of fuel-free run time.', 349.99, 0],
            ['Cuisinart 12-Piece Knife Set', 'Stainless steel knife set with matching blade guards.', 49.99, 28],
        ],
        'Clothing' => [
            ['Levi\'s 501 Original Fit Jeans', 'Classic straight-leg jeans with button fly, made from durable denim.', 69.50, 55],
            ['Nike Dri-FIT Running T-Shirt', 'Sweat-wicking, lightweight tee designed for training and running.', 29.99, 80],
            ['Patagonia Better Sweater Fleece', 'Warm, soft full-zip fleece jacket made from recycled polyester.', 139.00, 16],
            ['Carhartt Duck Work Jacket', 'Heavyweight cotton duck jacket with quilted flannel lining.', 119.99, 5],
            ['Hanes Cotton Crew Socks (6-Pack)', 'Cushioned everyday crew socks with reinforced heel and toe.', 14.99, 120],
        ],
        'Shoes' => [
            ['Nike Air Force 1 \'07', 'Iconic leather basketball-inspired sneakers with Air cushioning.', 115.00, 35],
            ['Adidas Ultraboost Light', 'Responsive running shoes with Light BOOST midsole and Primeknit upper.', 190.00, 12],
            ['Converse Chuck Taylor All Star', 'Timeless canvas high-top sneakers with a vulcanized rubber sole.', 65.00, 48],
            ['Timberland 6-Inch Premium Boot', 'Waterproof nubuck leather boots with padded collar.', 198.00, 0],
        ],
        'Books' => [
            ['Atomic Habits by James Clear', 'A proven framework for building good habits and breaking bad ones.', 16.99, 90],
            ['The Pragmatic Programmer', '20th anniversary edition of the classic guide to software craftsmanship.', 49.99, 24],
            ['Dune by Frank Herbert', 'The best-selling science fiction novel of all time, in paperback.', 11.99, 70],
            ['Clean Code by Robert C. Martin', 'A handbook of agile software craftsmanship.', 39.99, 4],
        ],
        'Sports & Outdoors' => [
            ['Yeti Rambler 20oz Tumbler', 'Double-wall vacuum insulated stainless steel tumbler with MagSlider lid.', 35.00, 65],
            ['Coleman Sundome 4-Person Tent', 'Easy-to-pitch dome tent with WeatherTec system and large windows.', 99.99, 11],
            ['Manduka PRO Yoga Mat', 'High-density, ultra-durable yoga mat with lifetime guarantee.', 128.00, 19],
            ['Bowflex SelectTech 552 Dumbbells (Pair)', 'Adjustable dumbbells replacing 15 sets of weights, 5 to 52.5 lbs each.', 429.00, 6],
            ['Wilson Evolution Indoor Basketball', 'Official size composite leather basketball for indoor courts.', 69.95, 38, false],
        ],
        'Beauty & Personal Care' => [
            ['CeraVe Hydrating Facial Cleanser', 'Gentle, non-foaming cleanser with ceramides and hyaluronic acid, 16 oz.', 15.99, 100],
            ['Philips Sonicare 4100 Toothbrush', 'Rechargeable electric toothbrush with pressure sensor and 2-minute timer.', 49.95, 42],
            ['Dove Men+Care Body Wash (3-Pack)', 'Hydrating body wash with micro-moisture technology.', 17.49, 3],
            ['Braun Series 7 Electric Shaver', 'Wet and dry electric foil shaver with 5-in-1 SmartCare center.', 179.99, 15],
        ],
    ];

    public function run(): void
    {
        foreach (self::CATALOG as $categoryName => $products) {
            $category = Category::query()->firstOrCreate(['name' => $categoryName]);

            foreach ($products as $product) {
                Product::query()->updateOrCreate(
                    ['category_id' => $category->id, 'name' => $product[0]],
                    [
                        'description' => trim($product[1]),
                        'price' => $product[2],
                        'stock' => $product[3],
                        'is_available' => $product[4] ?? true,
                    ],
                );
            }
        }
    }
}
