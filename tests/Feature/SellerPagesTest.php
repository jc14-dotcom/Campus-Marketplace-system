<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sellers_directory_page_is_displayed(): void
    {
        /** @var User $viewer */
        $viewer = User::factory()->createOne();
        /** @var User $seller */
        $seller = User::factory()->createOne(['name' => 'Alice Seller']);

        Product::query()->create([
            'user_id' => $seller->id,
            'title' => 'Campus Calculator',
            'description' => 'Scientific calculator in good condition.',
            'price' => 550,
            'currency' => 'PHP',
            'condition' => 'Good',
            'status' => 'available',
        ]);

        $response = $this
            ->actingAs($viewer)
            ->get(route('sellers.index'));

        $response->assertOk();
        $response->assertSee('Alice Seller');
    }

    public function test_seller_profile_page_shows_uploaded_products(): void
    {
        /** @var User $viewer */
        $viewer = User::factory()->createOne();
        /** @var User $seller */
        $seller = User::factory()->createOne(['name' => 'Book Seller']);

        Product::query()->create([
            'user_id' => $seller->id,
            'title' => 'Accounting Fundamentals',
            'description' => 'Used textbook with annotations.',
            'price' => 300,
            'currency' => 'PHP',
            'condition' => 'Fair',
            'status' => 'available',
        ]);

        $response = $this
            ->actingAs($viewer)
            ->get(route('sellers.show', $seller));

        $response->assertOk();
        $response->assertSee('Accounting Fundamentals');
    }
}
