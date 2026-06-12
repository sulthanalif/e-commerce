<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\IpBlacklist;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class IpBlacklistController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:ip-blacklist-page', only: ['index']),
            new Middleware('can:ip-blacklist-create', only: ['store']),
            new Middleware('can:ip-blacklist-edit', only: ['update']),
            new Middleware('can:ip-blacklist-delete', only: ['destroy']),
            new Middleware('can:ip-blacklist-toggle', only: ['toggleActive']),
        ];
    }

    public function index(Request $request)
    {
        $query = IpBlacklist::with('creator:id,name')
            ->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('ip_address', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%");
            });
        }

        if ($request->input('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->input('status') !== null) {
            $query->where('is_active', $request->boolean('status'));
        }

        $blacklists = $query->paginate($request->input('per_page', 15))
            ->withQueryString()
            ->through(fn ($item) => [
                'id'            => $item->id,
                'ip_address'    => $item->ip_address,
                'reason'        => $item->reason,
                'type'          => $item->type,
                'blocked_until' => $item->blocked_until?->toISOString(),
                'is_active'     => $item->is_active,
                'is_expired'    => $item->isExpired(),
                'created_by'    => $item->creator?->name,
                'created_at'    => $item->created_at->toISOString(),
            ]);

        return Inertia::render('security/IpBlacklist', [
            'blacklists' => $blacklists,
            'filters'    => $request->only(['search', 'type', 'status', 'per_page']),
        ]);
    }

    public function store(Request $request)
    {
        if (empty($request->blocked_until)) {
            $request->merge(['blocked_until' => null]);
        }

        $validated = $request->validate([
            'ip_address'    => ['required', 'ip', 'max:45'],
            'reason'        => ['nullable', 'string', 'max:255'],
            'blocked_until' => ['nullable', 'date', 'after:now'],
        ]);

        $validated['type'] = $validated['blocked_until'] ? 'temporary' : 'permanent';

        try {
            $existing = IpBlacklist::where('ip_address', $validated['ip_address'])
                ->where('is_active', true)
                ->first();

            if ($existing) {
                return redirect()->back()->withErrors(['message' => "IP {$validated['ip_address']} sudah ada dalam daftar blacklist aktif."]);
            }

            $entry = IpBlacklist::create([
                ...$validated,
                'is_active'  => true,
                'created_by' => auth()->id(),
            ]);

            ActivityLog::record('security', 'create', "Memblokir IP: {$entry->ip_address} ({$entry->type})", IpBlacklist::class, $entry->id, $entry->ip_address);

            return redirect()->back()->with('success', "IP {$entry->ip_address} berhasil diblokir.");
        } catch (\Throwable $th) {
            Log::error('Error creating IP blacklist: ' . $th->getMessage());
            return redirect()->back()->withErrors(['message' => 'Kesalahan saat memblokir IP.']);
        }
    }

    public function update(Request $request, string $id)
    {
        if (empty($request->blocked_until)) {
            $request->merge(['blocked_until' => null]);
        }

        $validated = $request->validate([
            'ip_address'    => ['required', 'ip', 'max:45'],
            'reason'        => ['nullable', 'string', 'max:255'],
            'blocked_until' => ['nullable', 'date', 'after:now'],
        ]);

        $validated['type'] = $validated['blocked_until'] ? 'temporary' : 'permanent';

        try {
            $entry = IpBlacklist::findOrFail($id);
            $entry->update($validated);

            ActivityLog::record('security', 'update', "Update blacklist IP: {$entry->ip_address}", IpBlacklist::class, $entry->id, $entry->ip_address);

            return redirect()->back()->with('success', "IP {$entry->ip_address} berhasil diperbarui.");
        } catch (\Throwable $th) {
            Log::error('Error updating IP blacklist: ' . $th->getMessage());
            return redirect()->back()->withErrors(['message' => 'Kesalahan saat memperbarui blacklist IP.']);
        }
    }

    public function toggleActive(string $id)
    {
        try {
            $entry  = IpBlacklist::findOrFail($id);
            $entry->update(['is_active' => !$entry->is_active]);
            $status = $entry->is_active ? 'diaktifkan' : 'dinonaktifkan';

            ActivityLog::record('security', 'update', "IP {$entry->ip_address} {$status}", IpBlacklist::class, $entry->id, $entry->ip_address);

            return redirect()->back()->with('success', "IP {$entry->ip_address} berhasil {$status}.");
        } catch (\Throwable $th) {
            Log::error('Error toggling IP blacklist: ' . $th->getMessage());
            return redirect()->back()->withErrors(['message' => 'Kesalahan saat mengubah status blacklist IP.']);
        }
    }

    public function destroy(string $id)
    {
        try {
            $entry = IpBlacklist::findOrFail($id);
            $ip    = $entry->ip_address;
            $entry->delete();

            ActivityLog::record('security', 'delete', "Menghapus blacklist IP: {$ip}", IpBlacklist::class, $id, $ip);

            return redirect()->back()->with('success', "Blacklist IP {$ip} berhasil dihapus.");
        } catch (\Throwable $th) {
            Log::error('Error deleting IP blacklist: ' . $th->getMessage());
            return redirect()->back()->withErrors(['message' => 'Kesalahan saat menghapus blacklist IP.']);
        }
    }
}
