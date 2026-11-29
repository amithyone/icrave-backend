<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuItemImagesSeeder extends Seeder
{
    public function run(): void
    {
        // Curated high-res Unsplash food photos matched to each I Crave menu item
        $map = [
            // Burgers
            'Smash Burger (Single)' => 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=600&h=450&fit=crop&q=80',
            'Smash Burger (Double)' => 'https://images.unsplash.com/photo-1553979459-d2229ba7433b?w=600&h=450&fit=crop&q=80',
            'Smash Burger (Triple)' => 'https://images.unsplash.com/photo-1586190848861-99aa4a171e90?w=600&h=450&fit=crop&q=80',
            'Zinger Chicken Burger' => 'https://images.unsplash.com/photo-1615297928064-24977384d0da?w=600&h=450&fit=crop&q=80',

            // Subs
            'Chicken Fajita Sub' => 'https://images.unsplash.com/photo-1509722747041-616f39b57569?w=600&h=450&fit=crop&q=80',
            'Philly Steak Sub' => 'https://images.unsplash.com/photo-1550507992-eb63ffee0847?w=600&h=450&fit=crop&q=80',

            // Shawarma & Wraps
            'Crave Chicken Shawarma' => 'https://images.unsplash.com/photo-1529006557810-274b9b2fc783?w=600&h=450&fit=crop&q=80',
            'Signature Shawarma' => 'https://images.unsplash.com/photo-1561651823-34feb02250e4?w=600&h=450&fit=crop&q=80',
            'Crave Chicken Signature Wrap' => 'https://images.unsplash.com/photo-1626700051175-6818013e1d4f?w=600&h=450&fit=crop&q=80',

            // Sides
            'Fries' => 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=600&h=450&fit=crop&q=80',
            'I Crave Loaded Fries' => 'https://images.unsplash.com/photo-1585109649139-366815a0d713?w=600&h=450&fit=crop&q=80',
            'Chicken Wings' => 'https://images.unsplash.com/photo-1567620832903-9fc6debc209f?w=600&h=450&fit=crop&q=80',
            'Spicy Chicken Strips' => 'https://images.unsplash.com/photo-1562967914-608f82629710?w=600&h=450&fit=crop&q=80',

            // Extra Sauces
            'BBQ Sauce' => 'https://images.unsplash.com/photo-1472476443507-c7a5948772fc?w=600&h=450&fit=crop&q=80',
            'Honey Mustard Sauce' => 'https://images.unsplash.com/photo-1528750997573-59b89d56f4f7?w=600&h=450&fit=crop&q=80',
            'Buffalo Sauce' => 'https://images.unsplash.com/photo-1588166524941-3bf61a9c41db?w=600&h=450&fit=crop&q=80',
            'I Crave Spice Sauce' => 'https://images.unsplash.com/photo-1625944230945-1b7dd3b949ab?w=600&h=450&fit=crop&q=80',

            // Milkshakes
            'Vanilla Milkshake' => 'https://images.unsplash.com/photo-1572490122747-3968b75cc699?w=600&h=450&fit=crop&q=80',
            'Oreo Milkshake' => 'https://images.unsplash.com/photo-1563805042-7684c019e1cb?w=600&h=450&fit=crop&q=80',
            'Strawberry Milkshake' => 'https://images.unsplash.com/photo-1579954115545-a95591f28bfc?w=600&h=450&fit=crop&q=80',
            'Chocolate Milkshake' => 'https://images.unsplash.com/photo-1541658016709-82535e94bc69?w=600&h=450&fit=crop&q=80',
            'Caramel Milkshake' => 'https://images.unsplash.com/photo-1553787499-6f9133860278?w=600&h=450&fit=crop&q=80',
            'I Crave Special Milkshake' => 'https://images.unsplash.com/photo-1577805947697-89e18249d767?w=600&h=450&fit=crop&q=80',

            // Ice Cream
            'Vanilla Ice Cream' => 'https://images.unsplash.com/photo-1570197788417-0e82375c9371?w=600&h=450&fit=crop&q=80',
            'Chocolate Ice Cream' => 'https://images.unsplash.com/photo-1563805042-7684c019e1cb?w=600&h=450&fit=crop&q=80',

            // Beverages
            'Soft Drink' => 'https://images.unsplash.com/photo-1581006852262-e4307cf6283a?w=600&h=450&fit=crop&q=80',
            'Water' => 'https://images.unsplash.com/photo-1548839140-29a749e1cf4d?w=600&h=450&fit=crop&q=80',
        ];

        $fallbackUrl = 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=600&h=450&fit=crop&q=80';
        $updated = 0;
        $failed = [];

        foreach (MenuItem::all() as $item) {
            $url = $map[$item->name] ?? $fallbackUrl;
            $filename = 'menu-items/icrave-' . $item->id . '-' . Str::slug($item->name) . '.jpg';

            try {
                $response = Http::timeout(20)->withHeaders([
                    'User-Agent' => 'Mozilla/5.0',
                ])->get($url);

                if ($response->successful() && strlen($response->body()) > 5000) {
                    Storage::disk('public')->put($filename, $response->body());
                    $item->update(['image' => $filename]);
                    $updated++;
                    $this->command?->info("✓ {$item->name} -> {$filename}");
                } else {
                    $failed[] = $item->name . ' (HTTP ' . $response->status() . ')';
                }
            } catch (\Throwable $e) {
                $failed[] = $item->name . ' (' . $e->getMessage() . ')';
            }
        }

        $this->command?->info("Seeded {$updated} menu item images.");
        if (! empty($failed)) {
            $this->command?->warn('Failed: ' . implode(', ', $failed));
        }
    }
}
