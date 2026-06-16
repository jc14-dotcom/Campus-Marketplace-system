<?php

namespace App\Services;

use App\Helpers\SearchHelper;
use App\Models\Product;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;

class SellerService
{
    public function paginateDirectory(User $viewer, string $search = ''): LengthAwarePaginator
    {
        $viewerId = (int) $viewer->id;

        $blockedByMeIds = UserBlock::query()
            ->where('blocker_id', $viewerId)
            ->pluck('blocked_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $blockedMeIds = UserBlock::query()
            ->where('blocked_id', $viewerId)
            ->pluck('blocker_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $blockedByMeLookup = array_flip($blockedByMeIds);
        $blockedMeLookup = array_flip($blockedMeIds);

        $sellers = User::query()
            ->select(['id', 'name', 'avatar_path'])
            ->where('id', '!=', $viewerId)
            ->whereHas('products')
            ->with([
                'latestProduct' => fn ($query) => $query->select([
                    'products.id',
                    'products.user_id',
                    'products.title',
                    'products.status',
                ]),
            ])
            ->withCount([
                'followerLinks as followers_count',
                'products as products_count',
                'products as available_products_count' => fn ($query) => $query->where('status', 'available'),
                'reviewsReceived as reviews_count',
            ])
            ->withAvg('reviewsReceived as average_rating', 'rating')
            ->withExists([
                'followerLinks as is_followed' => fn ($query) => $query->where('follower_id', $viewerId),
            ])
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.SearchHelper::escapeLikeWildcards($search).'%'))
            ->orderByDesc('followers_count')
            ->orderByDesc('available_products_count')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $sellers->getCollection()->transform(function (User $seller) use ($blockedByMeLookup, $blockedMeLookup) {
            $sellerId = (int) $seller->id;
            $blockedByMe = isset($blockedByMeLookup[$sellerId]);
            $blockedBySeller = isset($blockedMeLookup[$sellerId]);
            $latestProductId = (int) ($seller->latestProduct?->id ?? 0);

            return [
                'id' => $sellerId,
                'name' => $seller->name,
                'role' => 'Seller',
                'avatar' => $seller->avatar_url,
                'isFollowing' => (bool) ($seller->is_followed ?? false),
                'followersCount' => (int) ($seller->followers_count ?? 0),
                'productsCount' => (int) ($seller->available_products_count ?? 0),
                'averageRating' => round((float) ($seller->average_rating ?? 0), 2),
                'reviewsCount' => (int) ($seller->reviews_count ?? 0),
                'profileUrl' => route('sellers.show', $seller),
                'canFollow' => !$blockedByMe && !$blockedBySeller,
                'canMessage' => !$blockedByMe && !$blockedBySeller && $latestProductId > 0,
                'blockedByMe' => $blockedByMe,
                'blockedBySeller' => $blockedBySeller,
                'defaultInquiryProductId' => $latestProductId > 0 ? $latestProductId : null,
            ];
        });

        return $sellers;
    }

