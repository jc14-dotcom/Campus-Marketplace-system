<?php

namespace App\Http\Controllers;

use App\Helpers\SearchHelper;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MarketplaceController extends Controller
{
    public function index(Request $request): Response
    {
        $currentUserId = Auth::id();
        $queryText = trim((string) $request->string('q')->value());
        $categoryFilter = trim((string) $request->string('category')->value());
        $sort = (string) $request->string('sort')->value();

        $categories = Category::query()
            ->orderBy('name')
            ->pluck('name')
            ->values();

        $featuredCategories = Category::query()
            ->withCount('products')
            ->orderByDesc('products_count')
            ->orderBy('name')
            ->limit(6)
            ->pluck('name')
            ->values();

        $products = Product::query()
            ->select(['id', 'user_id', 'category_id', 'title', 'description', 'price', 'currency', 'condition', 'status', 'created_at'])
            ->with([
                'category:id,name',
                'images:id,product_id,image_path,sort_order',
                'user' => fn ($query) => $query
                    ->select(['id', 'name', 'avatar_path'])
                    ->withCount('reviewsReceived as reviews_count')
                    ->withAvg('reviewsReceived as average_rating', 'rating'),
            ])
            ->withExists([
                'wishlists as is_saved' => fn ($query) => $query->where('user_id', $currentUserId),
            ])
            ->when($currentUserId, fn ($query) => $query->where('user_id', '!=', $currentUserId))
            ->when($queryText !== '', function ($query) use ($queryText) {
                $query->where('title', 'like', '%'.SearchHelper::escapeLikeWildcards($queryText).'%');
            })
            ->when($categoryFilter !== '' && $categoryFilter !== 'All', function ($query) use ($categoryFilter) {
                $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', $categoryFilter));
            })
            ->when($sort === 'deals', fn ($query) => $query->orderBy('price'))
            ->when($sort === 'best', fn ($query) => $query->orderByDesc('created_at'))
            ->when(!in_array($sort, ['best', 'deals'], true), fn ($query) => $query->latest())
            ->paginate(12)
            ->withQueryString()
            ->through(function (Product $product) {
                $image = $product->images->sortBy('sort_order')->first();

                return [
                    'id' => $product->id,
                    'name' => $product->title,
                    'description' => (string) ($product->description ?? ''),
                    'price' => (float) $product->price,
                    'currency' => $product->currency,
                    'condition' => (string) ($product->condition ?? ''),
                    'status' => (string) ($product->status ?? ''),
                    'createdAt' => optional($product->created_at)->toIso8601String(),
                    'category' => $product->category?->name ?? 'General',
                    'image' => $image ? Storage::url($image->image_path) : '/images/product-placeholder.svg',
                    'isSaved' => (bool) ($product->is_saved ?? false),
                    'url' => route('product.show', $product),
                    'seller' => [
                        'id' => (int) ($product->user?->id ?? 0),
                        'name' => (string) ($product->user?->name ?? 'Seller'),
                        'avatar' => (string) ($product->user?->avatar_url ?? '/images/avatar-default.svg'),
                        'profileUrl' => $product->user ? route('sellers.show', $product->user) : '',
                        'averageRating' => round((float) ($product->user?->average_rating ?? 0), 2),
                        'reviewsCount' => (int) ($product->user?->reviews_count ?? 0),
                    ],
                ];
            });

        return Inertia::render('Marketplace', [
            'categories' => collect(['All'])
                ->merge($categories)
                ->values(),
            'featuredCategories' => collect(['All'])
                ->merge($featuredCategories)
                ->unique()
                ->values(),
            'products' => $products,
            'filters' => [
                'q' => $queryText,
                'category' => $categoryFilter !== '' ? $categoryFilter : 'All',
                'sort' => $sort,
            ],
        ]);
    }
}
