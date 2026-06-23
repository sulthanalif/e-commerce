<?php

use App\Mail\ClipperStatusMail;
use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\AffiliateBankAccount;
use App\Models\AffiliateWithdrawal;
use App\Models\ClipperSubmission;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

// ─── Helpers ──────────────────────────────────────────────────────────────────

function makeUser(string $role = 'user'): User
{
    $user = User::factory()->withoutTwoFactor()->create();

    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $r = Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    $user->assignRole($r);

    if ($role === 'superadmin') {
        foreach (['order-page', 'order-update-status'] as $p) {
            $perm = Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
            $r->givePermissionTo($perm);
        }
    }

    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

function makeActiveAffiliate(User $user): Affiliate
{
    return Affiliate::create([
        'user_id'       => $user->id,
        'referral_code' => strtoupper(\Illuminate\Support\Str::random(8)),
        'status'        => 'active',
    ]);
}

function makeShippingOrder(Affiliate $affiliate): Order
{
    $order = Order::create([
        'order_number'      => 'TEST-' . uniqid(),
        'affiliate_id'      => $affiliate->id,
        'status'            => 'shipping',
        'grand_total'       => 1_000_000,
        'total_product_price' => 1_000_000,
        'shipping_cost'     => 0,
        'tax_amount'        => 0,
        'service_fee'       => 0,
        'payment_method'    => 'transfer',
        'receiver_name'     => 'Test Buyer',
        'receiver_phone'    => '08111111111',
        'shipping_address'  => 'Jl. Test No. 1',
    ]);

    $order->items()->create([
        'quantity'           => 2,
        'price_at_purchase'  => 500_000,
        'product_name'       => 'Test Product',
        'sku_code'           => 'SKU-TEST-001',
    ]);

    return $order;
}

function setAffiliateSetting(float $rate = 5, bool $enabled = true): void
{
    StoreSetting::set('affiliate_enabled', $enabled);
    StoreSetting::set('affiliate_commission_rate', $rate);
}

// ─── Affiliate Registration ────────────────────────────────────────────────────

describe('Affiliate Registration', function () {

    it('user dapat mendaftar sebagai affiliate', function () {
        $user = makeUser('user');
        setAffiliateSetting();

        $this->actingAs($user)
            ->post(route('affiliate.register.store'), [
                'name'    => $user->name,
                'phone'   => '081234567890',
                'address' => 'Jl. Test No. 1',
                'nik'     => '3201234567890001',
            ])
            ->assertRedirect();

        expect(Affiliate::where('user_id', $user->id)->exists())->toBeTrue();
        expect(Affiliate::where('user_id', $user->id)->first()->status)->toBe('pending');
    });

    it('user tidak bisa daftar dua kali', function () {
        $user = makeUser('user');
        makeActiveAffiliate($user);
        setAffiliateSetting();

        $this->actingAs($user)
            ->post(route('affiliate.register.store'), [
                'name'    => $user->name,
                'phone'   => '081234567890',
                'address' => 'Jl. Test No. 1',
                'nik'     => '3201234567890001',
            ])
            ->assertRedirect();

        expect(Affiliate::where('user_id', $user->id)->count())->toBe(1);
    });

});

// ─── Komisi dari Order ─────────────────────────────────────────────────────────

describe('Komisi dari Order', function () {

    it('komisi terbuat saat order berubah ke completed', function () {
        $admin     = makeUser('superadmin');
        $buyer     = makeUser('user');
        $affiliate = makeActiveAffiliate($buyer);
        $order     = makeShippingOrder($affiliate);
        setAffiliateSetting(rate: 10);

        $this->actingAs($admin)
            ->patch(route('transactions.orders.update-status', $order->id), ['status' => 'completed'])
            ->assertRedirect();

        $commission = AffiliateCommission::where('order_id', $order->id)->first();

        expect($commission)->not->toBeNull();
        expect($commission->status)->toBe('pending');
        // 2 qty × Rp 500.000 × 10% = Rp 100.000
        expect((float) $commission->commission_amount)->toBe(100_000.0);
    });

    it('komisi tidak duplikat jika updateStatus dipanggil dua kali', function () {
        $admin     = makeUser('superadmin');
        $affiliate = makeActiveAffiliate(makeUser('user'));
        $order     = makeShippingOrder($affiliate);
        setAffiliateSetting();

        $this->actingAs($admin)->patch(route('transactions.orders.update-status', $order->id), ['status' => 'completed']);
        // simulate duplicate call — order already completed, transition invalid, tapi komisi hanya 1
        $this->actingAs($admin)->patch(route('transactions.orders.update-status', $order->id), ['status' => 'completed']);

        expect(AffiliateCommission::where('order_id', $order->id)->count())->toBe(1);
    });

    it('komisi tidak terbuat jika affiliate suspended', function () {
        $admin     = makeUser('superadmin');
        $affiliate = makeActiveAffiliate(makeUser('user'));
        $affiliate->update(['status' => 'suspended']);
        $order = makeShippingOrder($affiliate);
        setAffiliateSetting();

        $this->actingAs($admin)
            ->patch(route('transactions.orders.update-status', $order->id), ['status' => 'completed']);

        expect(AffiliateCommission::where('order_id', $order->id)->exists())->toBeFalse();
    });

    it('komisi tidak terbuat jika order tidak punya affiliate', function () {
        $admin = makeUser('superadmin');
        $order = makeShippingOrder(makeActiveAffiliate(makeUser('user')));
        $order->update(['affiliate_id' => null]);
        setAffiliateSetting();

        $this->actingAs($admin)
            ->patch(route('transactions.orders.update-status', $order->id), ['status' => 'completed']);

        expect(AffiliateCommission::where('order_id', $order->id)->exists())->toBeFalse();
    });

});

// ─── Available Balance ─────────────────────────────────────────────────────────

describe('Available Balance', function () {

    it('available_balance dihitung dengan benar', function () {
        $affiliate = makeActiveAffiliate(makeUser('user'));
        $order1    = makeShippingOrder($affiliate);
        $order2    = makeShippingOrder($affiliate);

        AffiliateCommission::create([
            'affiliate_id'      => $affiliate->id,
            'order_id'          => $order1->id,
            'order_total'       => 1_000_000,
            'commission_rate'   => 5,
            'commission_amount' => 50_000,
            'status'            => 'approved',
        ]);
        AffiliateCommission::create([
            'affiliate_id'      => $affiliate->id,
            'order_id'          => $order2->id,
            'order_total'       => 500_000,
            'commission_rate'   => 5,
            'commission_amount' => 25_000,
            'status'            => 'paid',
        ]);
        AffiliateWithdrawal::create([
            'affiliate_id'      => $affiliate->id,
            'amount'            => 20_000,
            'bank_name'         => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Test',
            'status'            => 'pending',
        ]);

        // approved_earnings = 50.000 + 25.000 = 75.000
        // paid_earnings     = 25.000
        // pending_withdrawal = 20.000
        // available = 75.000 - 25.000 - 20.000 = 30.000
        expect($affiliate->available_balance)->toBe(30_000.0);
    });

});

// ─── Withdrawal ───────────────────────────────────────────────────────────────

describe('Withdrawal', function () {

    function setupWithdrawalAffiliate(float $approvedAmount = 200_000): array
    {
        $user      = makeUser('user');
        $role      = Role::firstOrCreate(['name' => 'affiliate', 'guard_name' => 'web']);
        $perm      = Permission::firstOrCreate(['name' => 'affiliate-withdrawal', 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
        $user->assignRole($role);

        $affiliate = makeActiveAffiliate($user);
        $order     = makeShippingOrder($affiliate);

        AffiliateCommission::create([
            'affiliate_id'      => $affiliate->id,
            'order_id'          => $order->id,
            'order_total'       => $approvedAmount * 20,
            'commission_rate'   => 5,
            'commission_amount' => $approvedAmount,
            'status'            => 'approved',
        ]);

        $bank = AffiliateBankAccount::create([
            'affiliate_id'        => $affiliate->id,
            'bank_name'           => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name'   => 'Test User',
            'is_default'          => true,
        ]);

        StoreSetting::set('affiliate_min_withdrawal', 100000);

        return [$user, $affiliate, $bank];
    }

    it('affiliate dapat mengajukan withdrawal', function () {
        [$user, $affiliate, $bank] = setupWithdrawalAffiliate();

        $this->actingAs($user)
            ->post(route('affiliate-dashboard.withdrawals.store'), [
                'amount'          => 150_000,
                'bank_account_id' => $bank->id,
            ])
            ->assertRedirect();

        expect(AffiliateWithdrawal::where('affiliate_id', $affiliate->id)->exists())->toBeTrue();
        expect(AffiliateWithdrawal::where('affiliate_id', $affiliate->id)->first()->status)->toBe('pending');
    });

    it('tidak bisa withdrawal jika melebihi saldo', function () {
        [$user, $affiliate, $bank] = setupWithdrawalAffiliate(approvedAmount: 50_000);

        $this->actingAs($user)
            ->post(route('affiliate-dashboard.withdrawals.store'), [
                'amount'          => 150_000,
                'bank_account_id' => $bank->id,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('amount');

        expect(AffiliateWithdrawal::where('affiliate_id', $affiliate->id)->exists())->toBeFalse();
    });

    it('tidak bisa withdrawal jika masih ada yang pending', function () {
        [$user, $affiliate, $bank] = setupWithdrawalAffiliate();

        AffiliateWithdrawal::create([
            'affiliate_id'        => $affiliate->id,
            'amount'              => 100_000,
            'bank_name'           => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name'   => 'Test',
            'status'              => 'pending',
        ]);

        $this->actingAs($user)
            ->post(route('affiliate-dashboard.withdrawals.store'), [
                'amount'          => 100_000,
                'bank_account_id' => $bank->id,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('amount');

        expect(AffiliateWithdrawal::where('affiliate_id', $affiliate->id)->count())->toBe(1);
    });

    it('tidak bisa withdrawal di bawah minimum', function () {
        [$user, $affiliate, $bank] = setupWithdrawalAffiliate();

        $this->actingAs($user)
            ->post(route('affiliate-dashboard.withdrawals.store'), [
                'amount'          => 50_000,
                'bank_account_id' => $bank->id,
            ])
            ->assertSessionHasErrors('amount');
    });

});
