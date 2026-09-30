<?php

use App\Models\Order;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\FaspayService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Mail::fake();
    StoreSetting::set('payment_gateway', 'faspay');
    StoreSetting::set('faspay_merchant_id', '98765');
    StoreSetting::set('faspay_merchant_name', 'Jaya PC');
    StoreSetting::set('faspay_user_id', 'bot98765');
    StoreSetting::set('faspay_password', 'rahasia');
    // Payment Channel Inquiry: 409 sengaja kode di luar FaspayService::CHANNELS.
    Http::fake(['*/cvr/100001/10' => Http::response(['response_code' => '00', 'payment_channel' => [
        ['pg_code' => '402', 'pg_name' => 'Permata'], ['pg_code' => '800', 'pg_name' => 'BRI'], ['pg_code' => '409', 'pg_name' => 'ATMB'],
    ]])]);

    $this->order = Order::create([
        'order_number' => 'ORD-FASPAY-1', 'total_product_price' => 500000, 'shipping_cost' => 10000,
        'grand_total' => 510000, 'status' => 'pending', 'payment_method' => 'faspay',
        'guest_email' => 'pembeli@example.com', 'receiver_name' => 'Budi', 'receiver_phone' => '081234567890',
        'faspay_bill_no' => 'ORD-FASPAY-1', 'faspay_trx_id' => '9876530200004184',
    ]);
});

$notify = fn (string $billNo, string $status, ?string $signature = null) => [
    'request' => 'Payment Notification', 'trx_id' => '9876530200004184', 'merchant_id' => '98765',
    'merchant' => 'Jaya PC', 'bill_no' => $billNo, 'payment_status_code' => $status,
    'payment_status_desc' => 'Payment Success', 'bill_total' => '510000', 'payment_total' => '510000',
    'payment_channel_uid' => '702', 'payment_channel' => 'BCA Virtual Account',
    'signature' => $signature ?? sha1(md5('bot98765' . 'rahasia' . $billNo . $status)),
];

it('menghitung signature sesuai rumus dokumentasi Faspay', function () {
    expect(app(FaspayService::class)->signature('ORD-1', '510000'))
        ->toBe(sha1(md5('bot98765rahasiaORD-1510000')));
});

it('menandai order lunas dari notifikasi yang valid', function () use ($notify) {
    $this->postJson(route('webhooks.faspay'), $notify('ORD-FASPAY-1', '2'))
        ->assertOk()->assertJsonPath('response_code', '00');

    $order = $this->order->fresh();
    expect($order->status)->toBe('paid')
        ->and($order->payment_method)->toBe('Faspay - BCA Virtual Account')
        ->and($order->faspay_payment_channel)->toBe('BCA Virtual Account');
});

it('membaca notifikasi dalam format XML', function () use ($notify) {
    $xml = '<?xml version="1.0"?><faspay>';
    foreach ($notify('ORD-FASPAY-1', '2') as $k => $v) $xml .= "<{$k}>{$v}</{$k}>";
    $xml .= '</faspay>';

    $this->call('POST', route('webhooks.faspay'), [], [], [], ['CONTENT_TYPE' => 'application/xml'], $xml)
        ->assertOk()->assertJsonPath('response_code', '00');

    expect($this->order->fresh()->status)->toBe('paid');
});

it('membaca notifikasi JSON tanpa header application/json', function () use ($notify) {
    $this->call('POST', route('webhooks.faspay'), [], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], json_encode($notify('ORD-FASPAY-1', '2')))
        ->assertOk()->assertJsonPath('response_code', '00');

    expect($this->order->fresh()->status)->toBe('paid');
});

it('menolak notifikasi dengan signature salah', function () use ($notify) {
    $this->postJson(route('webhooks.faspay'), $notify('ORD-FASPAY-1', '2', 'palsu'))->assertForbidden();

    expect($this->order->fresh()->status)->toBe('pending');
});

it('membatalkan order dari notifikasi kedaluwarsa', function () use ($notify) {
    $this->postJson(route('webhooks.faspay'), $notify('ORD-FASPAY-1', '7'))->assertOk();

    expect($this->order->fresh()->status)->toBe('cancelled');
});

it('mengabaikan notifikasi dari transaksi yang sudah diganti', function () use ($notify) {
    $this->order->update(['faspay_bill_no' => 'ORD-FASPAY-1-1790000000']);

    $this->postJson(route('webhooks.faspay'), $notify('ORD-FASPAY-1', '7'))->assertOk();

    expect($this->order->fresh()->status)->toBe('pending');
});

it('membuat transaksi Xpress dan menyimpan trx_id dari redirect_url', function () {
    Http::fake(['*/v4/post' => Http::response([
        'bill_no' => 'ORD-FASPAY-1', 'response_code' => '00', 'response_desc' => 'Success',
        'redirect_url' => 'https://xpress-sandbox.faspay.co.id/pws/100003/x?trx_id=1112223334445556&merchant_id=98765&bill_no=ORD-FASPAY-1',
    ])]);

    $result = app(FaspayService::class)->createTransaction($this->order, 'ORD-FASPAY-1');

    expect($result['success'])->toBeTrue()->and($result['trx_id'])->toBe('1112223334445556');
    Http::assertSent(fn ($r) => $r['bill_total'] === '510000'
        && $r['signature'] === sha1(md5('bot98765rahasiaORD-FASPAY-1510000'))
        && $r['msisdn'] === '6281234567890');
});

