<?php

namespace Database\Seeders;

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\AffiliateCommissionRule;
use App\Models\AffiliateBankAccount;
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
            AffiliateBankAccount::whereIn('affiliate_id', $testAffIds)->delete();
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

        // ─────────────────────────────────────────────────────────────────────
        // SCENARIO 1: affA — Rule tipe SKU (P1)
        // gpu1→12%(P1), cpuAmd→globalRate%(P6)
        // Hasil: commission approved → withdrawal PAID ✓
        // ─────────────────────────────────────────────────────────────────────
        $userA  = $this->makeUser('Budi Santoso', 'affa@afftest.com', 'affiliate');
        $buyerA = $this->makeUser('Andi Wijaya',  'buyera@afftest.com', 'user');
        $affA   = $this->makeAffiliate($userA, 'TRACKA001');

        $ruleA = AffiliateCommissionRule::create([
            'name' => '[TEST] Per-SKU GPU Rate', 'type' => 'sku', 'commission_rate' => null, 'is_active' => true,
        ]);
        $ruleA->skus()->createMany([
            ['sku_code' => $gpu1->sku_code, 'commission_rate' => 12.00, 'is_excluded' => false],
            ['sku_code' => $gpu2->sku_code, 'commission_rate' => 8.00,  'is_excluded' => false],
        ]);
        $ruleA->affiliates()->attach($affA->id);

        $orderA1 = $this->makeOrder($buyerA, $affA, 'TEST-A001', [
            ['sku' => $gpu1, 'qty' => 1], ['sku' => $cpuAmd, 'qty' => 1],
        ]);
        $commA1 = $this->makeCommission($affA, $orderA1, [
            ['sku_code' => $gpu1->sku_code,   'qty' => 1, 'price' => $gpu1->price,   'rate' => 12.00,      'amount' => $gpu1->price * 12 / 100,           'source' => '[TEST] Per-SKU GPU Rate'],
            ['sku_code' => $cpuAmd->sku_code, 'qty' => 1, 'price' => $cpuAmd->price, 'rate' => $globalRate,'amount' => $cpuAmd->price * $globalRate / 100, 'source' => 'Rate Global'],
        ], 'approved');

        $this->makeBank($affA, 'BCA', '1234567890', $userA->name);
        AffiliateWithdrawal::create([
            'affiliate_id'        => $affA->id,
            'amount'              => $commA1->commission_amount,
            'bank_name'           => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name'   => $userA->name,
            'status'              => 'paid',
            'admin_note'          => 'Transfer sudah dikirim.',
            'paid_at'             => now()->subDays(2),
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // SCENARIO 2: affB — Rule tipe Kategori + extra SKU + exclusion (P2+P4+P6)
        // catGpu→10%(P4), cpuAmd→7%(P2 extra SKU), gpu2 excluded→globalRate%(P6)
        // Hasil: commission PENDING (belum di-approve admin)
        // ─────────────────────────────────────────────────────────────────────
        $userB  = $this->makeUser('Sari Dewi',     'affb@afftest.com', 'affiliate');
        $buyerB = $this->makeUser('Roni Pratama',  'buyerb@afftest.com', 'user');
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

        $orderB1 = $this->makeOrder($buyerB, $affB, 'TEST-B001', [
            ['sku' => $gpu1, 'qty' => 1], ['sku' => $gpu2, 'qty' => 1], ['sku' => $cpuAmd, 'qty' => 1],
        ]);
        $commB1 = $this->makeCommission($affB, $orderB1, [
            ['sku_code' => $gpu1->sku_code,   'qty' => 1, 'price' => $gpu1->price,   'rate' => 10.00,      'amount' => $gpu1->price * 10 / 100,           'source' => '[TEST] Kategori GPU'],
            ['sku_code' => $gpu2->sku_code,   'qty' => 1, 'price' => $gpu2->price,   'rate' => $globalRate,'amount' => $gpu2->price * $globalRate / 100,  'source' => 'Rate Global (excluded)'],
            ['sku_code' => $cpuAmd->sku_code, 'qty' => 1, 'price' => $cpuAmd->price, 'rate' => 7.00,       'amount' => $cpuAmd->price * 7 / 100,           'source' => '[TEST] Kategori GPU'],
        ], 'pending');

        $this->makeBank($affB, 'BNI', '0987654321', $userB->name);

        // ─────────────────────────────────────────────────────────────────────
        // SCENARIO 3: affC — Rule tipe Brand + catch-all (P3 + P5)
        // MSI brand→15%(P3), cpuIntel→3%(P5 catch-all)
        // Hasil: commission PAID (sudah cair)
        // ─────────────────────────────────────────────────────────────────────
        $userC  = $this->makeUser('Dewi Lestari', 'affc@afftest.com', 'affiliate');
        $buyerC = $this->makeUser('Hendra Putra', 'buyerc@afftest.com', 'user');
        $affC   = $this->makeAffiliate($userC, 'TRACKC001');

        $ruleC = AffiliateCommissionRule::create([
            'name' => '[TEST] Brand MSI + Catch-all', 'type' => 'brand', 'commission_rate' => 3.00, 'is_active' => true,
        ]);
        $ruleC->brands()->attach($brandMsi->id, ['commission_rate' => 15.00]);
        $ruleC->affiliates()->attach($affC->id);

        $orderC1 = $this->makeOrder($buyerC, $affC, 'TEST-C001', [
            ['sku' => $gpu2, 'qty' => 1], ['sku' => $cpuIntel, 'qty' => 1],
        ]);
        $commC1 = $this->makeCommission($affC, $orderC1, [
            ['sku_code' => $gpu2->sku_code,    'qty' => 1, 'price' => $gpu2->price,    'rate' => 15.00, 'amount' => $gpu2->price * 15 / 100,    'source' => '[TEST] Brand MSI + Catch-all'],
            ['sku_code' => $cpuIntel->sku_code,'qty' => 1, 'price' => $cpuIntel->price,'rate' => 3.00,  'amount' => $cpuIntel->price * 3 / 100, 'source' => '[TEST] Brand MSI + Catch-all (catch-all)'],
        ], 'paid');

        $this->makeBank($affC, 'BCA', '5555555555', $userC->name);

        // ─────────────────────────────────────────────────────────────────────
        // SCENARIO 4: Order dibatalkan setelah komisi terbuat (affA ke-2)
        // Hasil: commission CANCELLED, order status = cancelled
        // ─────────────────────────────────────────────────────────────────────
        $buyerD  = $this->makeUser('Lina Susanti', 'buyerd@afftest.com', 'user');
        $orderD1 = $this->makeOrder($buyerD, $affA, 'TEST-D001', [
            ['sku' => $gpu2, 'qty' => 2],
        ]);
        $commD1 = $this->makeCommission($affA, $orderD1, [
            ['sku_code' => $gpu2->sku_code, 'qty' => 2, 'price' => $gpu2->price, 'rate' => 8.00, 'amount' => $gpu2->price * 2 * 8 / 100, 'source' => '[TEST] Per-SKU GPU Rate'],
        ], 'cancelled');
        $orderD1->update(['status' => 'cancelled', 'cancelled_at' => now()]);

        // ─────────────────────────────────────────────────────────────────────
        // SCENARIO 5: Affiliate suspended, punya komisi historis
        // Hasil: commission approved (dibuat sebelum suspend), tapi affiliate tidak bisa referral baru
        // ─────────────────────────────────────────────────────────────────────
        $userSusp = $this->makeUser('Maya Kartika', 'affsusp@afftest.com', 'affiliate');
        $affSusp  = $this->makeAffiliate($userSusp, 'SUSP001', 'suspended');
        $buyerE   = $this->makeUser('Teguh Prasetyo', 'buyere@afftest.com', 'user');
        $orderE1  = $this->makeOrder($buyerE, $affSusp, 'TEST-E001', [
            ['sku' => $gpu2, 'qty' => 1],
        ]);
        $this->makeCommission($affSusp, $orderE1, [
            ['sku_code' => $gpu2->sku_code, 'qty' => 1, 'price' => $gpu2->price, 'rate' => $globalRate, 'amount' => $gpu2->price * $globalRate / 100, 'source' => 'Rate Global'],
        ], 'approved');

        // ─────────────────────────────────────────────────────────────────────
        // SCENARIO 6: Affiliate pending review
        // Hasil: affiliate baru, masih menunggu persetujuan admin
        // ─────────────────────────────────────────────────────────────────────
        $userPending = $this->makeUser('Tono Subekti', 'affpending@afftest.com', 'user');
        Affiliate::create([
            'user_id'       => $userPending->id,
            'referral_code' => 'PENDING001',
            'status'        => 'pending',
            'nik'           => '3201234567890099',
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // SCENARIO 7: affD — Withdrawal PENDING (menunggu konfirmasi admin)
        // 2 order completed (approved), 1 order cancelled
        // Withdrawal sudah diajukan affiliate, belum diproses admin
        // ─────────────────────────────────────────────────────────────────────
        $userD  = $this->makeUser('Fajar Hidayat', 'affd@afftest.com', 'affiliate');
        $buyerF = $this->makeUser('Citra Nurdiana', 'buyerf@afftest.com', 'user');
        $buyerG = $this->makeUser('Dimas Aryanto',  'buyerg@afftest.com', 'user');
        $affD   = $this->makeAffiliate($userD, 'TRACKD001');

        $orderF1 = $this->makeOrder($buyerF, $affD, 'TEST-F001', [
            ['sku' => $gpu1, 'qty' => 1],
        ], daysAgo: 20);
        $commF1 = $this->makeCommission($affD, $orderF1, [
            ['sku_code' => $gpu1->sku_code, 'qty' => 1, 'price' => $gpu1->price, 'rate' => $globalRate, 'amount' => $gpu1->price * $globalRate / 100, 'source' => 'Rate Global'],
        ], 'approved');

        $orderG1 = $this->makeOrder($buyerG, $affD, 'TEST-G001', [
            ['sku' => $cpuAmd, 'qty' => 2],
        ], daysAgo: 12);
        $commG1 = $this->makeCommission($affD, $orderG1, [
            ['sku_code' => $cpuAmd->sku_code, 'qty' => 2, 'price' => $cpuAmd->price, 'rate' => $globalRate, 'amount' => $cpuAmd->price * 2 * $globalRate / 100, 'source' => 'Rate Global'],
        ], 'approved');

        $orderF2 = $this->makeOrder($buyerF, $affD, 'TEST-F002', [
            ['sku' => $gpu2, 'qty' => 1],
        ], daysAgo: 5);
        $this->makeCommission($affD, $orderF2, [
            ['sku_code' => $gpu2->sku_code, 'qty' => 1, 'price' => $gpu2->price, 'rate' => $globalRate, 'amount' => $gpu2->price * $globalRate / 100, 'source' => 'Rate Global'],
        ], 'cancelled');
        $orderF2->update(['status' => 'cancelled', 'cancelled_at' => now()->subDays(4)]);

        $this->makeBank($affD, 'MANDIRI', '9876543210', $userD->name);
        $totalD = round($commF1->commission_amount + $commG1->commission_amount, 0);
        AffiliateWithdrawal::create([
            'affiliate_id'        => $affD->id,
            'amount'              => $totalD,
            'bank_name'           => 'MANDIRI',
            'bank_account_number' => '9876543210',
            'bank_account_name'   => $userD->name,
            'status'              => 'pending',
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // SCENARIO 8: affE — Withdrawal APPROVED oleh admin (transfer in progress)
        // Admin sudah approve, tapi belum mark paid
        // ─────────────────────────────────────────────────────────────────────
        $userE  = $this->makeUser('Nining Hartati', 'affe@afftest.com', 'affiliate');
        $buyerH = $this->makeUser('Rizal Maulana',  'buyerh@afftest.com', 'user');
        $affE   = $this->makeAffiliate($userE, 'TRACKE001');

        $orderH1 = $this->makeOrder($buyerH, $affE, 'TEST-H001', [
            ['sku' => $gpu2, 'qty' => 1], ['sku' => $cpuIntel, 'qty' => 1],
        ], daysAgo: 30);
        $commH1 = $this->makeCommission($affE, $orderH1, [
            ['sku_code' => $gpu2->sku_code,    'qty' => 1, 'price' => $gpu2->price,    'rate' => $globalRate, 'amount' => $gpu2->price * $globalRate / 100,    'source' => 'Rate Global'],
            ['sku_code' => $cpuIntel->sku_code,'qty' => 1, 'price' => $cpuIntel->price,'rate' => $globalRate, 'amount' => $cpuIntel->price * $globalRate / 100, 'source' => 'Rate Global'],
        ], 'approved');

        $this->makeBank($affE, 'BRI', '3344556677', $userE->name);
        AffiliateWithdrawal::create([
            'affiliate_id'        => $affE->id,
            'amount'              => round($commH1->commission_amount, 0),
            'bank_name'           => 'BRI',
            'bank_account_number' => '3344556677',
            'bank_account_name'   => $userE->name,
            'status'              => 'approved',
            'admin_note'          => 'Sudah diverifikasi, transfer akan dilakukan hari ini.',
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // SCENARIO 9: affF — Withdrawal REJECTED (data bank salah)
        // Commission masih 'approved', balance tetap ada untuk coba lagi
        // ─────────────────────────────────────────────────────────────────────
        $userF  = $this->makeUser('Indah Sulistyowati', 'afff@afftest.com', 'affiliate');
        $buyerI = $this->makeUser('Bayu Setiawan',      'buyeri@afftest.com', 'user');
        $affF   = $this->makeAffiliate($userF, 'TRACKF001');

        $orderI1 = $this->makeOrder($buyerI, $affF, 'TEST-I001', [
            ['sku' => $cpuAmd, 'qty' => 1], ['sku' => $cpuIntel, 'qty' => 1],
        ], daysAgo: 25);
        $commI1 = $this->makeCommission($affF, $orderI1, [
            ['sku_code' => $cpuAmd->sku_code,  'qty' => 1, 'price' => $cpuAmd->price,  'rate' => $globalRate, 'amount' => $cpuAmd->price * $globalRate / 100,  'source' => 'Rate Global'],
            ['sku_code' => $cpuIntel->sku_code,'qty' => 1, 'price' => $cpuIntel->price,'rate' => $globalRate, 'amount' => $cpuIntel->price * $globalRate / 100, 'source' => 'Rate Global'],
        ], 'approved');

        $this->makeBank($affF, 'BNI', '1111111111', $userF->name);
        AffiliateWithdrawal::create([
            'affiliate_id'        => $affF->id,
            'amount'              => round($commI1->commission_amount, 0),
            'bank_name'           => 'BNI',
            'bank_account_number' => '1111111111',
            'bank_account_name'   => $userF->name,
            'status'              => 'rejected',
            'admin_note'          => 'Nama rekening tidak sesuai identitas terdaftar. Mohon perbarui data rekening.',
        ]);
        // commission tetap 'approved', balance tetap bisa dicairkan setelah update data

        // ─────────────────────────────────────────────────────────────────────
        // SCENARIO 10: affG — Super referrer, banyak pembeli, saldo besar, belum WD
        // 4 buyer, 5 order, mix commission approved + paid, no withdrawal yet
        // ─────────────────────────────────────────────────────────────────────
        $userG  = $this->makeUser('Yoga Pratama',       'affg@afftest.com', 'affiliate');
        $buyerJ = $this->makeUser('Bintang Saputra',    'buyerj@afftest.com', 'user');
        $buyerK = $this->makeUser('Tegar Wicaksono',    'buyerk@afftest.com', 'user');
        $buyerL = $this->makeUser('Laras Ningrum',      'buyerl@afftest.com', 'user');
        $buyerM = $this->makeUser('Kevin Kurniawan',    'buyerm@afftest.com', 'user');
        $affG   = $this->makeAffiliate($userG, 'TRACKG001');

        $ordersG = [
            ['buyer' => $buyerJ, 'num' => 'TEST-J001', 'items' => [['sku' => $gpu1, 'qty' => 1], ['sku' => $gpu2, 'qty' => 1]], 'status' => 'paid',     'daysAgo' => 60],
            ['buyer' => $buyerJ, 'num' => 'TEST-J002', 'items' => [['sku' => $cpuAmd, 'qty' => 2]],                              'status' => 'paid',     'daysAgo' => 45],
            ['buyer' => $buyerK, 'num' => 'TEST-K001', 'items' => [['sku' => $gpu1, 'qty' => 1], ['sku' => $cpuIntel, 'qty' => 1]], 'status' => 'approved', 'daysAgo' => 30],
            ['buyer' => $buyerL, 'num' => 'TEST-L001', 'items' => [['sku' => $gpu2, 'qty' => 2]],                                'status' => 'approved', 'daysAgo' => 14],
            ['buyer' => $buyerM, 'num' => 'TEST-M001', 'items' => [['sku' => $gpu1, 'qty' => 1], ['sku' => $cpuAmd, 'qty' => 1]], 'status' => 'approved', 'daysAgo' => 7],
        ];

        foreach ($ordersG as $o) {
            $order = $this->makeOrder($o['buyer'], $affG, $o['num'], $o['items'], daysAgo: $o['daysAgo']);
            $lineItems = array_map(fn($i) => [
                'sku_code' => $i['sku']->sku_code,
                'qty'      => $i['qty'],
                'price'    => $i['sku']->price,
                'rate'     => $globalRate,
                'amount'   => $i['sku']->price * $i['qty'] * $globalRate / 100,
                'source'   => 'Rate Global',
            ], $o['items']);
            $this->makeCommission($affG, $order, $lineItems, $o['status']);
        }

        $this->makeBank($affG, 'BCA', '8877665544', $userG->name, true);

        // ── Summary ──────────────────────────────────────────────────────────
        $this->command->newLine();
        $this->command->info('=== AFFILIATE TEST DATA ===');
        $this->command->info("Global commission rate: {$globalRate}%");
        $this->command->newLine();

        $this->command->info('--- Affiliates ---');
        $this->command->table(
            ['Email', 'Kode', 'Rule', 'Status Affiliate'],
            [
                ['affa@afftest.com',    'TRACKA001', '[TEST] Per-SKU GPU Rate',     'active'],
                ['affb@afftest.com',    'TRACKB001', '[TEST] Kategori GPU',          'active'],
                ['affc@afftest.com',    'TRACKC001', '[TEST] Brand MSI + Catch-all', 'active'],
                ['affd@afftest.com',    'TRACKD001', 'Rate Global',                  'active'],
                ['affe@afftest.com',    'TRACKE001', 'Rate Global',                  'active'],
                ['afff@afftest.com',    'TRACKF001', 'Rate Global',                  'active'],
                ['affg@afftest.com',    'TRACKG001', 'Rate Global',                  'active'],
                ['affsusp@afftest.com', 'SUSP001',   '-',                            'suspended'],
                ['affpending@afftest.com','PENDING001','-',                          'pending'],
            ]
        );

        $this->command->newLine();
        $this->command->info('--- Order & Komisi ---');
        $this->command->table(
            ['Order', 'Affiliate', 'Komisi', 'Status Komisi'],
            [
                ['TEST-A001', 'TRACKA001', 'Rp '.number_format((float)$commA1->commission_amount), 'approved → WD paid'],
                ['TEST-B001', 'TRACKB001', 'Rp '.number_format((float)$commB1->commission_amount), 'pending'],
                ['TEST-C001', 'TRACKC001', 'Rp '.number_format((float)$commC1->commission_amount), 'paid'],
                ['TEST-D001', 'TRACKA001', 'Rp '.number_format((float)$commD1->commission_amount), 'cancelled (order dibatalkan)'],
                ['TEST-E001', 'SUSP001',   '-', 'approved (pre-suspend)'],
                ['TEST-F001', 'TRACKD001', 'Rp '.number_format((float)$commF1->commission_amount), 'approved → WD pending'],
                ['TEST-G001', 'TRACKD001', 'Rp '.number_format((float)$commG1->commission_amount), 'approved → WD pending'],
                ['TEST-F002', 'TRACKD001', '-', 'cancelled (order dibatalkan)'],
                ['TEST-H001', 'TRACKE001', 'Rp '.number_format((float)$commH1->commission_amount), 'approved → WD approved (transfer)'],
                ['TEST-I001', 'TRACKF001', 'Rp '.number_format((float)$commI1->commission_amount), 'approved → WD rejected (data salah)'],
                ['TEST-J001+J002+K001+L001+M001', 'TRACKG001', '(5 order)', 'mix paid + approved, belum WD'],
            ]
        );

        $this->command->newLine();
        $this->command->info('--- Withdrawal Summary ---');
        $this->command->table(
            ['Affiliate', 'Amount', 'Bank', 'Status WD', 'Catatan'],
            [
                ['TRACKA001', 'Rp '.number_format((float)$commA1->commission_amount), 'BCA',     'paid',     'Selesai'],
                ['TRACKD001', 'Rp '.number_format($totalD),                           'MANDIRI', 'pending',  'Menunggu admin'],
                ['TRACKE001', 'Rp '.number_format((float)$commH1->commission_amount), 'BRI',     'approved', 'Transfer hari ini'],
                ['TRACKF001', 'Rp '.number_format((float)$commI1->commission_amount), 'BNI',     'rejected', 'Nama rekening salah'],
                ['TRACKB001', '-', 'BNI', '-', 'Commission pending, belum bisa WD'],
                ['TRACKG001', '-', 'BCA', '-', 'Saldo besar, belum ajukan WD'],
            ]
        );
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function makeUser(string $name, string $email, string $role): User
    {
        $user = User::create([
            'name'              => $name,
            'email'             => $email,
            'password'          => bcrypt('password'),
            'email_verified_at' => now(),
            'is_active'         => true,
        ]);
        $user->assignRole($role);
        return $user;
    }

    private function makeAffiliate(User $user, string $code, string $status = 'active'): Affiliate
    {
        return Affiliate::create([
            'user_id'             => $user->id,
            'referral_code'       => $code,
            'status'              => $status,
            'nik'                 => '320123456789' . rand(1000, 9999),
            'approved_at'         => in_array($status, ['active', 'suspended']) ? now()->subDays(30) : null,
        ]);
    }

    private function makeBank(Affiliate $affiliate, string $bankName, string $accountNumber, string $accountName, bool $isDefault = true): AffiliateBankAccount
    {
        return AffiliateBankAccount::create([
            'affiliate_id'        => $affiliate->id,
            'bank_name'           => $bankName,
            'bank_account_number' => $accountNumber,
            'bank_account_name'   => $accountName,
            'is_default'          => $isDefault,
        ]);
    }

    private function makeOrder(User $buyer, Affiliate $affiliate, string $number, array $items, int $daysAgo = 3): Order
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
            'paid_at'             => now()->subDays($daysAgo + 3),
            'processed_at'        => now()->subDays($daysAgo + 2),
            'shipped_at'          => now()->subDays($daysAgo + 1),
            'completed_at'        => now()->subDays($daysAgo),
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
