<?php

namespace Database\Seeders;

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\AffiliateCommissionRule;
use App\Models\AffiliateWithdrawal;
use App\Models\Order;
use App\Models\ProductSku;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AffiliateTestSeeder extends Seeder
{
    public function run(): void
    {
        // ── Cleanup ──────────────────────────────────────────────────────────
        $testAffIds = Affiliate::whereHas('user',
            fn($q) => $q->where('email', 'like', '%@afftest.com')
        )->pluck('id');

        if ($testAffIds->isNotEmpty()) {
            $ruleIds = DB::table('affiliate_commission_rule_affiliates')
                ->whereIn('affiliate_id', $testAffIds)->pluck('rule_id');
            AffiliateCommissionRule::whereIn('id', $ruleIds)->delete();
            AffiliateCommission::whereIn('affiliate_id', $testAffIds)->delete();
            AffiliateWithdrawal::whereIn('affiliate_id', $testAffIds)->delete();
            Affiliate::whereIn('id', $testAffIds)->delete();
        }

        User::where('email', 'like', '%@afftest.com')->each(function ($u) {
            Order::where('user_id', $u->id)->each(fn($o) => $o->items()->delete());
            Order::where('user_id', $u->id)->delete();
            $u->forceDelete();
        });

        // ── Lookups ──────────────────────────────────────────────────────────
        $globalRate = (float) StoreSetting::get('affiliate_commission_rate', 5);

        $gpu1     = ProductSku::with('product.brand', 'product.category')
                        ->where('sku_code', 'PRD-ASUS-GPU-0001-OCEDITION')->firstOrFail();
        $gpu2     = ProductSku::with('product.brand', 'product.category')
                        ->where('sku_code', 'PRD-MSI-GPU-0001-BLACKEDITION')->firstOrFail();
        $cpuAmd   = ProductSku::where('sku_code', 'PRD-AMD-CPU-0001-BOX')->firstOrFail();
        $cpuIntel = ProductSku::where('sku_code', 'PRD-INTEL-CPU-0001-BOX')->firstOrFail();

        $catGpu   = $gpu1->product->category;
        $brandMsi = $gpu2->product->brand;

        // ── SCENARIO 1: affA — Rule tipe SKU (P1) ────────────────────────────
        // gpu1→12%(P1), cpuAmd→{globalRate}%(P6 Rate Global)
        $userA  = $this->makeUser('Budi Santoso (Affiliate A)', 'affa@afftest.com', 'affiliate');
        $buyerA = $this->makeUser('Andi Wijaya (Pembeli A)',    'buyera@afftest.com', 'user');
        $affA   = $this->makeAffiliate($userA, 'TRACKA001');

        $ruleA = AffiliateCommissionRule::create([
            'name' => '[TEST] Per-SKU GPU Rate', 'type' => 'sku', 'commission_rate' => null, 'is_active' => true,
        ]);
        $ruleA->skus()->createMany([
            ['sku_code' => $gpu1->sku_code, 'commission_rate' => 12.00, 'is_excluded' => false],
            ['sku_code' => $gpu2->sku_code, 'commission_rate' => 8.00,  'is_excluded' => false],
        ]);
        $ruleA->affiliates()->attach($affA->id);

        $orderA = $this->makeOrder($buyerA, $affA, 'TEST-A001', [
            ['sku' => $gpu1,   'qty' => 1],
            ['sku' => $cpuAmd, 'qty' => 1],
        ]);
        $commA = $this->makeCommission($affA, $orderA, [
            ['sku_code' => $gpu1->sku_code,   'qty' => 1, 'price' => $gpu1->price,   'rate' => 12.00,      'amount' => $gpu1->price * 12 / 100,            'source' => '[TEST] Per-SKU GPU Rate'],
            ['sku_code' => $cpuAmd->sku_code, 'qty' => 1, 'price' => $cpuAmd->price, 'rate' => $globalRate,'amount' => $cpuAmd->price * $globalRate / 100,  'source' => 'Rate Global'],
        ], 'approved');

        AffiliateWithdrawal::create([
            'affiliate_id'        => $affA->id,
            'amount'              => $commA->commission_amount,
            'bank_name'           => $affA->bank_name,
            'bank_account_number' => $affA->bank_account_number,
            'bank_account_name'   => $affA->bank_account_name,
            'status'              => 'paid',
            'admin_note'          => 'Test Skenario 1',
            'paid_at'             => now()->subDays(2),
        ]);

        // ── SCENARIO 2: affB — Rule tipe Kategori + extra SKU + exclusion ─────
        // catGpu→10%(P4), cpuAmd→7%(P2 extra), gpu2 excluded→{globalRate}%(P6)
        $userB  = $this->makeUser('Sari Dewi (Affiliate B)', 'affb@afftest.com', 'affiliate');
        $buyerB = $this->makeUser('Roni Pratama (Pembeli B)', 'buyerb@afftest.com', 'user');
        $affB   = $this->makeAffiliate($userB, 'TRACKB001');

        $ruleB = AffiliateCommissionRule::create([
            'name' => '[TEST] Kategori GPU', 'type' => 'category', 'commission_rate' => null, 'is_active' => true,
        ]);
        $ruleB->categories()->attach($catGpu->id, ['commission_rate' => 10.00]);
        $ruleB->skus()->createMany([
            ['sku_code' => $cpuAmd->sku_code, 'commission_rate' => 7.00, 'is_excluded' => false],
            ['sku_code' => $gpu2->sku_code,   'commission_rate' => null,  'is_excluded' => true],
        ]);
        $ruleB->affiliates()->attach($affB->id);

        $orderB = $this->makeOrder($buyerB, $affB, 'TEST-B001', [
            ['sku' => $gpu1,   'qty' => 1],
            ['sku' => $gpu2,   'qty' => 1],
            ['sku' => $cpuAmd, 'qty' => 1],
        ]);
        $commB = $this->makeCommission($affB, $orderB, [
            ['sku_code' => $gpu1->sku_code,   'qty' => 1, 'price' => $gpu1->price,   'rate' => 10.00,      'amount' => $gpu1->price * 10 / 100,            'source' => '[TEST] Kategori GPU'],
            ['sku_code' => $gpu2->sku_code,   'qty' => 1, 'price' => $gpu2->price,   'rate' => $globalRate,'amount' => $gpu2->price * $globalRate / 100,   'source' => 'Rate Global'],
            ['sku_code' => $cpuAmd->sku_code, 'qty' => 1, 'price' => $cpuAmd->price, 'rate' => 7.00,       'amount' => $cpuAmd->price * 7 / 100,            'source' => '[TEST] Kategori GPU'],
        ], 'pending');

        // ── SCENARIO 3: affC — Rule tipe Brand + catch-all (P3 + P5) ─────────
        // MSI brand→15%(P3), cpuIntel→3%(P5 catch-all)
        $userC  = $this->makeUser('Dewi Lestari (Affiliate C)', 'affc@afftest.com', 'affiliate');
        $buyerC = $this->makeUser('Hendra Putra (Pembeli C)',   'buyerc@afftest.com', 'user');
        $affC   = $this->makeAffiliate($userC, 'TRACKC001');

        $ruleC = AffiliateCommissionRule::create([
            'name' => '[TEST] Brand MSI + Catch-all', 'type' => 'brand', 'commission_rate' => 3.00, 'is_active' => true,
        ]);
        $ruleC->brands()->attach($brandMsi->id, ['commission_rate' => 15.00]);
        $ruleC->affiliates()->attach($affC->id);

        $orderC = $this->makeOrder($buyerC, $affC, 'TEST-C001', [
            ['sku' => $gpu2,    'qty' => 1],
            ['sku' => $cpuIntel,'qty' => 1],
        ]);
        $commC = $this->makeCommission($affC, $orderC, [
            ['sku_code' => $gpu2->sku_code,    'qty' => 1, 'price' => $gpu2->price,    'rate' => 15.00, 'amount' => $gpu2->price * 15 / 100,     'source' => '[TEST] Brand MSI + Catch-all'],
            ['sku_code' => $cpuIntel->sku_code,'qty' => 1, 'price' => $cpuIntel->price,'rate' => 3.00,  'amount' => $cpuIntel->price * 3 / 100,  'source' => '[TEST] Brand MSI + Catch-all (catch-all)'],
        ], 'paid');

        // ── SCENARIO 4: Order cancelled ───────────────────────────────────────
        $buyerD = $this->makeUser('Lina Susanti (Pembeli D)', 'buyerd@afftest.com', 'user');
        $orderD = $this->makeOrder($buyerD, $affA, 'TEST-D001', [
            ['sku' => $gpu2, 'qty' => 2],
        ]);
        $commD = $this->makeCommission($affA, $orderD, [
            ['sku_code' => $gpu2->sku_code, 'qty' => 2, 'price' => $gpu2->price, 'rate' => 8.00, 'amount' => $gpu2->price * 2 * 8 / 100, 'source' => '[TEST] Per-SKU GPU Rate'],
        ], 'cancelled');
        $orderD->update(['status' => 'cancelled', 'cancelled_at' => now()]);

        // ── SCENARIO 5: Suspended + komisi historis (P6 Rate Global) ─────────
        $userSusp = $this->makeUser('Maya Kartika (Suspended)', 'affsusp@afftest.com', 'affiliate');
        $affSusp  = $this->makeAffiliate($userSusp, 'SUSP001', 'suspended');
        $buyerE   = $this->makeUser('Teguh Prasetyo (Pembeli E)', 'buyere@afftest.com', 'user');
        $orderE   = $this->makeOrder($buyerE, $affSusp, 'TEST-E001', [
            ['sku' => $gpu2, 'qty' => 1],
        ]);
        $commE = $this->makeCommission($affSusp, $orderE, [
            ['sku_code' => $gpu2->sku_code, 'qty' => 1, 'price' => $gpu2->price, 'rate' => $globalRate, 'amount' => $gpu2->price * $globalRate / 100, 'source' => 'Rate Global'],
        ], 'approved');

        // ── SCENARIO 6: Pending affiliate ────────────────────────────────────
        $userPending = $this->makeUser('Tono Subekti (Pending)', 'affpending@afftest.com', 'user');
        Affiliate::create(['user_id' => $userPending->id, 'referral_code' => 'PENDING001', 'status' => 'pending']);

        // ── Summary ──────────────────────────────────────────────────────────
        $this->command->newLine();
        $this->command->info('=== AFFILIATE TEST DATA ===');
        $this->command->table(
            ['Affiliate', 'Referral', 'Rule', 'Status'],
            [
                ['affa@afftest.com',      'TRACKA001',  '[TEST] Per-SKU GPU Rate',      'active'],
                ['affb@afftest.com',      'TRACKB001',  '[TEST] Kategori GPU',           'active'],
                ['affc@afftest.com',      'TRACKC001',  '[TEST] Brand MSI + Catch-all',  'active'],
                ['affpending@afftest.com','PENDING001',  '-',                            'pending'],
                ['affsusp@afftest.com',   'SUSP001',    '-',                             'suspended'],
            ]
        );
        $this->command->table(
            ['Order', 'Affiliate', 'Source per SKU', 'Komisi', 'Status'],
            [
                ['TEST-A001', 'TRACKA001', 'gpu1:[TEST] Per-SKU GPU Rate 12% | cpuAmd:Rate Global '.$globalRate.'%', 'Rp '.number_format((float)$commA->commission_amount), 'approved → withdrawal paid'],
                ['TEST-B001', 'TRACKB001', 'gpu1:[TEST] Kategori GPU 10% | cpuAmd:[TEST] Kategori GPU 7% | gpu2:Rate Global '.$globalRate.'%', 'Rp '.number_format((float)$commB->commission_amount), 'pending'],
                ['TEST-C001', 'TRACKC001', 'gpu2:[TEST] Brand MSI 15% | cpuIntel:catch-all 3%', 'Rp '.number_format((float)$commC->commission_amount), 'paid'],
                ['TEST-D001', 'TRACKA001', 'gpu2:[TEST] Per-SKU GPU Rate 8%', 'Rp '.number_format((float)$commD->commission_amount), 'cancelled'],
                ['TEST-E001', 'SUSP001',   'gpu2:Rate Global '.$globalRate.'%', 'Rp '.number_format((float)$commE->commission_amount), 'approved (pre-suspend)'],
            ]
        );
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function makeUser(string $name, string $email, string $role): User
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => bcrypt('password'), 'email_verified_at' => now()]);
        $user->assignRole($role);
        return $user;
    }

    private function makeAffiliate(User $user, string $code, string $status = 'active'): Affiliate
    {
        return Affiliate::create([
            'user_id'             => $user->id,
            'referral_code'       => $code,
            'status'              => $status,
            'bank_name'           => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name'   => $user->name,
            'approved_at'         => in_array($status, ['active', 'suspended']) ? now()->subDays(14) : null,
        ]);
    }

    private function makeOrder(User $buyer, Affiliate $affiliate, string $number, array $items): Order
    {
        $subtotal = array_sum(array_map(fn($i) => $i['sku']->price * $i['qty'], $items));

        $order = Order::create([
            'order_number'        => $number,
            'user_id'             => $buyer->id,
            'affiliate_id'        => $affiliate->id,
            'shipping_address'    => 'Jl. Test No.1, Jakarta Selatan, DKI Jakarta 12345',
            'receiver_name'       => $buyer->name,
            'receiver_phone'      => '08123456789',
            'total_product_price' => $subtotal,
            'shipping_cost'       => 0,
            'tax_amount'          => 0,
            'service_fee'         => 0,
            'grand_total'         => $subtotal,
            'status'              => 'completed',
            'payment_method'      => 'bank_transfer',
            'courier'             => 'manual',
            'courier_service'     => '-',
            'paid_at'             => now()->subDays(3),
            'processed_at'        => now()->subDays(2),
            'shipped_at'          => now()->subDays(1),
            'completed_at'        => now(),
        ]);

        foreach ($items as $item) {
            $order->items()->create([
                'product_sku_id'    => $item['sku']->id,
                'quantity'          => $item['qty'],
                'product_name'      => $item['sku']->product->name ?? $item['sku']->sku_code,
                'sku_code'          => $item['sku']->sku_code,
                'product_image'     => null,
                'price_at_purchase' => $item['sku']->price,
            ]);
        }

        return $order;
    }

    private function makeCommission(Affiliate $aff, Order $order, array $lineItems, string $status): AffiliateCommission
    {
        $total         = array_sum(array_column($lineItems, 'amount'));
        $effectiveRate = $order->grand_total > 0 ? round($total / $order->grand_total * 100, 2) : 0;

        $commission = AffiliateCommission::create([
            'affiliate_id'      => $aff->id,
            'order_id'          => $order->id,
            'order_total'       => $order->grand_total,
            'commission_rate'   => $effectiveRate,
            'commission_amount' => round($total, 2),
            'status'            => $status,
        ]);

        $commission->items()->createMany(array_map(fn($li) => [
            'sku_code'          => $li['sku_code'],
            'quantity'          => $li['qty'],
            'unit_price'        => $li['price'],
            'commission_rate'   => $li['rate'],
            'commission_amount' => round($li['amount'], 2),
            'source'            => $li['source'] ?? null,
        ], $lineItems));

        return $commission;
    }
}
