<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'product_id' => ['required', 'integer'],
        ]);

        $count = (int) session('cart_count', 0);
        session(['cart_count' => $count + 1]);

        return back()->with('success', 'Product added to cart.');
    }
}
