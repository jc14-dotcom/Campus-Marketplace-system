<?php

namespace App\Http\Controllers;

use App\Helpers\SearchHelper;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Notifications\NewSellerProductNotification;
use App\Services\SellerService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(private readonly SellerService $sellerService)
    {
    }

    public function mine(Request $request): Response
    {
        $queryText = trim((string) $request->string('q')->value());
        $status = trim((string) $request->string('status')->value());

        $products = Product::query()
            ->select(['id', 'user_id', 'category_id', 'title', 'price', 'currency', 'status', 'updated_at'])
            ->with(['category', 'images'])
            ->where('user_id', Auth::id())
            ->when($queryText !== '', function ($query) use ($queryText) {
                $query->where('title', 'like', '%'.SearchHelper::escapeLikeWildcards($queryText).'%');
            })
            ->when($status !== '' && $status !== 'all', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(9)
            ->withQueryString()
            ->through(function (Product $product) use ($queryText, $status) {
                $detailQuery = array_filter([
                    'from' => 'my-listings',
                    'listings_q' => $queryText !== '' ? $queryText : null,
                    'listings_status' => $status !== '' ? $status : null,
                ], fn ($value) => $value !== null && $value !== '');

                $detailUrl = route('product.show', $product);
                if (count($detailQuery) > 0) {
                    $detailUrl .= '?'.http_build_query($detailQuery);
                }

                $editUrl = route('products.edit', $product);
                if (count($detailQuery) > 0) {
                    $editUrl .= '?'.http_build_query($detailQuery);
                }

                return [
                    'id' => $product->id,
                    'name' => $product->title,
                    'price' => (float) $product->price,
                    'currency' => $product->currency,
                    'category' => $product->category?->name ?? 'General',
                    'status' => $product->status,
                    'updatedAt' => optional($product->updated_at)->format('M d, Y h:i A'),
                    'image' => $this->resolveProductImage($product),
                    'url' => $detailUrl,
                    'editUrl' => $editUrl,
                    'deleteUrl' => route('products.destroy', $product),
                ];
            });

        return Inertia::render('MyListings', [
            'products' => $products,
            'filters' => [
                'q' => $queryText,
                'status' => $status !== '' ? $status : 'all',
            ],
            'statuses' => ['all', 'available', 'reserved', 'sold'],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Product::class);

        return Inertia::render('ProductCreate', [
            'categories' => Category::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'statuses' => ['available', 'reserved', 'sold'],
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $validated = $request->safe()->except('images');

        $product = Product::query()->create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        if ($request->hasFile('images')) {
            $this->saveImages($product, $request->file('images', []));
        }

        $seller = $request->user();
        $seller->followers()->each(function ($follower) use ($seller, $product) {
            $follower->notify(new NewSellerProductNotification($seller, $product));
        });

        return redirect()
            ->route('product.show', $product)
            ->with('success', 'Product created successfully.');
    }

    public function show(Product $product): Response
    {
        $this->authorize('view', $product);

        $product->load([
            'user' => fn ($query) => $query
                ->with([
                    'latestProduct' => fn ($latestProductQuery) => $latestProductQuery->select([
                        'products.id',
                        'products.user_id',
                        'products.title',
                        'products.status',
                    ]),
                ])
                ->withCount([
                    'followerLinks as followers_count',
                    'products as available_products_count' => fn ($productQuery) => $productQuery->where('status', 'available'),
                ]),
            'category',
            'images',
        ]);

        $isSaved = Auth::check()
            ? $product->wishlists()->where('user_id', Auth::id())->exists()
            : false;

        $images = $product->images
            ->sortBy('sort_order')
            ->map(fn ($image) => Storage::url($image->image_path))
            ->values();

        return Inertia::render('ProductPage', [
            'product' => [
                'id' => $product->id,
                'name' => $product->title,
                'price' => (float) $product->price,
                'currency' => $product->currency,
                'description' => $product->description,
                'image' => $this->resolveProductImage($product),
                'images' => $images,
                'category' => $product->category?->name ?? 'General',
                'status' => $product->status,
                'condition' => $product->condition,
                'isSaved' => $isSaved,
            ],
            'seller' => $this->sellerService->buildSellerSummary($product->user, Auth::user()),
            'canEdit' => Auth::id() === $product->user_id,
        ]);
    }

    public function edit(Product $product): Response
    {
        $this->authorize('update', $product);

        $product->load('images');

        return Inertia::render('ProductEdit', [
            'product' => [
                'id' => $product->id,
                'title' => $product->title,
                'description' => $product->description,
                'price' => (float) $product->price,
                'currency' => $product->currency,
                'condition' => $product->condition,
                'status' => $product->status,
                'category_id' => $product->category_id,
                'image' => $this->resolveProductImage($product),
                'images' => $product->images
                    ->sortBy('sort_order')
                    ->map(fn ($image) => Storage::url($image->image_path))
                    ->values(),
            ],
            'categories' => Category::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'statuses' => ['available', 'reserved', 'sold'],
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $validated = $request->safe()->except('images');

        $product->update($validated);

        if ($request->hasFile('images')) {
            $this->deleteProductImages($product);
            $this->saveImages($product, $request->file('images', []));
        }

        $returnContext = array_filter(
            $request->only(['from', 'listings_q', 'listings_status', 'seller', 'seller_q', 'seller_status']),
            fn ($value) => $value !== null && $value !== ''
        );

        return redirect()
            ->route('product.show', array_merge(['product' => $product], $returnContext))
            ->with('success', 'Product updated successfully.');
    }

    public function markAsSold(Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        if ($product->status !== 'sold') {
            $product->update([
                'status' => 'sold',
            ]);
        }

        return back()->with('success', 'Product marked as sold.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $this->deleteProductImages($product);

        $product->delete();

        $fromListings = str_contains((string) request()->headers->get('referer'), '/my-listings');

        return redirect()
            ->route($fromListings ? 'products.mine' : 'marketplace.index')
            ->with('success', 'Product deleted successfully.');
    }

    private function resolveProductImage(Product $product): string
    {
        $image = $product->images->sortBy('sort_order')->first()
            ?? $product->images()->orderBy('sort_order')->first();

        if (!$image) {
            return '/images/product-placeholder.svg';
        }

        return Storage::url($image->image_path);
    }

    /**
     * @param array<int, UploadedFile> $files
     */
    private function saveImages(Product $product, array $files): void
    {
        foreach ($files as $index => $file) {
            $storedPath = $this->storeOptimizedImage($file);

            $product->images()->create([
                'image_path' => $storedPath,
                'sort_order' => $index,
            ]);
        }
    }

    private function deleteProductImages(Product $product): void
    {
        $product->loadMissing('images');

        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->image_path);
            $image->delete();
        }
    }

    private function storeOptimizedImage(UploadedFile $file): string
    {
        if (!function_exists('imagecreatetruecolor')) {
            return $file->store('products', 'public');
        }

        $path = $file->getRealPath();
        $imageInfo = $path ? @getimagesize($path) : false;

        if (!$imageInfo || !isset($imageInfo[2])) {
            return $file->store('products', 'public');
        }

        [$originalWidth, $originalHeight, $type] = $imageInfo;

        if ($originalWidth < 1 || $originalHeight < 1) {
            return $file->store('products', 'public');
        }

        $source = $this->createImageResource($path, $type);
        if (!$source) {
            return $file->store('products', 'public');
        }

        $maxDimension = 1600;
        $ratio = min($maxDimension / $originalWidth, $maxDimension / $originalHeight, 1);
        $targetWidth = (int) max(1, round($originalWidth * $ratio));
        $targetHeight = (int) max(1, round($originalHeight * $ratio));

        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        if (!$target) {
            imagedestroy($source);
            return $file->store('products', 'public');
        }

        if ($type === IMAGETYPE_PNG || $type === IMAGETYPE_WEBP) {
            imagealphablending($target, false);
            imagesavealpha($target, true);
            $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
            imagefilledrectangle($target, 0, 0, $targetWidth, $targetHeight, $transparent);
        }

        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $originalWidth, $originalHeight);

        $storedPath = $this->encodeAndStoreImage($target, $type);

        imagedestroy($target);
        imagedestroy($source);

        if (!$storedPath) {
            return $file->store('products', 'public');
        }

        return $storedPath;
    }

    private function createImageResource(string $path, int $type)
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };
    }

    private function encodeAndStoreImage($image, int $originalType): ?string
    {
        $filenameBase = 'products/'.Str::uuid();
        $binary = null;
        $extension = null;

        if (function_exists('imagewebp')) {
            ob_start();
            imagewebp($image, null, 80);
            $binary = ob_get_clean();
            $extension = 'webp';
        } elseif ($originalType === IMAGETYPE_PNG) {
            ob_start();
            imagepng($image, null, 7);
            $binary = ob_get_clean();
            $extension = 'png';
        } else {
            ob_start();
            imagejpeg($image, null, 82);
            $binary = ob_get_clean();
            $extension = 'jpg';
        }

        if (!is_string($binary) || $binary === '') {
            return null;
        }

        $path = $filenameBase.'.'.$extension;
        Storage::disk('public')->put($path, $binary);

        return $path;
    }
}
