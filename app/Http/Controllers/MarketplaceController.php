<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class MarketplaceController extends Controller
{
    public function index(): Response
    {
        $categories = Category::query()
            ->orderBy('name')
            ->pluck('name')
            ->values();

        $products = Product::query()
            ->with('category')
            ->latest()
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->title,
                'price' => (float) $product->price,
                'rating' => 0,
                'category' => $product->category?->name ?? 'General',
                'image' => '/images/product-placeholder.svg',
                'url' => route('product.show', $product),
            ]);

        return Inertia::render('Marketplace', [
            'navItems' => [
                ['label' => 'Home', 'href' => '/marketplace'],
                ['label' => 'Best Sellers', 'href' => '/marketplace?sort=best'],
                ['label' => 'Deals', 'href' => '/marketplace?sort=deals'],
                ['label' => 'Sell', 'href' => route('products.create')],
            ],
            'categories' => collect(['All'])
                ->merge($categories)
                ->values(),
            'cartCount' => (int) session('cart_count', 0),
            'products' => $products,
        ]);
    }
}
