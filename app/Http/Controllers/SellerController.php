<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SellerService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SellerController extends Controller
{
    public function __construct(private readonly SellerService $sellerService)
    {
    }

    public function index(Request $request): Response
    {
        $this->authorize('viewDirectory', User::class);

        $search = trim((string) $request->string('q')->value());
        $sellers = $this->sellerService->paginateDirectory($request->user(), $search);

        return Inertia::render('Sellers/Index', [
            'sellers' => $sellers,
            'filters' => [
                'q' => $search,
            ],
        ]);
    }

    public function show(Request $request, User $seller): Response
    {
        $this->authorize('viewProfile', $seller);

        $search = trim((string) $request->string('q')->value());
        $status = trim((string) $request->string('status')->value());

        return Inertia::render('Sellers/Show', $this->sellerService->profile(
            $request->user(),
            $seller,
            $search,
            $status !== '' ? $status : 'available',
        ));
    }
}
