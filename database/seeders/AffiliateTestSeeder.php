<?php

namespace Database\Seeders;

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\AffiliateCustomSkuRate;
use App\Models\AffiliateSkuRate;
use App\Models\AffiliateWithdrawal;
use App\Models\Order;
use App\Models\ProductSku;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AffiliateTestSeeder extends Seeder
{
    public function run(): void
    {
        // Clean old test data
        User::where('email', 'like', '%@afftest.com')->each(function ($u) {
            Order::where('user_id', $u->id)->each(fn ($o) => $o->items()->delete());
            Order::where('user_id', $u->id)->delete();
            Affiliate::where('user_id', $u->id)->each(function ($a) {
                AffiliateCommission::where('affiliate_id', $a->id)->delete();
                AffiliateWithdrawal::where('affiliate_id', $a->id)->delete();
                AffiliateCustomSkuRate::where('affiliate_id', $a->id)->delete();
                $a->delete();
            });
            $u->forceDelete();
        });

        $globalRate = (float) StoreSetting::get('affiliate_commission_rate', 5);

        // SKUs
        $gpu1     = ProductSku::where('sku_code', 'PRD-ASUS-GPU-0001-OCEDITION')->first();   // Rp9,250,000
        $gpu2     = ProductSku::where('sku_code', 'PRD-MSI-GPU-0001-BLACKEDITION')->first(); // Rp5,100,000
        $cpuAmd   = ProductSku::where('sku_code', 'PRD-AMD-CPU-0001-BOX')->first();          // Rp6,000,000 — global SKU 50%
        $cpuIntel = ProductSku::where('sku_code', 'PRD-INTEL-CPU-0001-BOX')->first();        // Rp7,450,000

        // ─── SCENARIO 1: Track A — Affiliate tanpa komisi khusus ──────────────
        // Rule: pakai global SKU rate jika ada, fallback global 5%
        // Items: 1x gpu1 (no global SKU rate → 5%) + 1x cpuAmd (global SKU 50%)
        // Komisi: 9,250,000 * 5% + 6,000,000 * 50% = 462,500 + 3,000,000 = 3,462,500
        // Lifecycle: pending → approved → withdrawal requested → withdrawal paid

        $userA = $this->makeUser('Budi Santoso (Affiliate Track A)', 'affa@afftest.com', 'affiliate');
        $buyerA = $this->makeUser('Andi Wijaya (Pembeli A)', 'buyera@afftest.com', 'user');

        $affA = Affiliate::create([
            'user_id'              => $userA->id,
            'referral_code'        => 'TRACKA001',
            'status'               => 'active',
            'commission_rate'      => null,
            'bank_name'            => 'BCA',
            'bank_account_number'  => '1234567890',
            'bank_account_name'    => 'Budi Santoso',
            'approved_at'          => now()->subDays(14),
        ]);

        $orderA = $this->makeOrder($buyerA, $affA, 'TEST-A001', 'bank_transfer', [
            ['sku' => $gpu1, 'qty' => 1],
            ['sku' => $cpuAmd, 'qty' => 1],
        ]);

        // Hitung komisi Track A
        $skuRatesGlobal = AffiliateSkuRate::pluck('commission_rate', 'sku_code');
        $commA = $this->calcCommission($orderA, $skuRatesGlobal, $globalRate);

        $commA_rec = AffiliateCommission::create([
            'affiliate_id'      => $affA->id,
            'order_id'          => $orderA->id,
            'order_total'       => $orderA->grand_total,
            'commission_rate'   => $globalRate,
            'commission_amount' => $commA['total'],
            'status'            => 'approved', // sudah diapprove admin
        ]);

        // Affiliate request withdrawal
        AffiliateWithdrawal::create([
            'affiliate_id'        => $affA->id,
            'amount'              => $commA['total'],
            'bank_name'           => $affA->bank_name,
            'bank_account_number' => $affA->bank_account_number,
            'bank_account_name'   => $affA->bank_account_name,
            'status'              => 'paid',
            'admin_note'          => 'Pencairan approved - Test Scenario 1',
            'paid_at'             => now()->subDays(2),
        ]);

        $this->log('Skenario 1 (Track A) selesai', [
            'affiliate'      => $userA->email . ' [' . $affA->referral_code . ']',
            'items'          => 'ASUS GPU Rp9.25jt (rate 5%) + AMD CPU Rp6jt (rate 50%)',
            'total_order'    => 'Rp ' . number_format($orderA->grand_total),
            'komisi_detail'  => $commA['detail'],
            'total_komisi'   => 'Rp ' . number_format($commA['total']),
            'status_komisi'  => 'approved',
            'withdrawal'     => 'Rp ' . number_format($commA['total']) . ' → paid',
        ]);

        // ─── SCENARIO 2: Track B — Affiliate dengan komisi khusus ────────────
        // custom_rate = 8%, custom SKU rate: gpu1 = 12%
        // Items: 1x gpu1 (custom SKU 12%) + 1x cpuIntel (custom global 8%)
        // Komisi: 9,250,000 * 12% + 7,450,000 * 8% = 1,110,000 + 596,000 = 1,706,000
        // Lifecycle: pending → approved → mark paid langsung (tanpa withdrawal)

        $userB  = $this->makeUser('Sari Dewi (Affiliate Track B)', 'affb@afftest.com', 'affiliate');
        $buyerB = $this->makeUser('Roni Pratama (Pembeli B)', 'buyerb@afftest.com', 'user');

        $affB = Affiliate::create([
            'user_id'              => $userB->id,
            'referral_code'        => 'TRACKB001',
            'status'               => 'active',
            'commission_rate'      => 8.00, // Track B: custom global rate
            'bank_name'            => 'Mandiri',
            'bank_account_number'  => '9876543210',
            'bank_account_name'    => 'Sari Dewi',
            'approved_at'          => now()->subDays(10),
        ]);

        // Set custom SKU rate untuk gpu1
        AffiliateCustomSkuRate::create([
            'affiliate_id'    => $affB->id,
            'sku_code'        => $gpu1->sku_code,
            'commission_rate' => 12.00,
        ]);

        $orderB = $this->makeOrder($buyerB, $affB, 'TEST-B001', 'bank_transfer', [
            ['sku' => $gpu1, 'qty' => 1],
            ['sku' => $cpuIntel, 'qty' => 1],
        ]);

        // Hitung komisi Track B
        $skuRatesCustomB = AffiliateCustomSkuRate::where('affiliate_id', $affB->id)
            ->pluck('commission_rate', 'sku_code');
        $commB = $this->calcCommission($orderB, $skuRatesCustomB, (float) $affB->commission_rate);

        $commB_rec = AffiliateCommission::create([
            'affiliate_id'      => $affB->id,
            'order_id'          => $orderB->id,
            'order_total'       => $orderB->grand_total,
            'commission_rate'   => (float) $affB->commission_rate,
            'commission_amount' => $commB['total'],
            'status'            => 'paid', // mark paid langsung oleh admin
        ]);

        $this->log('Skenario 2 (Track B) selesai', [
            'affiliate'      => $userB->email . ' [' . $affB->referral_code . '] — custom rate 8%',
            'custom_sku'     => $gpu1->sku_code . ' → 12%',
            'items'          => 'ASUS GPU Rp9.25jt (rate 12%) + Intel CPU Rp7.45jt (rate 8%)',
            'total_order'    => 'Rp ' . number_format($orderB->grand_total),
            'komisi_detail'  => $commB['detail'],
            'total_komisi'   => 'Rp ' . number_format($commB['total']),
            'status_komisi'  => 'paid (mark paid langsung tanpa withdrawal)',
        ]);

        // ─── SCENARIO 3: Order Dibatalkan → Komisi Auto-Cancel ───────────────
        // Order masuk completed dulu (komisi pending), lalu order di-cancel
        // Fix 5: processStatusUpdate harus auto-cancel komisi pending

        $buyerC = $this->makeUser('Lina Susanti (Pembeli C)', 'buyerc@afftest.com', 'user');

        $orderC = $this->makeOrder($buyerC, $affA, 'TEST-C001', 'bank_transfer', [
            ['sku' => $gpu2, 'qty' => 2], // 2x MSI GPU Rp5,100,000 = Rp10,200,000 - rate 5%
        ]);

        // Komisi pending dulu (seperti order completed)
        $commC = $this->calcCommission($orderC, $skuRatesGlobal, $globalRate);
        $commC_rec = AffiliateCommission::create([
            'affiliate_id'      => $affA->id,
            'order_id'          => $orderC->id,
            'order_total'       => $orderC->grand_total,
            'commission_rate'   => $globalRate,
            'commission_amount' => $commC['total'],
            'status'            => 'pending',
        ]);

        // Simulasi: order di-cancel → Fix 5: auto-cancel pending commission
        $orderC->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        AffiliateCommission::where('order_id', $orderC->id)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);

        $this->log('Skenario 3 (Order Cancelled) selesai', [
            'affiliate'     => $userA->email . ' [' . $affA->referral_code . '] Track A',
            'items'         => '2x MSI GPU Rp5.1jt = Rp10.2jt',
            'komisi_awal'   => 'Rp ' . number_format($commC['total']) . ' (pending)',
            'status_akhir'  => 'cancelled (auto-cancel saat order dibatalkan)',
        ]);

        // ─── SCENARIO 4: Track B — Multi-item, partial SKU match ─────────────
        // Affiliate punya 1 custom SKU rate, order punya 2 items:
        // Item 1: gpu1 → pakai custom SKU 12%
        // Item 2: gpu2 → tidak ada custom SKU → pakai custom global 8%
        // Item 3: cpuAmd → tidak ada custom SKU → pakai custom global 8%
        //         CATATAN: global SKU rate 50% untuk cpuAmd DIABAIKAN di Track B

        $buyerD = $this->makeUser('Hendra Wijaya (Pembeli D)', 'buyerd@afftest.com', 'user');

        $orderD = $this->makeOrder($buyerD, $affB, 'TEST-D001', 'bank_transfer', [
            ['sku' => $gpu1, 'qty' => 1],   // custom SKU 12%
            ['sku' => $gpu2, 'qty' => 1],   // no custom SKU → custom global 8%
            ['sku' => $cpuAmd, 'qty' => 1], // no custom SKU → custom global 8% (bukan 50% global!)
        ]);

        $commD = $this->calcCommission($orderD, $skuRatesCustomB, (float) $affB->commission_rate);
        AffiliateCommission::create([
            'affiliate_id'      => $affB->id,
            'order_id'          => $orderD->id,
            'order_total'       => $orderD->grand_total,
            'commission_rate'   => (float) $affB->commission_rate,
            'commission_amount' => $commD['total'],
            'status'            => 'pending',
        ]);

        $this->log('Skenario 4 (Track B partial SKU match) selesai', [
            'affiliate'     => $userB->email . ' [' . $affB->referral_code . '] custom rate 8%',
            'custom_sku'    => $gpu1->sku_code . ' → 12% | gpu2 & cpuAmd → fallback 8% (global 50% DIABAIKAN)',
            'items'         => 'ASUS GPU 12% + MSI GPU 8% + AMD CPU 8%',
            'total_order'   => 'Rp ' . number_format($orderD->grand_total),
            'komisi_detail' => $commD['detail'],
            'total_komisi'  => 'Rp ' . number_format($commD['total']),
            'status_komisi' => 'pending',
        ]);

        // ─── SCENARIO 5: Affiliate Pending (belum disetujui) ─────────────────
        $userPending = $this->makeUser('Tono Subekti (Pending Affiliate)', 'affpending@afftest.com', 'user');
        Affiliate::create([
            'user_id'         => $userPending->id,
            'referral_code'   => 'PENDING001',
            'status'          => 'pending',
            'commission_rate' => null,
            'approved_at'     => null,
        ]);
        $this->log('Skenario 5 (Pending Affiliate)', [
            'user'   => $userPending->email,
            'status' => 'pending — menunggu persetujuan admin, belum bisa dapat komisi',
        ]);

        // ─── SCENARIO 6: Affiliate Suspended ─────────────────────────────────
        $userSusp = $this->makeUser('Maya Kartika (Suspended Affiliate)', 'affsusp@afftest.com', 'affiliate');

        $affSusp = Affiliate::create([
            'user_id'              => $userSusp->id,
            'referral_code'        => 'SUSP001',
            'status'               => 'suspended',
            'commission_rate'      => null,
            'bank_name'            => 'BRI',
            'bank_account_number'  => '1122334455',
            'bank_account_name'    => 'Maya Kartika',
            'approved_at'          => now()->subDays(30),
        ]);

        // Komisi historis sebelum suspend
        $buyerE = $this->makeUser('Teguh Prasetyo (Pembeli E)', 'buyere@afftest.com', 'user');
        $orderE = $this->makeOrder($buyerE, $affSusp, 'TEST-E001', 'bank_transfer', [
            ['sku' => $gpu2, 'qty' => 1],
        ]);
        $commE = $this->calcCommission($orderE, $skuRatesGlobal, $globalRate);
        AffiliateCommission::create([
            'affiliate_id'      => $affSusp->id,
            'order_id'          => $orderE->id,
            'order_total'       => $orderE->grand_total,
            'commission_rate'   => $globalRate,
            'commission_amount' => $commE['total'],
            'status'            => 'approved', // approved sebelum suspend
        ]);

        $this->log('Skenario 6 (Suspended Affiliate)', [
            'user'           => $userSusp->email,
            'status'         => 'suspended',
            'komisi_lama'    => 'Rp ' . number_format($commE['total']) . ' (approved, sebelum suspend)',
            'catatan'        => 'Ref link tidak lagi menghasilkan komisi baru saat suspended',
        ]);

        $this->command->newLine();
        $this->command->info('=== RINGKASAN AFFILIATE TEST DATA ===');
        $this->command->table(
            ['Email', 'Referral', 'Status', 'Commission Rate'],
            [
                [$userA->email,       'TRACKA001', 'active',    'null (Track A - Global)'],
                [$userB->email,       'TRACKB001', 'active',    '8% custom (Track B)'],
                [$userPending->email, 'PENDING001', 'pending',  'null'],
                [$userSusp->email,    'SUSP001',   'suspended', 'null'],
            ]
        );
        $this->command->table(
            ['Order', 'Affiliate', 'Track', 'Total Order', 'Komisi', 'Status'],
            [
                ['TEST-A001', 'TRACKA001', 'A', 'Rp ' . number_format($orderA->grand_total), 'Rp ' . number_format($commA['total']), 'approved → withdrawal paid'],
                ['TEST-B001', 'TRACKB001', 'B', 'Rp ' . number_format($orderB->grand_total), 'Rp ' . number_format($commB['total']), 'paid (mark langsung)'],
                ['TEST-C001', 'TRACKA001', 'A', 'Rp ' . number_format($orderC->grand_total), 'Rp ' . number_format($commC['total']), 'cancelled (order dibatal)'],
                ['TEST-D001', 'TRACKB001', 'B', 'Rp ' . number_format($orderD->grand_total), 'Rp ' . number_format($commD['total']), 'pending'],
                ['TEST-E001', 'SUSP001',   'A', 'Rp ' . number_format($orderE->grand_total), 'Rp ' . number_format($commE['total']), 'approved (pre-suspend)'],
            ]
        );
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function makeUser(string $name, string $email, string $role): User
    {
        $user = User::create([
            'name'               => $name,
            'email'              => $email,
            'password'           => bcrypt('password'),
            'email_verified_at'  => now(),
        ]);
        $user->assignRole($role);
        return $user;
    }

    private function makeOrder(User $buyer, Affiliate $affiliate, string $number, string $payment, array $items): Order
    {
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += $item['sku']->price * $item['qty'];
        }

        $order = Order::create([
            'order_number'       => $number,
            'user_id'            => $buyer->id,
            'affiliate_id'       => $affiliate->id,
            'shipping_address'   => 'Jl. Test No.1, Jakarta Selatan, DKI Jakarta 12345',
            'receiver_name'      => $buyer->name,
            'receiver_phone'     => '08123456789',
            'total_product_price'=> $subtotal,
            'shipping_cost'      => 0,
            'tax_amount'         => 0,
            'service_fee'        => 0,
            'grand_total'        => $subtotal,
            'status'             => 'completed',
            'payment_method'     => $payment,
            'courier'            => 'manual',
            'courier_service'    => '-',
            'paid_at'            => now()->subDays(3),
            'processed_at'       => now()->subDays(2),
            'shipped_at'         => now()->subDays(1),
            'completed_at'       => now(),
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

    private function calcCommission(Order $order, $skuRates, float $fallback): array
    {
        $total  = 0;
        $detail = [];

        foreach ($order->items as $item) {
            $rate = isset($skuRates[$item->sku_code])
                ? (float) $skuRates[$item->sku_code]
                : $fallback;
            $amount = $item->price_at_purchase * $item->quantity * $rate / 100;
            $total += $amount;
            $detail[] = $item->sku_code . ' × ' . $item->quantity
                . ' Rp' . number_format($item->price_at_purchase)
                . ' × ' . $rate . '% = Rp' . number_format($amount);
        }

        return ['total' => round($total, 2), 'detail' => implode(' | ', $detail)];
    }

    private function log(string $title, array $data): void
    {
        $this->command->newLine();
        $this->command->info("✓ {$title}");
        foreach ($data as $k => $v) {
            $this->command->line("  {$k}: {$v}");
        }
    }
}
