<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductReview;
use App\Models\StoreSetting;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    public function store(Request $request, string $id)
    {
        // ponytail: honeypot — bots fill hidden fields, humans skip them
        if ($request->filled('_hp')) {
            return back()->with('success', 'Ulasan berhasil dikirim. Terima kasih!');
        }

        $product = Product::where('is_active', true)->findOrFail($id);

        if (auth()->check()) {
            $alreadyReviewed = $product->reviews()->where('user_id', auth()->id())->exists();
            if ($alreadyReviewed) {
                return back()->withErrors(['rating' => 'Kamu sudah memberikan ulasan untuk produk ini.']);
            }
        }

        $validated = $request->validate([
            'name'   => ['required', 'string', 'max:100'],
            'email'  => ['nullable', 'email', 'max:150'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body'   => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $autoApprove = StoreSetting::get('review_auto_approve', '1') === '1';

        $product->reviews()->create([
            'user_id'     => auth()->id(),
            'name'        => $validated['name'],
            'email'       => $validated['email'] ?? null,
            'rating'      => $validated['rating'],
            'body'        => $validated['body'],
            'is_approved' => $autoApprove,
        ]);

        $message = $autoApprove
            ? 'Ulasan berhasil dikirim. Terima kasih!'
            : 'Ulasan berhasil dikirim dan sedang menunggu persetujuan.';

        return back()->with('success', $message);
    }
}
