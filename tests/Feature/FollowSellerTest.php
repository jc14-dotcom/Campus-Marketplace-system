<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FollowSellerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_follow_and_unfollow_a_seller(): void
    {
        /** @var User $follower */
        $follower = User::factory()->createOne();
        /** @var User $seller */
        $seller = User::factory()->createOne();

        $this->actingAs($follower)
            ->postJson(route('sellers.follow', $seller))
            ->assertOk()
            ->assertJson([
                'sellerId' => (int) $seller->id,
                'isFollowing' => true,
            ]);

        $this->assertDatabaseHas('user_follows', [
            'follower_id' => $follower->id,
            'following_id' => $seller->id,
        ]);

        $this->actingAs($follower)
            ->deleteJson(route('sellers.unfollow', $seller))
            ->assertOk()
            ->assertJson([
                'sellerId' => (int) $seller->id,
                'isFollowing' => false,
            ]);

        $this->assertDatabaseMissing('user_follows', [
            'follower_id' => $follower->id,
            'following_id' => $seller->id,
        ]);
    }

    public function test_user_cannot_follow_self(): void
    {
        /** @var User $user */
        $user = User::factory()->createOne();

        $this->actingAs($user)
            ->postJson(route('sellers.follow', $user))
            ->assertForbidden();
    }
}
