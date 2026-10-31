<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PointRedemption;
use App\Models\PointReward;
use App\Models\Product;
use App\Services\PointService;
use App\Support\SearchTerms;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin: kelola hadiah tukar poin dan proses permintaan penukaran dari member.
 * Satu permission (point-reward-page) untuk keduanya. Akses dicek di routes/web.php.
 */
class PointRewardController extends Controller
{
    public function __construct(private PointService $points) {}

    public function index(Request $request): Response
    {
        $rewards = PointReward::query()
            ->with('product:id,name', 'product.primaryImage')
            ->when($request->input('search'), fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('order')->orderBy('points_cost')
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString()
            ->through(fn (PointReward $r) => [
                'id'          => $r->id,
                'name'        => $r->name,
                'description' => $r->description,
                'image'       => $r->imagePath(),
                'own_image'   => (bool) $r->image,
                'points_cost' => $r->points_cost,
                'stock'       => $r->stock,
                'is_active'   => $r->is_active,
                'order'       => $r->order,
                'product'     => $r->product ? ['id' => $r->product->id, 'name' => $r->product->name] : null,
            ]);

        return Inertia::render('points/Rewards', [
            'rewards' => $rewards,
            'filters' => $request->only(['search', 'per_page']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['image'] = $request->file('image')?->store('point-rewards', 'public');

        $reward = PointReward::create($data);
        ActivityLog::record('point-reward', 'create', "Menambah hadiah poin: {$reward->name}", PointReward::class, $reward->id, $reward->name);

        return back()->with('success', 'Hadiah ditambahkan.');
    }

    public function update(Request $request, PointReward $reward): RedirectResponse
    {
        $data = $this->validated($request);
        unset($data['image']);
        if ($request->hasFile('image')) {
            $reward->image && Storage::disk('public')->delete($reward->image);
            $data['image'] = $request->file('image')->store('point-rewards', 'public');
        }

        $reward->update($data);
        ActivityLog::record('point-reward', 'update', "Mengubah hadiah poin: {$reward->name}", PointReward::class, $reward->id, $reward->name);

        return back()->with('success', 'Hadiah diperbarui.');
    }

    public function destroy(PointReward $reward): RedirectResponse
    {
        // Riwayat penukaran tetap aman: point_reward_id jadi null, nama hadiah tersalin di reward_name.
        $reward->image && Storage::disk('public')->delete($reward->image);
        $reward->delete();
        ActivityLog::record('point-reward', 'delete', "Menghapus hadiah poin: {$reward->name}", PointReward::class, $reward->id, $reward->name);

        return back()->with('success', 'Hadiah dihapus.');
    }

    /** Pencarian produk untuk hadiah "Dari produk". Stok ditampilkan sebagai info, tidak dipotong saat penukaran. */
    public function searchProducts(Request $request): JsonResponse
    {
        $query = Product::query()
            ->where('is_active', true)
            ->with('primaryImage')
            ->withSum('skus as stock', 'stock');

        foreach (SearchTerms::split($request->string('q')->trim()) as $term) {
            $query->where('name', 'like', "%{$term}%");
        }

        return response()->json(
            $query->orderBy('name')->limit(20)->get()->map(fn (Product $p) => [
                'id'          => $p->id,
                'name'        => $p->name,
                'description' => $p->short_description,
                'image'       => $p->primaryImage?->image_path,
                'stock'       => (int) $p->stock,
            ]),
        );
    }

    public function redemptions(Request $request): Response
    {
        $status = $request->input('status');

        $redemptions = PointRedemption::with('user:id,name,email')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($request->input('search'), fn ($q, $s) => $q->where(fn ($q) => $q
                ->where('reward_name', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"))))
            ->latest()
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString()
            ->through(fn (PointRedemption $r) => [
                'id'          => $r->id,
                'reward_name' => $r->reward_name,
                'points'      => $r->points,
                'status'      => $r->status,
                'admin_note'  => $r->admin_note,
                'created_at'  => $r->created_at->locale('id')->translatedFormat('d M Y, H:i'),
                'user'        => $r->user?->only(['name', 'email']),
            ]);

        return Inertia::render('points/Redemptions', [
            'redemptions'  => $redemptions,
            'filters'      => $request->only(['search', 'per_page', 'status']),
            'pendingCount' => PointRedemption::where('status', 'pending')->count(),
        ]);
    }

    public function updateRedemption(Request $request, PointRedemption $redemption): RedirectResponse
    {
        $data = $request->validate([
            'status'     => ['required', 'in:' . implode(',', array_keys(PointRedemption::STATUS_LABELS))],
            'admin_note' => ['nullable', 'string', 'max:255', 'required_if:status,rejected'],
        ], [
            'admin_note.required_if' => 'Tulis alasan penolakan supaya member tahu.',
        ]);

        $skipped = $this->points->updateRedemption($redemption, $data['status'], $data['admin_note'] ?? null);
        ActivityLog::record('point-redemption', 'update', "Status penukaran {$redemption->reward_name} jadi {$data['status']}", PointRedemption::class, $redemption->id, $redemption->reward_name);

        return back()->with('success', $skipped
            ? 'Penukaran ditolak. Poin tidak dikembalikan karena penukaran ini dibuat sebelum reset poin terakhir.'
            : 'Status penukaran diperbarui.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'product_id'  => ['nullable', 'ulid', 'exists:products,id'],
            'name'        => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'points_cost' => ['required', 'integer', 'min:1'],
            'stock'       => ['nullable', 'integer', 'min:0'],
            'is_active'   => ['boolean'],
            'order'       => ['nullable', 'integer', 'min:0'],
        ], [
            'required' => ':attribute wajib diisi.',
            'integer'  => ':attribute harus angka bulat.',
            'min'      => ':attribute minimal :min.',
            'image'    => 'File harus berupa gambar.',
            'mimes'    => 'Gambar harus JPG, PNG, atau WEBP.',
            'max'      => ':attribute terlalu besar.',
        ], [
            'product_id' => 'Produk', 'name' => 'Nama hadiah', 'points_cost' => 'Harga poin', 'stock' => 'Stok', 'image' => 'Gambar', 'order' => 'Urutan',
        ]) + ['order' => 0];
    }
}
