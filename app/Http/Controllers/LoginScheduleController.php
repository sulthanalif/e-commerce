<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginScheduleRequest;
use App\Models\User;
use App\Services\LoginScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class LoginScheduleController extends Controller implements HasMiddleware
{
    public function __construct(private LoginScheduleService $schedule) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:login-schedule-page', only: ['index']),
            new Middleware('can:login-schedule-edit', only: ['update']),
        ];
    }

    public function index(): Response
    {
        return Inertia::render('access/LoginSchedule', [
            'schedule' => $this->schedule->config(),
            'roles'    => Role::whereNotIn('name', LoginScheduleService::UNSCHEDULABLE_ROLES)
                ->orderBy('name')
                ->pluck('name'),
            // Hanya akun staff — pelanggan dan affiliate tidak dijadwalkan, jadi tidak
            // perlu pemilih dengan pencarian: jumlahnya puluhan, bukan ribuan.
            'staff'    => User::whereHas('roles', fn ($q) => $q->whereNotIn('name', ['user', 'affiliate']))
                ->with('roles:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'email'])
                ->map(fn (User $u) => [
                    'id'    => $u->id,
                    'name'  => $u->name,
                    'email' => $u->email,
                    'roles' => $u->roles->pluck('name')->values(),
                ]),
            'warnMinutes' => LoginScheduleService::WARN_MINUTES,
        ]);
    }

    public function update(LoginScheduleRequest $request): RedirectResponse
    {
        $this->schedule->save($request->validated());

        return back()->with('success', 'Jadwal login berhasil disimpan.');
    }
}
