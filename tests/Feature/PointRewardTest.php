<?php

use App\Models\PointRedemption;
use App\Models\PointReward;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\UserPoint;
use App\Services\PointService;
use Spatie\Permission\Models\Permission;

$member = function (int $points) {
    $user = User::factory()->create();
    UserPoint::create(['user_id' => $user->id, 'points' => $points, 'type' => 'adjustment', 'note' => 'saldo awal']);

    return $user;
};

it('menukar poin: saldo dan stok berkurang, permintaan menunggu admin', function () use ($member) {
    $user   = $member(1000);
    $reward = PointReward::create(['name' => 'Mousepad', 'points_cost' => 600, 'stock' => 2]);

    $this->actingAs($user)->post(route('points.redeem', $reward))->assertSessionHasNoErrors();

    expect(app(PointService::class)->balance($user->id))->toBe(400)
        ->and($reward->fresh()->stock)->toBe(1)
        ->and(PointRedemption::where('user_id', $user->id)->first()->status)->toBe('pending');
});

it('menolak penukaran kalau poin kurang, stok habis, atau hadiah disembunyikan', function () use ($member) {
    $user = $member(500);
    $mahal = PointReward::create(['name' => 'Headset', 'points_cost' => 600]);
    $habis = PointReward::create(['name' => 'Kaos', 'points_cost' => 100, 'stock' => 0]);
    $mati  = PointReward::create(['name' => 'Stiker', 'points_cost' => 10, 'is_active' => false]);

    foreach ([$mahal, $habis, $mati] as $r) {
        $this->actingAs($user)->post(route('points.redeem', $r))->assertSessionHasErrors('reward');
    }

    expect(app(PointService::class)->balance($user->id))->toBe(500)
        ->and(PointRedemption::count())->toBe(0);
});

it('tidak bisa memakai saldo yang sama dua kali', function () use ($member) {
    $user   = $member(600);
    $reward = PointReward::create(['name' => 'Mousepad', 'points_cost' => 600]);

    $this->actingAs($user)->post(route('points.redeem', $reward))->assertSessionHasNoErrors();
    $this->actingAs($user)->post(route('points.redeem', $reward))->assertSessionHasErrors('reward');

    expect(app(PointService::class)->balance($user->id))->toBe(0);
});

it('mengembalikan poin dan stok sekali saat admin menolak', function () use ($member) {
    Permission::firstOrCreate(['name' => 'point-reward-page', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo('point-reward-page');

    $user       = $member(1000);
    $reward     = PointReward::create(['name' => 'Mousepad', 'points_cost' => 600, 'stock' => 1]);
    $redemption = app(PointService::class)->redeem($user, $reward);

    $url = route('point-rewards.redemptions.update', $redemption);
    $this->actingAs($admin)->patch($url, ['status' => 'rejected'])->assertSessionHasErrors('admin_note');
    $this->actingAs($admin)->patch($url, ['status' => 'rejected', 'admin_note' => 'Stok gudang kosong'])->assertSessionHasNoErrors();
    $this->actingAs($admin)->patch($url, ['status' => 'completed'])->assertSessionHasErrors('status');

    expect(app(PointService::class)->balance($user->id))->toBe(1000)
        ->and($reward->fresh()->stock)->toBe(1);

    $this->actingAs($admin)->get(route('point-rewards.redemptions'))->assertOk();
    $this->actingAs($admin)->get(route('point-rewards.index'))->assertOk();
    $this->actingAs($user)->get(route('point-rewards.redemptions'))->assertForbidden();
    $this->actingAs($user)->get(route('points.rewards'))->assertOk();
});

it('mereset saldo di tanggal reset lalu menggeser ke periode berikutnya', function () use ($member) {
    $user = $member(750);
    $svc  = app(PointService::class);
    StoreSetting::set('point_reset_enabled', '1');
    StoreSetting::set('point_reset_date', '2027-01-01');
    StoreSetting::set('point_reset_interval_months', '12');

    expect($svc->resetIfDue(\Carbon\Carbon::parse('2026-12-31')))->toBeNull()
        ->and($svc->balance($user->id))->toBe(750);

    expect($svc->resetIfDue(\Carbon\Carbon::parse('2027-01-01')))->toBe(1)
        ->and($svc->balance($user->id))->toBe(0)
        ->and(StoreSetting::get('point_reset_date'))->toBe('2028-01-01');

    // Dijalankan lagi di hari yang sama: tidak ada reset ganda.
    expect($svc->resetIfDue(\Carbon\Carbon::parse('2027-01-01')))->toBeNull();
});

it('tidak mereset kalau setelan reset mati', function () use ($member) {
    $user = $member(750);
    StoreSetting::set('point_reset_enabled', '0');
    StoreSetting::set('point_reset_date', '2020-01-01');

    expect(app(PointService::class)->resetIfDue())->toBeNull()
        ->and(app(PointService::class)->balance($user->id))->toBe(750);
});

it('menyimpan setelan reset dan menolak tanggal yang sudah lewat', function () {
    Permission::firstOrCreate(['name' => 'setting-payment', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo('setting-payment');
    $base = ['point_rupiah_per_point' => 1000, 'point_base' => 'subtotal', 'point_promo_multiplier' => 10,
        'point_promo_twin_date' => true, 'point_promo_payday' => true, 'point_promo_payday_from' => 25];

    $this->actingAs($admin)->put(route('admin-settings.promo.update'), $base + [
        'point_reset_enabled' => true, 'point_reset_date' => now()->subDay()->toDateString(), 'point_reset_interval_months' => 12,
    ])->assertSessionHasErrors('point_reset_date');

    // Reset mati: tanggal lama boleh dibiarkan di form.
    $this->actingAs($admin)->put(route('admin-settings.promo.update'), $base + [
        'point_reset_enabled' => false, 'point_reset_date' => '2020-01-01', 'point_reset_interval_months' => 12,
    ])->assertSessionHasNoErrors();

    $next = now()->addMonth()->toDateString();
    $this->actingAs($admin)->put(route('admin-settings.promo.update'), $base + [
        'point_reset_enabled' => true, 'point_reset_date' => $next, 'point_reset_interval_months' => 6,
    ])->assertSessionHasNoErrors();

    expect(StoreSetting::get('point_reset_enabled'))->toBe('1')
        ->and(StoreSetting::get('point_reset_date'))->toBe($next)
        ->and(StoreSetting::get('point_reset_interval_months'))->toBe('6');
});

it('tidak mengembalikan poin kalau penukaran dibuat sebelum reset', function () use ($member) {
    $user       = $member(1000);
    $reward     = PointReward::create(['name' => 'Mousepad', 'points_cost' => 600, 'stock' => 1]);
    $redemption = app(PointService::class)->redeem($user, $reward);

    StoreSetting::set('point_reset_enabled', '1');
    StoreSetting::set('point_reset_date', now()->addDay()->toDateString());
    $this->travel(2)->days();
    app(PointService::class)->resetIfDue();

    expect(app(PointService::class)->updateRedemption($redemption, 'rejected', 'Stok kosong'))->toBeTrue()
        ->and(app(PointService::class)->balance($user->id))->toBe(0)
        ->and($reward->fresh()->stock)->toBe(1);
});
