<?php

namespace Database\Seeders;

use App\Models\Affiliate;
use App\Models\ClipperSubmission;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClipperTestSeeder extends Seeder
{
    public function run(): void
    {
        // ── Cleanup ──────────────────────────────────────────────────────────
        $testAffIds = Affiliate::whereHas('user',
            fn($q) => $q->where('email', 'like', '%@cliptest.com')
        )->pluck('id');

        if ($testAffIds->isNotEmpty()) {
            ClipperSubmission::whereIn('affiliate_id', $testAffIds)->delete();
            Affiliate::whereIn('id', $testAffIds)->delete();
        }

        User::where('email', 'like', '%@cliptest.com')->each(fn($u) => $u->forceDelete());

        // ── Store settings ────────────────────────────────────────────────────
        StoreSetting::set('clipper_min_views', 1000);
        StoreSetting::set('clipper_rate_per_thousand', 5000);

        // ── Affiliates ────────────────────────────────────────────────────────
        $affA = $this->makeAffiliate('Rina Kusuma (Clipper A)', 'clipa@cliptest.com', 'CLIPA001');
        $affB = $this->makeAffiliate('Bagas Nugroho (Clipper B)', 'clipb@cliptest.com', 'CLIPB001');
        $affC = $this->makeAffiliate('Citra Maharani (Clipper C)', 'clipc@cliptest.com', 'CLIPC001');
        $affD = $this->makeAffiliate('Doni Setiawan (Clipper D)', 'clipd@cliptest.com', 'CLIPD001');
        $affE = $this->makeAffiliate('Eka Permana (Clipper E)', 'clipe@cliptest.com', 'CLIPE001');

        // ─────────────────────────────────────────────────────────────────────
        // AFFILIATE A — Multi-status mix (6 submissions)
        // ─────────────────────────────────────────────────────────────────────

        // 1. Pending – views cukup, belum di-review
        $this->make($affA, [
            'title'      => '[TEST] Review RTX 4090 Gaming PC Build 2025',
            'video_url'  => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'platform'   => 'youtube',
            'video_id'   => 'dQw4w9WgXcQ',
            'view_count' => 5_200,
            'status'     => 'pending',
        ]);

        // 2. Pending – views belum cukup (di bawah min 1000)
        $this->make($affA, [
            'title'      => '[TEST] Unboxing Keyboard Mechanical Budget 2025',
            'video_url'  => 'https://www.tiktok.com/@clipa/video/7001234567890123456',
            'platform'   => 'tiktok',
            'video_id'   => '7001234567890123456',
            'view_count' => 420,
            'status'     => 'pending',
        ]);

        // 3. Approved – belum dibayar (payment_status=unpaid)
        $this->make($affA, [
            'title'             => '[TEST] Best Gaming PC Under 15 Juta – Worth It?',
            'video_url'         => 'https://www.youtube.com/watch?v=abc111aaa',
            'platform'          => 'youtube',
            'video_id'          => 'abc111aaa',
            'view_count'        => 10_500,
            'status'            => 'approved',
            'rate_per_thousand' => 5_000,
            'payment_amount'    => 10_500 / 1000 * 5_000,
            'payment_status'    => 'unpaid',
            'admin_notes'       => 'Konten bagus, views organik.',
        ]);

        // 4. Approved – sudah dibayar
        $this->make($affA, [
            'title'             => '[TEST] PC Gaming Rp 10 Juta vs Rp 20 Juta Comparison',
            'video_url'         => 'https://www.youtube.com/watch?v=abc222bbb',
            'platform'          => 'youtube',
            'video_id'          => 'abc222bbb',
            'view_count'        => 22_300,
            'status'            => 'approved',
            'rate_per_thousand' => 5_000,
            'payment_amount'    => 22_300 / 1000 * 5_000,
            'payment_status'    => 'paid',
        ]);

        // 5. Rejected – notes lengkap
        $this->make($affA, [
            'title'       => '[TEST] Review Headset Gaming Murah',
            'video_url'   => 'https://www.youtube.com/watch?v=abc333ccc',
            'platform'    => 'youtube',
            'video_id'    => 'abc333ccc',
            'view_count'  => 3_800,
            'status'      => 'rejected',
            'admin_notes' => 'Produk yang di-review bukan dari toko kami. Mohon submit ulang dengan produk yang sesuai.',
        ]);

        // 6. Flagged – kecurigaan view bot
        $this->make($affA, [
            'title'       => '[TEST] PC Build Challenge Budget 5 Juta',
            'video_url'   => 'https://www.tiktok.com/@clipa/video/7009876543210987654',
            'platform'    => 'tiktok',
            'video_id'    => '7009876543210987654',
            'view_count'  => 87_000,
            'status'      => 'flagged',
            'admin_notes' => 'Terdeteksi lonjakan views tidak wajar dalam 12 jam. Sedang diinvestigasi.',
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // AFFILIATE B — Earner aktif YouTube (2 submissions)
        // ─────────────────────────────────────────────────────────────────────

        // 7. Pending – views lebih dari cukup
        $this->make($affB, [
            'title'      => '[TEST] Build PC Gaming 2025 – Guide Lengkap untuk Pemula',
            'video_url'  => 'https://www.youtube.com/watch?v=xyz999zzz',
            'platform'   => 'youtube',
            'video_id'   => 'xyz999zzz',
            'view_count' => 8_750,
            'status'     => 'pending',
        ]);

        // 8. Approved & Paid
        $this->make($affB, [
            'title'             => '[TEST] Cara Rakit PC Gaming Anti Budget Bocor',
            'video_url'         => 'https://www.youtube.com/watch?v=xyz888yyy',
            'platform'          => 'youtube',
            'video_id'          => 'xyz888yyy',
            'view_count'        => 31_600,
            'status'            => 'approved',
            'rate_per_thousand' => 5_000,
            'payment_amount'    => 31_600 / 1000 * 5_000,
            'payment_status'    => 'paid',
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // AFFILIATE C — Earner konsisten, 4 platform berbeda, semua sudah dibayar
        // ─────────────────────────────────────────────────────────────────────

        // 9. YouTube — approved, paid
        $this->make($affC, [
            'title'             => '[TEST] Review Monitor Gaming 165Hz Terbaik 2025',
            'video_url'         => 'https://www.youtube.com/watch?v=ccc001yyy',
            'platform'          => 'youtube',
            'video_id'          => 'ccc001yyy',
            'view_count'        => 18_400,
            'status'            => 'approved',
            'safety_status'     => 'safe',
            'rate_per_thousand' => 5_000,
            'payment_amount'    => 18_400 / 1000 * 5_000,
            'payment_status'    => 'paid',
            'admin_notes'       => 'Review komprehensif, engagement bagus.',
        ]);

        // 10. TikTok — approved, paid
        $this->make($affC, [
            'title'             => '[TEST] Keyboard + Mouse Gaming Murah Tapi Keren',
            'video_url'         => 'https://www.tiktok.com/@clipc/video/8001111222333444',
            'platform'          => 'tiktok',
            'video_id'          => '8001111222333444',
            'view_count'        => 42_800,
            'status'            => 'approved',
            'safety_status'     => 'safe',
            'rate_per_thousand' => 5_000,
            'payment_amount'    => 42_800 / 1000 * 5_000,
            'payment_status'    => 'paid',
        ]);

        // 11. Vimeo — approved, paid (platform berbeda)
        $this->make($affC, [
            'title'             => '[TEST] PC Build High-End 50 Juta – Showcase',
            'video_url'         => 'https://vimeo.com/987654321',
            'platform'          => 'vimeo',
            'video_id'          => '987654321',
            'view_count'        => 6_700,
            'status'            => 'approved',
            'safety_status'     => 'safe',
            'rate_per_thousand' => 5_000,
            'payment_amount'    => 6_700 / 1000 * 5_000,
            'payment_status'    => 'paid',
        ]);

        // 12. YouTube — approved, unpaid (paling baru, menunggu pembayaran)
        $this->make($affC, [
            'title'             => '[TEST] Cooling System PC Gaming – Air vs Liquid Cooler',
            'video_url'         => 'https://www.youtube.com/watch?v=ccc002yyy',
            'platform'          => 'youtube',
            'video_id'          => 'ccc002yyy',
            'view_count'        => 12_100,
            'status'            => 'approved',
            'safety_status'     => 'safe',
            'rate_per_thousand' => 5_000,
            'payment_amount'    => 12_100 / 1000 * 5_000,
            'payment_status'    => 'unpaid',
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // AFFILIATE D — Ada konten UNSAFE (safety review + flagged)
        // ─────────────────────────────────────────────────────────────────────

        // 13. YouTube — approved, paid, safe (normal submission)
        $this->make($affD, [
            'title'             => '[TEST] Budget PC Build 8 Juta – Bisa Main Game AAA?',
            'video_url'         => 'https://www.youtube.com/watch?v=ddd001yyy',
            'platform'          => 'youtube',
            'video_id'          => 'ddd001yyy',
            'view_count'        => 9_300,
            'status'            => 'approved',
            'safety_status'     => 'safe',
            'rate_per_thousand' => 5_000,
            'payment_amount'    => 9_300 / 1000 * 5_000,
            'payment_status'    => 'paid',
        ]);

        // 14. TikTok — flagged, safety_status=unsafe (konten melanggar aturan)
        $this->make($affD, [
            'title'       => '[TEST] Cara Hack Akun Game – \"Tutorial\" (FLAGGED)',
            'video_url'   => 'https://www.tiktok.com/@clipd/video/8009988776655443',
            'platform'    => 'tiktok',
            'video_id'    => '8009988776655443',
            'view_count'  => 55_000,
            'status'      => 'flagged',
            'safety_status' => 'unsafe',
            'admin_notes' => 'Konten mengandung panduan aktivitas ilegal. Safety review diperlukan sebelum tindakan lebih lanjut.',
        ]);

        // 15. YouTube — pending, safety_status=unsafe (terdeteksi sistem, belum ditangani admin)
        $this->make($affD, [
            'title'         => '[TEST] Review Produk – Auto-Flagged Safety System',
            'video_url'     => 'https://www.youtube.com/watch?v=ddd002yyy',
            'platform'      => 'youtube',
            'video_id'      => 'ddd002yyy',
            'view_count'    => 7_800,
            'status'        => 'pending',
            'safety_status' => 'unsafe',
        ]);

        // 16. Instagram — pending, normal (menunggu review seperti biasa)
        $this->make($affD, [
            'title'      => '[TEST] Unboxing Gaming Chair Budget vs Premium',
            'video_url'  => 'https://www.instagram.com/reel/CZtestREEL/',
            'platform'   => 'instagram',
            'video_id'   => 'CZtestREEL',
            'view_count' => 3_200,
            'status'     => 'pending',
            'safety_status' => 'unknown',
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // AFFILIATE E — Baru daftar, 1 submission, views sangat rendah
        // ─────────────────────────────────────────────────────────────────────

        // 17. YouTube — pending, view_count rendah, safety belum dicek
        $this->make($affE, [
            'title'         => '[TEST] PC Gaming Pertamaku – Unboxing & Setup',
            'video_url'     => 'https://www.youtube.com/watch?v=eee001yyy',
            'platform'      => 'youtube',
            'video_id'      => 'eee001yyy',
            'view_count'    => 150,
            'status'        => 'pending',
            'safety_status' => 'unknown',
        ]);

        // ── Summary ───────────────────────────────────────────────────────────
        $allIds = [$affA->id, $affB->id, $affC->id, $affD->id, $affE->id];

        $this->command->newLine();
        $this->command->info('=== CLIPPER TEST DATA ===');
        $this->command->info('Settings: min_views=1000, rate=Rp 5.000/1.000 views');
        $this->command->newLine();

        $this->command->info('--- Affiliates ---');
        $this->command->table(
            ['Email', 'Code', 'Scenario'],
            [
                ['clipa@cliptest.com', 'CLIPA001', 'Multi-status mix (6 submissions)'],
                ['clipb@cliptest.com', 'CLIPB001', 'Earner aktif YouTube (2 submissions)'],
                ['clipc@cliptest.com', 'CLIPC001', 'Earner konsisten multi-platform (4 submissions, semua paid)'],
                ['clipd@cliptest.com', 'CLIPD001', 'Ada konten unsafe + flagged (4 submissions)'],
                ['clipe@cliptest.com', 'CLIPE001', 'Baru daftar, 1 submission, 150 views'],
            ]
        );

        $this->command->newLine();
        $this->command->info('--- Submissions ---');
        $this->command->table(
            ['Affiliate', 'Title (40c)', 'Platform', 'Views', 'Status', 'Safety', 'Payment'],
            ClipperSubmission::with('affiliate.user')
                ->whereIn('affiliate_id', $allIds)
                ->get()
                ->map(fn($s) => [
                    $s->affiliate->user->email,
                    substr($s->title, 0, 40),
                    $s->platform,
                    number_format($s->view_count),
                    $s->status,
                    $s->safety_status,
                    $s->payment_status === 'paid'
                        ? 'Rp '.number_format($s->payment_amount)
                        : ($s->payment_amount ? 'unpaid Rp '.number_format($s->payment_amount) : '-'),
                ])
                ->toArray()
        );
    }

    private function makeAffiliate(string $name, string $email, string $code): Affiliate
    {
        $user = User::create([
            'name'              => $name,
            'email'             => $email,
            'password'          => bcrypt('password'),
            'email_verified_at' => now(),
            'is_active'         => true,
        ]);
        $user->assignRole('affiliate');

        return Affiliate::create([
            'user_id'       => $user->id,
            'referral_code' => $code,
            'status'        => 'active',
            'approved_at'   => now()->subDays(30),
        ]);
    }

    private function make(Affiliate $affiliate, array $attrs): ClipperSubmission
    {
        return ClipperSubmission::create(array_merge([
            'affiliate_id'   => $affiliate->id,
            'safety_status'  => 'safe',
            'view_count'     => 0,
            'payment_status' => 'unpaid',
        ], $attrs));
    }
}
