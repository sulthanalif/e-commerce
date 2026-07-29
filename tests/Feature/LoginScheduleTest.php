<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LoginScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LoginScheduleTest extends TestCase
{
    use RefreshDatabase;

    /** Senin 10:00 — di dalam jendela default 08:00-17:00 Sen-Jum. */
    private const INSIDE = '2026-08-03 10:00:00';

    /** Senin 19:00 — hari benar, jam sudah lewat. */
    private const AFTER_HOURS = '2026-08-03 19:00:00';

    /** Sabtu 10:00 — jam benar, hari tidak dicentang. */
    private const WEEKEND = '2026-08-08 10:00:00';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function schedule(array $overrides = []): void
    {
        app(LoginScheduleService::class)->save(array_merge([
            'is_active'  => true,
            'start_time' => '08:00',
            'end_time'   => '17:00',
            'days'       => [1, 2, 3, 4, 5],
            'roles'      => ['admin'],
        ], $overrides));
    }

    private function staff(string $role = 'admin'): User
    {
        $user = User::factory()->withoutTwoFactor()->create();
        $user->assignRole(Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']));

        return $user;
    }

    /** Route PUT dibungkus `can:login-schedule-page` juga, jadi butuh dua-duanya. */
    private function scheduleEditor(): User
    {
        $user = $this->staff('superadmin');

        foreach (['login-schedule-page', 'login-schedule-edit'] as $name) {
            $user->givePermissionTo(
                \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']),
            );
        }

        return $user;
    }

    private function attemptLogin(User $user)
    {
        return $this->post(route('login.store'), [
            'email'    => $user->email,
            'password' => 'password',
        ]);
    }

    public function test_status_nonaktif_membuat_jadwal_tidak_berlaku(): void
    {
        Carbon::setTestNow(self::AFTER_HOURS);
        $this->schedule(['is_active' => false]);

        $this->attemptLogin($this->staff());

        $this->assertAuthenticated();
    }

    public function test_login_di_dalam_jam_kerja_berhasil(): void
    {
        Carbon::setTestNow(self::INSIDE);
        $this->schedule();

        $this->attemptLogin($this->staff());

        $this->assertAuthenticated();
    }

    public function test_login_di_luar_jam_kerja_ditolak(): void
    {
        Carbon::setTestNow(self::AFTER_HOURS);
        $this->schedule();

        $this->attemptLogin($this->staff())->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_di_hari_yang_tidak_dicentang_ditolak(): void
    {
        Carbon::setTestNow(self::WEEKEND);
        $this->schedule();

        $this->attemptLogin($this->staff())->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_role_yang_tidak_dicentang_tidak_terpengaruh(): void
    {
        Carbon::setTestNow(self::AFTER_HOURS);
        $this->schedule(['roles' => ['admin']]);

        $this->attemptLogin($this->staff('finance'));

        $this->assertAuthenticated();
    }

    public function test_superadmin_selalu_dikecualikan(): void
    {
        Carbon::setTestNow(self::AFTER_HOURS);
        $this->schedule(['roles' => ['admin', 'superadmin']]);

        $superadmin = $this->staff('superadmin');
        $superadmin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $this->attemptLogin($superadmin);

        $this->assertAuthenticated();
    }

    public function test_akun_yang_dikecualikan_bebas_walau_rolenya_kena(): void
    {
        Carbon::setTestNow(self::AFTER_HOURS);
        $user = $this->staff();
        $this->schedule(['excluded_user_ids' => [$user->id]]);

        $this->attemptLogin($user);

        $this->assertAuthenticated();
    }

    public function test_akun_tambahan_kena_aturan_walau_rolenya_tidak_dicentang(): void
    {
        Carbon::setTestNow(self::AFTER_HOURS);
        $user = $this->staff('finance');
        $this->schedule(['roles' => ['admin'], 'included_user_ids' => [$user->id]]);

        $this->attemptLogin($user)->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_sesi_aktif_ditendang_setelah_jam_tutup(): void
    {
        Carbon::setTestNow(self::INSIDE);
        $this->schedule();
        $user = $this->staff();

        $this->attemptLogin($user);
        $this->assertAuthenticated();

        Carbon::setTestNow(self::AFTER_HOURS);

        $this->get(route('dashboard'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_halaman_pengaturan_hanya_untuk_yang_punya_permission(): void
    {
        Carbon::setTestNow(self::INSIDE);

        $this->actingAs($this->staff('admin'))
            ->get(route('login-schedule.index'))
            ->assertForbidden();

        $superadmin = $this->staff('superadmin');
        $superadmin->givePermissionTo(
            \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'login-schedule-page', 'guard_name' => 'web']),
        );

        $this->actingAs($superadmin)
            ->get(route('login-schedule.index'))
            ->assertOk();
    }

    public function test_menyimpan_jadwal_lewat_halaman_pengaturan(): void
    {
        Carbon::setTestNow(self::INSIDE);

        $editor = $this->scheduleEditor();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        $this->actingAs($editor)
            ->put(route('login-schedule.update'), [
                'is_active'  => true,
                'start_time' => '09:00',
                'end_time'   => '16:00',
                'days'       => [1, 3, 5],
                'roles'      => ['admin'],
            ])->assertSessionHasNoErrors();

        $config = app(LoginScheduleService::class)->config();
        $this->assertTrue($config['is_active']);
        $this->assertSame('16:00', $config['end_time']);
        $this->assertSame([1, 3, 5], $config['days']);
    }

    public function test_jendela_melewati_tengah_malam_ditolak_validasi(): void
    {
        Carbon::setTestNow(self::INSIDE);

        $this->actingAs($this->scheduleEditor())
            ->put(route('login-schedule.update'), [
                'is_active'  => true,
                'start_time' => '22:00',
                'end_time'   => '06:00',
                'days'       => [1],
            ])->assertSessionHasErrors('end_time');
    }

    public function test_pesan_penolakan_selalu_urut_senin_ke_minggu(): void
    {
        // Urutan centang di form bisa acak; pesannya tidak boleh ikut acak.
        $this->schedule(['days' => [2, 3, 4, 5, 1]]);

        $this->assertStringContainsString(
            'Senin, Selasa, Rabu, Kamis, Jumat',
            app(LoginScheduleService::class)->denialMessage(),
        );

        $this->assertSame([1, 2, 3, 4, 5], app(LoginScheduleService::class)->config()['days']);
    }

    public function test_window_ends_at_hanya_terisi_saat_jendela_buka(): void
    {
        $service = app(LoginScheduleService::class);
        $user    = $this->staff();
        $this->schedule();

        Carbon::setTestNow(self::INSIDE);
        $this->assertSame('17:00', $service->windowEndsAt($user)?->format('H:i'));

        Carbon::setTestNow(self::AFTER_HOURS);
        $this->assertNull($service->windowEndsAt($user));
    }
}
