<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['module', 'action', 'user_id', 'date_from', 'date_to', 'search']);
        $perPage = $request->integer('per_page', 25);

        $query = ActivityLog::query()
            ->when($filters['module'] ?? null, fn ($q, $v) => $q->where('module', $v))
            ->when($filters['action'] ?? null, fn ($q, $v) => $q->where('action', $v))
            ->when($filters['user_id'] ?? null, fn ($q, $v) => $q->where('user_id', $v))
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($filters['search'] ?? null, fn ($q, $v) =>
                $q->where(fn ($inner) =>
                    $inner->where('description', 'like', "%{$v}%")
                          ->orWhere('actor_label', 'like', "%{$v}%")
                          ->orWhere('ip_address', 'like', "%{$v}%")
                          ->orWhere('subject_label', 'like', "%{$v}%")
                )
            )
            ->orderByDesc('created_at');

        $logs = $query->paginate($perPage)->through(fn ($log) => [
            'id'            => $log->id,
            'actor_label'   => $log->actor_label,
            'module'        => $log->module,
            'action'        => $log->action,
            'description'   => $log->description,
            'subject_label' => $log->subject_label,
            'properties'    => $log->properties,
            'ip_address'    => $log->ip_address,
            'created_at'    => $log->created_at->translatedFormat('d M Y, H:i:s'),
        ]);

        $adminUsers = User::role(['superadmin', 'admin', 'sales'])
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return Inertia::render('access/ActivityLog', [
            'logs'       => $logs,
            'filters'    => $filters,
            'adminUsers' => $adminUsers,
            'modules'    => self::moduleList(),
            'actions'    => self::actionList(),
        ]);
    }

    public static function moduleList(): array
    {
        return [
            'auth'        => 'Autentikasi',
            'user'        => 'Pengguna',
            'role'        => 'Hak Akses',
            'permission'  => 'Izin',
            'order'       => 'Pesanan',
            'product'     => 'Produk',
            'category'    => 'Kategori',
            'brand'       => 'Brand',
            'voucher'     => 'Voucher',
            'discount'    => 'Diskon',
            'blog'        => 'Blog',
            'career'      => 'Karir',
            'landingpage' => 'Halaman Depan',
            'setting'     => 'Setelan',
        ];
    }

    public static function actionList(): array
    {
        return [
            'login'           => 'Login',
            'logout'          => 'Logout',
            'login_failed'    => 'Gagal Login',
            'create'          => 'Buat',
            'update'          => 'Ubah',
            'delete'          => 'Hapus',
            'approve_payment' => 'Setujui Pembayaran',
            'process_order'   => 'Proses Pesanan',
            'request_pickup'  => 'Request Pickup',
            'bulk_pickup'     => 'Bulk Pickup',
            'cancel_order'    => 'Batalkan Pesanan',
            'bulk_update'     => 'Bulk Update',
            'bulk_delete'     => 'Bulk Hapus',
            'import'          => 'Import',
        ];
    }
}
