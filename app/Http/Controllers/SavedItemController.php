<?php

namespace App\Http\Controllers;

use App\Helpers\SearchHelper;
use App\Models\Category;
use App\Models\Product;
use App\Notifications\ProductSavedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SavedItemController extends Controller
{
    public function index(Request $request): Response
    {
        $queryText = trim((string) $request->string('q')->value());
        $categoryFilter = trim((string) $request->string('category')->value());

        $categories = Category::query()
            ->orderBy('name')
            ->pluck('name')
            ->values();

        $products = Product::query()
            ->select(['id', 'user_id', 'category_id', 'title', 'price', 'currency', 'created_at'])
            ->with([
                'category:id,name',
                'images:id,product_id,image_path,sort_order',
            ])
            ->whereHas('wishlists', fn ($query) => $query->where('user_id', Auth::id()))
            ->when($queryText !== '', function ($query) use ($queryText) {
                $query->where('title', 'like', '%'.SearchHelper::escapeLikeWildcards($queryText).'%');
            })
            ->when($categoryFilter !== '' && $categoryFilter !== 'All', function ($query) use ($categoryFilter) {
                $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', $categoryFilter));
            })
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(function (Product $product) {
                $image = $product->images->sortBy('sort_order')->first();

                return [
                    'id' => $product->id,
                    'name' => $product->title,
                    'price' => (float) $product->price,
                    'currency' => $product->currency,
                    'rating' => 0,
                    'category' => $product->category?->name ?? 'General',
                    'image' => $image ? Storage::url($image->image_path) : '/images/product-placeholder.svg',
                    'isSaved' => true,
                    'url' => route('product.show', $product),
                ];
            });

        return Inertia::render('SavedItems', [
            'categories' => collect(['All'])->merge($categories)->values(),
            'products' => $products,
            'filters' => [
                'q' => $queryText,
                'category' => $categoryFilter !== '' ? $categoryFilter : 'All',
            ],
        ]);
    }

    public function store(Product $product): RedirectResponse
    {
        $wasCreated = Auth::user()->wishlists()->where('product_id', $product->id)->doesntExist();

        Auth::user()->wishlists()->firstOrCreate([
            'product_id' => $product->id,
        ]);

        if ($wasCreated && $product->user_id !== Auth::id()) {
            $product->load('user:id,name,avatar_path');
            $product->user?->notify(new ProductSavedNotification(Auth::user(), $product));
        }

        return back();
    }

    public function destroy(Product $product): RedirectResponse
    {
        Auth::user()->wishlists()->where('product_id', $product->id)->delete();

        return back();
    }
}