it('menolak checkout dengan gateway yang dimatikan', function () {
    StoreSetting::set('payment_gateway', 'midtrans');

    $this->postJson(route('checkout.store'), [
        'cart_items' => [['sku_id' => 'x', 'qty' => 1]], 'guest_email' => 'a@b.com', 'receiver_name' => 'A',
        'receiver_phone' => '0812', 'shipping_address' => 'Jl', 'shipping_cost' => 0, 'payment_method' => 'faspay',
    ])->assertStatus(422)->assertJsonValidationErrorFor('payment_method')
        ->assertJsonPath('errors.payment_method.0', fn ($m) => str_contains($m, 'tidak tersedia'));
});

it('hanya superadmin yang bisa memilih gateway', function () {
    Permission::firstOrCreate(['name' => 'setting-payment', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo('setting-payment');

    $this->actingAs($admin)->put(route('admin-settings.payment.update'), ['payment_gateway' => 'none']);
    expect(StoreSetting::get('payment_gateway'))->toBe('faspay');

    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    $admin->assignRole('superadmin');
    $this->actingAs($admin)->put(route('admin-settings.payment.update'), ['payment_gateway' => 'none']);
    expect(StoreSetting::get('payment_gateway'))->toBe('none');
});

it('tidak pernah mengaktifkan Midtrans dan Faspay bersamaan', function () {
    $midtrans = app(\App\Services\MidtransService::class);
    $faspay   = app(FaspayService::class);

    foreach (['midtrans' => [true, false], 'faspay' => [false, true], 'none' => [false, false]] as $gateway => [$m, $f]) {
        StoreSetting::set('payment_gateway', $gateway);
        expect($midtrans->isEnabled())->toBe($m)->and($faspay->isEnabled())->toBe($f);
    }
});

it('menolak memilih Faspay tanpa kredensial lengkap', function () {
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'setting-payment', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo('setting-payment');
    $admin->assignRole('superadmin');
    StoreSetting::set('payment_gateway', 'midtrans');

    $this->actingAs($admin)->put(route('admin-settings.payment.update'), [
        'payment_gateway' => 'faspay', 'faspay_merchant_id' => '', 'faspay_user_id' => 'bot98765',
    ])->assertSessionHasErrors('payment_gateway');

    expect(StoreSetting::get('payment_gateway'))->toBe('midtrans');
});

it('menyimpan Faspay tanpa memilih channel', function () {
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'setting-payment', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo('setting-payment');
    $admin->assignRole('superadmin');
    StoreSetting::set('payment_gateway', 'midtrans');

    $this->actingAs($admin)->put(route('admin-settings.payment.update'), [
        'payment_gateway' => 'faspay', 'faspay_merchant_id' => '98765', 'faspay_user_id' => 'bot98765',
        'faspay_enabled_channels' => [],
    ])->assertSessionHasNoErrors();

    expect(StoreSetting::get('payment_gateway'))->toBe('faspay');
});

it('tes koneksi membaca error Faspay yang dibungkus response_error', function () {
    Http::fake(['*' => Http::response(['response_error' => ['response_code' => '55', 'response_desc' => 'Otentifikasi tidak benar (SIGNATURE)']])]);

    expect(app(FaspayService::class)->testConnection()['success'])->toBeFalse();
});

it('tidak mengirim payment_channel kalau tidak ada channel yang dipilih', function () {
    Http::fake(['*/v4/post' => Http::response(['response_code' => '00', 'redirect_url' => 'https://x.test/?trx_id=1'])]);

    app(FaspayService::class)->createTransaction($this->order, 'ORD-FASPAY-1');
    Http::assertSent(fn ($r) => ! isset($r['payment_channel']));

    StoreSetting::set('faspay_enabled_channels', json_encode(['402']));
    app(FaspayService::class)->createTransaction($this->order, 'ORD-FASPAY-1');
    Http::assertSent(fn ($r) => ($r['payment_channel'] ?? null) === ['402']);
});

it('channel yang dicentang tersimpan dan tampil lagi di halaman pengaturan', function () {
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'setting-payment', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo('setting-payment');
    $admin->assignRole('superadmin');

    // Nilai checkbox dari v-for object Vue selalu string.
    $this->actingAs($admin)->put(route('admin-settings.payment.update'), [
        'payment_gateway' => 'faspay', 'faspay_merchant_id' => '98765', 'faspay_user_id' => 'bot98765',
        'faspay_enabled_channels' => ['402', '800'],
    ])->assertSessionHasNoErrors();

    $this->actingAs($admin)->get(route('admin-settings.payment.index'))
        ->assertInertia(fn ($page) => $page->where('settings.faspay_enabled_channels', ['402', '800']));

    $this->actingAs($admin)->put(route('admin-settings.payment.update'), [
        'payment_gateway' => 'faspay', 'faspay_merchant_id' => '98765', 'faspay_user_id' => 'bot98765',
        'faspay_enabled_channels' => [],
    ])->assertSessionHasNoErrors();

    expect(app(FaspayService::class)->enabledChannels())->toBe([]);
});

it('membersihkan teks dari karakter yang ditolak Faspay', function () {
    expect(FaspayService::text("Jl. Merdeka No. 5, RT 01/02\nKel. Café (dekat masjid)", 200))
        ->toBe('Jl. Merdeka No. 5 RT 01/02 Kel. Cafe dekat masjid')
        ->and(FaspayService::text("Laptop 14\" (i5/8GB) - Hitam", 50))->toBe('Laptop 14 i5/8GB - Hitam')
        ->and(FaspayService::text(null, 10))->toBe('');
});

it('halaman pengaturan hanya menampilkan channel yang terdaftar di merchant', function () {
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'setting-payment', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo('setting-payment');
    $admin->assignRole('superadmin');
    StoreSetting::set('faspay_enabled_channels', json_encode(['402', '702']));

    $this->actingAs($admin)->get(route('admin-settings.payment.index'))
        ->assertInertia(fn ($page) => $page
            ->where('faspayChannels', ['402' => 'Permata Virtual Account', '800' => 'BRI Virtual Account', '409' => 'ATMB'])
            ->where('faspayChannelsRegistered', true)
            // 702 tersimpan tapi tidak terdaftar, jadi tidak ikut tercentang.
            ->where('settings.faspay_enabled_channels', ['402']));

    $this->actingAs($admin)->put(route('admin-settings.payment.update'), [
        'payment_gateway' => 'faspay', 'faspay_merchant_id' => '98765', 'faspay_user_id' => 'bot98765',
        'faspay_enabled_channels' => ['409'],
    ])->assertSessionHasNoErrors();
});

it('kembali ke daftar lengkap kalau daftar channel gagal diambil', function () {
    // Stub beforeEach menang kalau polanya sama, jadi reset dulu.
    Http::swap(new \Illuminate\Http\Client\Factory);
    Http::fake(['*/cvr/100001/10' => Http::response(['response_error' => ['response_code' => '55']])]);

    expect(app(FaspayService::class)->registeredChannels())->toBeNull();
});

it('membuat transaksi VA lewat Debit API dan menampilkan nomornya di halaman pesanan', function () {
    Http::fake(['*/cvr/300011/10' => Http::response([
        'response' => 'Transmission Detail Info', 'trx_id' => '8985001234567890', 'merchant_id' => '98765',
        'bill_no' => 'ORD-FASPAY-1', 'response_code' => '00', 'response_desc' => 'Success',
        'redirect_url' => 'https://debit-sandbox.faspay.co.id/pws/100003/x?trx_id=8985001234567890',
    ])]);
    $this->order->update(['faspay_bill_no' => null, 'faspay_trx_id' => null, 'access_token' => 'tok']);

    $this->postJson(route('orders.change-payment', 'ORD-FASPAY-1') . '?token=tok', [
        'payment_type' => 'faspay', 'faspay_channel' => '402',
    ])->assertOk()->assertJsonPath('success', true)->assertJsonPath('redirect', null);

    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/cvr/300011/10')
        && $r['payment_channel'] === '402' && $r['bill_currency'] === 'IDR' && $r['terminal'] === '10'
        && $r['signature'] === sha1(md5('bot98765rahasiaORD-FASPAY-1')));

    $order = $this->order->fresh();
    expect($order->faspay_channel)->toBe('402')->and($order->faspay_trx_id)->toBe('8985001234567890');

    $this->get(route('orders.show-user', 'ORD-FASPAY-1') . '?token=tok')
        ->assertInertia(fn ($page) => $page
            ->where('order.faspay_payment_details', ['type' => 'bank_transfer', 'bank' => 'Permata', 'va_number' => '8985001234567890'])
            ->where('faspayMethods.0', ['code' => '402', 'label' => 'Permata Virtual Account', 'group' => 'va']));
});

it('metode Faspay di luar minimarket dan VA diarahkan ke halaman Faspay', function () {
    Http::fake(['*/cvr/300011/10' => Http::response([
        'trx_id' => '1', 'response_code' => '00', 'redirect_url' => 'https://debit-sandbox.faspay.co.id/pws/x',
    ])]);
    $this->order->update(['faspay_bill_no' => null, 'faspay_trx_id' => null, 'access_token' => 'tok']);

    $this->postJson(route('orders.change-payment', 'ORD-FASPAY-1') . '?token=tok', [
        'payment_type' => 'faspay', 'faspay_channel' => '409',
    ])->assertOk()->assertJsonPath('redirect', 'https://debit-sandbox.faspay.co.id/pws/x');
});

it('menolak metode Faspay yang tidak terdaftar di merchant', function () {
    $this->order->update(['access_token' => 'tok']);

    $this->postJson(route('orders.change-payment', 'ORD-FASPAY-1') . '?token=tok', [
        'payment_type' => 'faspay', 'faspay_channel' => '702',
    ])->assertStatus(422);
});
