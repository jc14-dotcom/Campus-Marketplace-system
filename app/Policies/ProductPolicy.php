<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function view(User $user, Product $product): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('create item') || $user->hasRole('Admin') || $user->hasRole('Student') || (int) $user->id > 0;
    }

    public function update(User $user, Product $product): bool
    {
        return (int) $user->id === (int) $product->user_id
            || $user->can('edit own item')
            || $user->can('moderate item');
    }

    public function delete(User $user, Product $product): bool
    {
        return (int) $user->id === (int) $product->user_id
            || $user->can('delete own item')
            || $user->can('moderate item');
    }
}
