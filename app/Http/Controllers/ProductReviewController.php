<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    public function store(Request $request, string $id)
    {
        $product = Product::where('is_active', true)->findOrFail($id);

        $validated = $request->validate([
            'name'   => ['required', 'string', 'max:100'],
            'email'  => ['nullable', 'email', 'max:150'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body'   => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $product->reviews()->create([
            'user_id'    => auth()->id(),
            'name'       => $validated['name'],
            'email'      => $validated['email'] ?? null,
            'rating'     => $validated['rating'],
            'body'       => $validated['body'],
            'is_approved'=> true,
        ]);

        return back()->with('success', 'Ulasan berhasil dikirim. Terima kasih!');
    }
}
