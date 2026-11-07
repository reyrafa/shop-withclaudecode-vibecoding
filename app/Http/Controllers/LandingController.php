<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;

class LandingController extends Controller
{
    /**
     * Show the public landing page with the latest products.
     */
    public function __invoke(): View
    {
        return view('landing', [
            'latestProducts' => Product::query()
                ->select(['id', 'category_id', 'name', 'description', 'price', 'stock', 'created_at'])
                ->with('category:id,name')
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
