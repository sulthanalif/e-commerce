<?php

use App\Models\Category;
use App\Models\PointReward;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\PointService;

beforeEach(function () {
    StoreSetting::set('point_checkin_enabled', '1');
    StoreSetting::set('point_checkin_points', 5);
    StoreSetting::set('point_checkin_streak_bonus', 20);
});

it('check-in sekali sehari, klik kedua di hari yang sama ditolak', function () {
    $user = pointMember();
    $this->travelTo(now()->setTime(9, 0));

    $this->actingAs($user)->post(route('points.checkin'))->assertSessionHasNoErrors();
    $this->actingAs($user)->post(route('points.checkin'))->assertSessionHasErrors('checkin');

    expect(app(PointService::class)->balance($user->id))->toBe(5);
});

it('tanpa setelan 7 kolom, memakai setelan lama: poin harian plus bonus hari ke-7', function () {
    $user = pointMember();
    $svc  = app(PointService::class);
    $this->travelTo(now()->setTime(9, 0));

    foreach (range(1, 8) as $day) {
        $svc->checkIn($user);
        $this->travel(1)->days();
    }

    // 7 hari x 5 + bonus 20, lalu hari ke-8 kembali 5.
    expect($svc->balance($user->id))->toBe(5 * 8 + 20);
});

it('memakai poin per hari dari admin, lalu hari ke-8 kembali ke poin hari 1', function () {
    StoreSetting::set('point_checkin_day_points', json_encode([1, 2, 3, 4, 5, 6, 50]));
    $user = pointMember();
    $svc  = app(PointService::class);
    $this->travelTo(now()->setTime(9, 0));

    foreach (range(1, 8) as $day) {
        $svc->checkIn($user);
        $this->travel(1)->days();
    }

    expect($svc->balance($user->id))->toBe(1 + 2 + 3 + 4 + 5 + 6 + 50 + 1);
});

it('admin menyimpan 7 kolom poin check-in dan menolak angka negatif', function () {
    \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'setting-payment', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo('setting-payment');
    $base = ['point_rupiah_per_point' => 1000, 'point_base' => 'subtotal', 'point_promo_multiplier' => 10, 'point_promo_payday_from' => 25];

    $this->actingAs($admin)->put(route('admin-settings.promo.update'), $base + ['point_checkin_day_points' => [5, 5, 10, 5, 5, 10, 30]])
        ->assertSessionHasNoErrors();
    expect(app(PointService::class)->checkinDayPoints())->toBe([5, 5, 10, 5, 5, 10, 30]);

    $this->actingAs($admin)->put(route('admin-settings.promo.update'), $base + ['point_checkin_day_points' => [5, 5, -1, 5, 5, 10, 30]])
        ->assertSessionHasErrors('point_checkin_day_points.2');
    $this->actingAs($admin)->put(route('admin-settings.promo.update'), $base + ['point_checkin_day_points' => [5, 5, 5]])
        ->assertSessionHasErrors('point_checkin_day_points');
});

it('hitungan berturut-turut mulai dari 1 lagi kalau ada hari yang terlewat', function () {
    $user = pointMember();
    $svc  = app(PointService::class);
    $this->travelTo(now()->setTime(9, 0));

    $svc->checkIn($user);
    $this->travel(1)->days();
    expect($svc->checkIn($user)->streak)->toBe(2);

    $this->travel(2)->days();
    expect($svc->checkinStatus($user->id)['streak'])->toBe(0)
        ->and($svc->checkIn($user)->streak)->toBe(1);
});

it('menolak check-in saat fitur dimatikan', function () {
    StoreSetting::set('point_checkin_enabled', '0');
    $user = pointMember();

    $this->actingAs($user)->post(route('points.checkin'))->assertSessionHasErrors('checkin');

    expect(app(PointService::class)->balance($user->id))->toBe(0);
});

it('hadiah dari produk memakai gambar produk kalau tidak mengunggah gambar sendiri', function () {
    $product = Product::create([
        'category_id' => Category::create(['name' => 'Aksesoris', 'slug' => 'aksesoris'])->id,
        'name'        => 'Mousepad XL',
        'slug'        => 'mousepad-xl',
        'description' => '-',
        'is_active'   => true,
    ]);
    ProductImage::create(['product_id' => $product->id, 'image_path' => 'products/mousepad.webp', 'order' => 0]);

    $reward = PointReward::create(['product_id' => $product->id, 'name' => 'Mousepad XL', 'points_cost' => 500]);
    expect($reward->fresh()->imagePath())->toBe('products/mousepad.webp');

    $reward->update(['image' => 'point-rewards/sendiri.webp']);
    expect($reward->fresh()->imagePath())->toBe('point-rewards/sendiri.webp');

    // Produk dihapus: hadiah tetap ada sebagai hadiah biasa.
    $product->delete();
    expect($reward->fresh()->product_id)->toBeNull();
});

it('admin mencari produk lalu menyimpan hadiah dari produk; member melihat status check-in', function () {
    \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'point-reward-page', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo('point-reward-page');

    $product = Product::create([
        'category_id' => Category::create(['name' => 'Aksesoris', 'slug' => 'aksesoris'])->id,
        'name' => 'Keyboard Jaya TKL', 'slug' => 'keyboard-jaya-tkl', 'description' => '-', 'is_active' => true,
    ]);

    $this->actingAs($admin)->getJson(route('point-rewards.search-products', ['q' => 'jaya tkl']))
        ->assertOk()->assertJsonFragment(['id' => $product->id, 'name' => 'Keyboard Jaya TKL']);

    $this->actingAs($admin)->post(route('point-rewards.store'), [
        'product_id' => $product->id, 'name' => 'Keyboard Jaya TKL', 'points_cost' => 900, 'is_active' => true,
    ])->assertSessionHasNoErrors();

    expect(PointReward::where('product_id', $product->id)->exists())->toBeTrue();

    $this->actingAs(pointMember())->get(route('points.index'))
        ->assertInertia(fn ($page) => $page->where('checkin.enabled', true)->where('checkin.next_points', 5));
});

it('limits points to the roles chosen in point_roles', function () {
    $member = pointMember();
    Spatie\Permission\Models\Role::firstOrCreate(['name' => 'sales', 'guard_name' => 'web']);
    $sales = User::factory()->create()->assignRole('sales');

    $this->actingAs($sales)->get(route('points.index'))->assertNotFound();
    $this->actingAs($sales)->post(route('points.checkin'))->assertNotFound();
    $this->actingAs($member)->get(route('points.index'))->assertOk();

    StoreSetting::set('point_roles', json_encode(['sales']));
    $this->actingAs($sales)->get(route('points.index'))->assertOk();
    $this->actingAs($member)->get(route('points.index'))->assertNotFound();
});
