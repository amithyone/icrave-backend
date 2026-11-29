<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ICraveMenuSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'admin@icrave.com'],
            [
                'name' => 'iCrave Admin',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        $restaurant = Restaurant::firstOrCreate(
            ['slug' => 'icrave'],
            [
                'owner_id' => $owner->id,
                'name' => 'I Crave',
                'description' => 'Crave The Flavors — Burgers, Subs, Shawarma, Wraps, Sides & Milkshakes. All prices are tax inclusive.',
                'email' => 'support@icrave.com',
                'phone_number' => '+2348000000000',
                'whatsapp_number' => '+2348000000000',
                'address' => 'Lagos, Nigeria',
                'city' => 'Lagos',
                'state' => 'Lagos',
                'country' => 'Nigeria',
                'currency' => '₦',
                'is_active' => true,
                'is_verified' => true,
                'is_open' => true,
                'theme_color' => '#1e6b1e',
                'secondary_color' => '#145214',
            ]
        );

        // Remove existing menu items and categories for this restaurant before seeding
        MenuItem::where('restaurant_id', $restaurant->id)->delete();
        Category::where('restaurant_id', $restaurant->id)->delete();

        $categoriesData = [
            ['name' => 'Burgers', 'slug' => 'icrave-burgers', 'sort_order' => 1],
            ['name' => 'Subs', 'slug' => 'icrave-subs', 'sort_order' => 2],
            ['name' => 'Shawarma', 'slug' => 'icrave-shawarma', 'sort_order' => 3],
            ['name' => 'Wraps', 'slug' => 'icrave-wraps', 'sort_order' => 4],
            ['name' => 'Sides', 'slug' => 'icrave-sides', 'sort_order' => 5],
            ['name' => 'Extra Sauce', 'slug' => 'icrave-extra-sauce', 'sort_order' => 6],
            ['name' => 'Milkshakes', 'slug' => 'icrave-milkshakes', 'sort_order' => 7],
            ['name' => 'Ice Cream (Mary Cream)', 'slug' => 'icrave-ice-cream', 'sort_order' => 8],
            ['name' => 'Beverages', 'slug' => 'icrave-beverages', 'sort_order' => 9],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = Category::create([
                'restaurant_id' => $restaurant->id,
                'name' => $cat['name'],
                'slug' => $cat['slug'],
                'is_active' => true,
                'type' => 'main',
                'sort_order' => $cat['sort_order'],
            ]);
        }

        $items = [
            // BURGERS
            [
                'name' => 'Smash Burger (Single)',
                'description' => 'Smashed beef patty, melted cheddar, house sauce, lettuce, tomato & jalapeño.',
                'price' => 8500,
                'category_slug' => 'icrave-burgers',
                'is_featured' => true,
            ],
            [
                'name' => 'Smash Burger (Double)',
                'description' => 'Double smashed beef patty, melted cheddar, house sauce, lettuce, tomato & jalapeño.',
                'price' => 9500,
                'category_slug' => 'icrave-burgers',
                'is_featured' => true,
            ],
            [
                'name' => 'Smash Burger (Triple)',
                'description' => 'Triple smashed beef patty, melted cheddar, house sauce, lettuce, tomato & jalapeño.',
                'price' => 10500,
                'category_slug' => 'icrave-burgers',
                'is_featured' => true,
            ],
            [
                'name' => 'Zinger Chicken Burger',
                'description' => 'Crispy seasoned chicken fillet, fresh lettuce, tomato, jalapeño & creamy house sauce.',
                'price' => 7500,
                'category_slug' => 'icrave-burgers',
            ],

            // SUBS
            [
                'name' => 'Chicken Fajita Sub',
                'description' => 'Grilled chicken, sautéed peppers & onions, melted cheese, jalapeño & house sauce.',
                'price' => 7500,
                'category_slug' => 'icrave-subs',
            ],
            [
                'name' => 'Philly Steak Sub',
                'description' => 'Tender sliced beef, sautéed peppers & onions, melted cheese, jalapeño & house sauce.',
                'price' => 8000,
                'category_slug' => 'icrave-subs',
            ],

            // SHAWARMA
            [
                'name' => 'Crave Chicken Shawarma',
                'description' => 'Marinated chicken, fresh veggies, jalapeño & our signature garlic sauce, wrapped in pita.',
                'price' => 6500,
                'category_slug' => 'icrave-shawarma',
                'is_featured' => true,
            ],

            // WRAPS
            [
                'name' => 'Signature Shawarma',
                'description' => 'Premium chicken, fresh veggies & special house sauce, wrapped in a tortilla wrap.',
                'price' => 8000,
                'category_slug' => 'icrave-wraps',
            ],
            [
                'name' => 'Crave Chicken Signature Wrap',
                'description' => 'Spicy creamy chicken, lettuce, double sausage & jalapeño in a tortilla wrap.',
                'price' => 8500,
                'category_slug' => 'icrave-wraps',
                'is_featured' => true,
                'is_spicy' => true,
            ],

            // SIDES
            [
                'name' => 'Fries',
                'description' => 'Golden crispy fries.',
                'price' => 5000,
                'category_slug' => 'icrave-sides',
                'is_vegetarian' => true,
            ],
            [
                'name' => 'I Crave Loaded Fries',
                'description' => 'Crispy fries topped with seasoned chicken, cheese sauce, jalapeño and house drizzle.',
                'price' => 7500,
                'category_slug' => 'icrave-sides',
            ],
            [
                'name' => 'Chicken Wings',
                'description' => 'Juicy wings tossed in your choice of sauce (Spicy, Buffalo, Honey Mustard or BBQ).',
                'price' => 7000,
                'category_slug' => 'icrave-sides',
            ],
            [
                'name' => 'Spicy Chicken Strips',
                'description' => 'Crispy, spicy chicken strips served with a dip of your choice.',
                'price' => 6000,
                'category_slug' => 'icrave-sides',
                'is_featured' => true,
                'is_spicy' => true,
            ],

            // EXTRA SAUCE
            [
                'name' => 'BBQ Sauce',
                'description' => 'Rich smoky BBQ dipping sauce.',
                'price' => 2000,
                'category_slug' => 'icrave-extra-sauce',
                'is_vegetarian' => true,
            ],
            [
                'name' => 'Honey Mustard Sauce',
                'description' => 'Sweet and tangy honey mustard dipping sauce.',
                'price' => 2000,
                'category_slug' => 'icrave-extra-sauce',
                'is_vegetarian' => true,
            ],
            [
                'name' => 'Buffalo Sauce',
                'description' => 'Classic zesty buffalo sauce.',
                'price' => 2000,
                'category_slug' => 'icrave-extra-sauce',
                'is_spicy' => true,
            ],
            [
                'name' => 'I Crave Spice Sauce',
                'description' => 'Our signature house spice dipping sauce.',
                'price' => 2000,
                'category_slug' => 'icrave-extra-sauce',
                'is_featured' => true,
                'is_spicy' => true,
            ],

            // MILKSHAKES
            [
                'name' => 'Vanilla Milkshake',
                'description' => 'Creamy classic vanilla milkshake.',
                'price' => 8000,
                'category_slug' => 'icrave-milkshakes',
                'is_vegetarian' => true,
            ],
            [
                'name' => 'Oreo Milkshake',
                'description' => 'Thick milkshake blended with crushed Oreo cookies.',
                'price' => 8000,
                'category_slug' => 'icrave-milkshakes',
                'is_vegetarian' => true,
            ],
            [
                'name' => 'Strawberry Milkshake',
                'description' => 'Rich and fruity strawberry milkshake.',
                'price' => 8000,
                'category_slug' => 'icrave-milkshakes',
                'is_vegetarian' => true,
            ],
            [
                'name' => 'Chocolate Milkshake',
                'description' => 'Indulgent creamy chocolate milkshake.',
                'price' => 8000,
                'category_slug' => 'icrave-milkshakes',
                'is_vegetarian' => true,
            ],
            [
                'name' => 'Caramel Milkshake',
                'description' => 'Smooth caramel milkshake.',
                'price' => 8000,
                'category_slug' => 'icrave-milkshakes',
                'is_vegetarian' => true,
            ],
            [
                'name' => 'I Crave Special Milkshake',
                'description' => 'Premium pistachio blend with a rich, nutty flavor.',
                'price' => 9500,
                'category_slug' => 'icrave-milkshakes',
                'is_featured' => true,
                'is_vegetarian' => true,
            ],

            // ICE CREAM (MARY CREAM)
            [
                'name' => 'Vanilla Ice Cream',
                'description' => 'Mary Cream classic vanilla ice cream.',
                'price' => 5000,
                'category_slug' => 'icrave-ice-cream',
                'is_vegetarian' => true,
            ],
            [
                'name' => 'Chocolate Ice Cream',
                'description' => 'Mary Cream rich chocolate ice cream.',
                'price' => 5000,
                'category_slug' => 'icrave-ice-cream',
                'is_vegetarian' => true,
            ],

            // BEVERAGES
            [
                'name' => 'Soft Drink',
                'description' => 'Chilled soft drink.',
                'price' => 1500,
                'category_slug' => 'icrave-beverages',
                'is_vegetarian' => true,
            ],
            [
                'name' => 'Water',
                'description' => 'Chilled bottled water.',
                'price' => 1000,
                'category_slug' => 'icrave-beverages',
                'is_vegetarian' => true,
            ],
        ];

        foreach ($items as $item) {
            $category = $categories[$item['category_slug']];

            MenuItem::create([
                'restaurant_id' => $restaurant->id,
                'category_id' => $category->id,
                'name' => $item['name'],
                'description' => $item['description'],
                'price' => $item['price'],
                'is_available' => true,
                'is_featured' => $item['is_featured'] ?? false,
                'is_available_for_delivery' => true,
                'is_available_for_pickup' => true,
                'is_available_for_restaurant' => true,
                'is_vegetarian' => $item['is_vegetarian'] ?? false,
                'is_spicy' => $item['is_spicy'] ?? false,
            ]);
        }
    }
}