    /**
     * @return array{seller: array<string, mixed>, products: LengthAwarePaginator, filters: array<string, string>, statuses: array<int, string>}
     */
    public function profile(User $viewer, User $seller, string $search = '', string $status = 'available'): array
    {
        $viewerId = (int) $viewer->id;
        $sellerId = (int) $seller->id;

        $normalizedStatus = in_array($status, ['all', 'available', 'reserved', 'sold'], true)
            ? $status
            : 'available';

        $blockedByMe = UserBlock::query()
            ->where('blocker_id', $viewerId)
            ->where('blocked_id', $sellerId)
            ->exists();

        $blockedBySeller = UserBlock::query()
            ->where('blocker_id', $sellerId)
            ->where('blocked_id', $viewerId)
            ->exists();

        $seller->loadMissing([
            'latestProduct' => fn ($query) => $query->select([
                'products.id',
                'products.user_id',
                'products.title',
                'products.status',
            ]),
        ]);
        $seller->loadCount([
            'followerLinks as followers_count',
            'products as products_count',
            'products as available_products_count' => fn ($query) => $query->where('status', 'available'),
            'reviewsReceived as reviews_count',
        ]);
        $seller->loadAvg('reviewsReceived as average_rating', 'rating');

        $isFollowing = $viewer->isFollowingUser($sellerId);

        $products = Product::query()
            ->select(['id', 'user_id', 'category_id', 'title', 'description', 'price', 'currency', 'condition', 'status', 'created_at'])
            ->where('user_id', $sellerId)
            ->with([
                'category:id,name',
                'images:id,product_id,image_path,sort_order',
            ])
            ->withExists([
                'wishlists as is_saved' => fn ($query) => $query->where('user_id', $viewerId),
            ])
            ->when($search !== '', fn ($query) => $query->where('title', 'like', '%'.SearchHelper::escapeLikeWildcards($search).'%'))
            ->when($normalizedStatus !== 'all', fn ($query) => $query->where('status', $normalizedStatus))
            ->latest()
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
                    'category' => $product->category?->name ?? 'General',
                    'condition' => (string) ($product->condition ?? ''),
                    'status' => $product->status,
                    'createdAt' => optional($product->created_at)->toIso8601String(),
                    'image' => $image ? Storage::url($image->image_path) : '/images/product-placeholder.svg',
                    'isSaved' => (bool) ($product->is_saved ?? false),
                    'url' => route('product.show', $product),
                ];
            });

        $latestProductId = (int) ($seller->latestProduct?->id ?? 0);

        return [
            'seller' => [
                'id' => $sellerId,
                'name' => $seller->name,
                'role' => 'Seller',
                'avatar' => $seller->avatar_url,
                'isFollowing' => $isFollowing,
                'followersCount' => (int) ($seller->followers_count ?? 0),
                'productsCount' => (int) ($seller->available_products_count ?? 0),
                'averageRating' => round((float) ($seller->average_rating ?? 0), 2),
                'reviewsCount' => (int) ($seller->reviews_count ?? 0),
                'profileUrl' => route('sellers.show', $seller),
                'isOwnProfile' => $viewerId === $sellerId,
                'canFollow' => $viewerId !== $sellerId && !$blockedByMe && !$blockedBySeller,
                'canMessage' => !$blockedByMe && !$blockedBySeller && $latestProductId > 0,
                'blockedByMe' => $blockedByMe,
                'blockedBySeller' => $blockedBySeller,
                'defaultInquiryProductId' => $latestProductId > 0 ? $latestProductId : null,
            ],
            'products' => $products,
            'filters' => [
                'q' => $search,
                'status' => $normalizedStatus,
            ],
            'statuses' => ['all', 'available', 'reserved', 'sold'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildSellerSummary(User $seller, User $viewer): array
    {
        $sellerId = (int) $seller->id;
        $viewerId = (int) $viewer->id;

        $seller->loadMissing([
            'latestProduct' => fn ($query) => $query->select([
                'products.id',
                'products.user_id',
                'products.title',
                'products.status',
            ]),
        ]);

        $followersCount = isset($seller->followers_count)
            ? (int) $seller->followers_count
            : $seller->followerLinks()->count();

        $productsCount = isset($seller->available_products_count)
            ? (int) $seller->available_products_count
            : $seller->products()->where('status', 'available')->count();

        $reviewsCount = isset($seller->reviews_count)
            ? (int) $seller->reviews_count
            : $seller->reviewsReceived()->count();

        $averageRating = isset($seller->average_rating)
            ? round((float) $seller->average_rating, 2)
            : round((float) $seller->reviewsReceived()->avg('rating'), 2);

        $blockedByMe = UserBlock::query()
            ->where('blocker_id', $viewerId)
            ->where('blocked_id', $sellerId)
            ->exists();

        $blockedBySeller = UserBlock::query()
            ->where('blocker_id', $sellerId)
            ->where('blocked_id', $viewerId)
            ->exists();

        $latestProductId = (int) ($seller->latestProduct?->id ?? 0);

        return [
            'id' => $sellerId,
            'name' => $seller->name,
            'role' => 'Seller',
            'avatar' => $seller->avatar_url,
            'isFollowing' => $viewer->isFollowingUser($sellerId),
            'followersCount' => $followersCount,
            'productsCount' => $productsCount,
            'averageRating' => $averageRating,
            'reviewsCount' => $reviewsCount,
            'profileUrl' => route('sellers.show', $seller),
            'isOwnProfile' => $viewerId === $sellerId,
            'canFollow' => $viewerId !== $sellerId && !$blockedByMe && !$blockedBySeller,
            'canMessage' => !$blockedByMe && !$blockedBySeller && $latestProductId > 0,
            'blockedByMe' => $blockedByMe,
            'blockedBySeller' => $blockedBySeller,
            'defaultInquiryProductId' => $latestProductId > 0 ? $latestProductId : null,
        ];
    }
}
