<?php

namespace App\Http\Controllers\Master;

use App\Support\SearchTerms;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ProductReview;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ReviewAdminController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:review-page',    only: ['index']),
            new Middleware('can:review-approve', only: ['approve', 'toggleAutoApprove', 'bulkApprove']),
            new Middleware('can:review-delete',  only: ['destroy', 'bulkDestroy']),
        ];
    }

    public function index(Request $request)
    {
        $search  = $request->input('search');
        $rating  = $request->input('rating');
        $status  = $request->input('status');
        $perPage = (int) $request->input('per_page', 10);

        $reviews = ProductReview::with(['product:id,name', 'user:id,name'])
            // Pencarian per kata, sama seperti katalog: setiap kata wajib cocok
            // (AND) tapi boleh di kolom mana pun (OR). Cari "budi monitor" jadi
            // menemukan ulasan Budi untuk produk monitor apa pun.
            ->tap(function ($query) use ($search) {
                foreach (SearchTerms::split($search) as $term) {
                    $like = "%{$term}%";
                    $query->where(function ($q) use ($like) {
                        $q->where('name', 'like', $like)
                          ->orWhere('body', 'like', $like)
                          ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', $like));
                    });
                }
            })
            ->when($rating, fn ($q) => $q->where('rating', $rating))
            ->when($status !== null && $status !== '', fn ($q) => $q->where('is_approved', $status === '1'))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('master/Reviews', [
            'reviews'     => $reviews,
            'filters'     => compact('search', 'rating', 'status'),
            'autoApprove' => StoreSetting::get('review_auto_approve', '1') === '1',
        ]);
    }

    public function approve(string $id)
    {
        try {
            $review = ProductReview::findOrFail($id);
            $review->update(['is_approved' => ! $review->is_approved]);

            $label = $review->is_approved ? 'disetujui' : 'ditolak';
            ActivityLog::record('review', 'approve', "Ulasan dari {$review->name} {$label}", null, $id);

            return back()->with('success', "Ulasan berhasil {$label}.");
        } catch (\Throwable $th) {
            Log::error('Error toggle review approval: ' . $th->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat mengubah status ulasan.');
        }
    }

    public function bulkApprove(Request $request)
    {
        $validated = $request->validate([
            'ids'        => ['required', 'array', 'min:1'],
            'ids.*'      => ['string'],
            'is_approved'=> ['required', 'boolean'],
        ]);

        try {
            $count  = ProductReview::whereIn('id', $validated['ids'])->update(['is_approved' => $validated['is_approved']]);
            $label  = $validated['is_approved'] ? 'disetujui' : 'ditolak';

            ActivityLog::record('review', 'bulk-approve', "Bulk {$label} {$count} ulasan");

            return back()->with('success', "{$count} ulasan berhasil {$label}.");
        } catch (\Throwable $th) {
            Log::error('Error bulk approve reviews: ' . $th->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat memproses bulk action.');
        }
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['string'],
        ]);

        try {
            $count = ProductReview::whereIn('id', $validated['ids'])->delete();

            ActivityLog::record('review', 'bulk-delete', "Bulk hapus {$count} ulasan");

            return back()->with('success', "{$count} ulasan berhasil dihapus.");
        } catch (\Throwable $th) {
            Log::error('Error bulk delete reviews: ' . $th->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat menghapus ulasan.');
        }
    }

    public function toggleAutoApprove()
    {
        $current = StoreSetting::get('review_auto_approve', '1');
        $new     = $current === '1' ? '0' : '1';
        StoreSetting::set('review_auto_approve', $new);

        $label = $new === '1' ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLog::record('review', 'setting', "Persetujuan otomatis ulasan {$label}");

        return back()->with('success', "Persetujuan otomatis ulasan berhasil {$label}.");
    }

    public function destroy(string $id)
    {
        try {
            $review = ProductReview::findOrFail($id);
            ActivityLog::record('review', 'delete', "Menghapus ulasan dari {$review->name}", null, $id);
            $review->delete();

            return back()->with('success', 'Ulasan berhasil dihapus.');
        } catch (\Throwable $th) {
            Log::error('Error delete review: ' . $th->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat menghapus ulasan.');
        }
    }
}
