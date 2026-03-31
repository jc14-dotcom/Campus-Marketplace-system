<?php

namespace App\Providers;

use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use App\Policies\ConversationPolicy;
use App\Policies\ProductPolicy;
use App\Policies\SellerPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Conversation::class, ConversationPolicy::class);
        Gate::policy(User::class, SellerPolicy::class);

        Vite::prefetch(concurrency: 3);
    }
}
