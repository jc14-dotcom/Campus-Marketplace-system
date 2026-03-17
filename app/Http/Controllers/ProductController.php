<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('ProductCreate', [
            'categories' => Category::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'statuses' => ['available', 'reserved', 'sold'],
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = Product::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('product.show', $product)
            ->with('success', 'Product created successfully.');
    }

    public function show(Product $product): Response
    {
        $product->load(['user', 'category']);

        return Inertia::render('ProductPage', [
            'product' => [
                'id' => $product->id,
                'name' => $product->title,
                'price' => (float) $product->price,
                'description' => $product->description,
                'image' => '/images/product-placeholder.svg',
                'category' => $product->category?->name ?? 'General',
                'status' => $product->status,
                'condition' => $product->condition,
            ],
            'seller' => [
                'id' => $product->user->id,
                'name' => $product->user->name,
                'role' => 'Seller',
                'avatar' => '/images/avatar-default.svg',
            ],
            'canEdit' => Auth::id() === $product->user_id,
        ]);
    }

    public function edit(Product $product): Response
    {
        abort_unless(Auth::id() === $product->user_id, 403);

        return Inertia::render('ProductEdit', [
            'product' => [
                'id' => $product->id,
                'title' => $product->title,
                'description' => $product->description,
                'price' => (float) $product->price,
                'condition' => $product->condition,
                'status' => $product->status,
                'category_id' => $product->category_id,
            ],
            'categories' => Category::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'statuses' => ['available', 'reserved', 'sold'],
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        abort_unless(Auth::id() === $product->user_id, 403);

        $product->update($request->validated());

        return redirect()
            ->route('product.show', $product)
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        abort_unless(Auth::id() === $product->user_id, 403);

        $product->delete();

        return redirect()
            ->route('marketplace.index')
            ->with('success', 'Product deleted successfully.');
    }
}
