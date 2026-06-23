<?php

use App\Mail\ClipperStatusMail;
use App\Models\Affiliate;
use App\Models\ClipperSubmission;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

// ─── Helpers ──────────────────────────────────────────────────────────────────

function makeClipperUser(string $status = 'active'): array
{
    $user = User::factory()->withoutTwoFactor()->create();
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    $role = Role::firstOrCreate(['name' => 'affiliate', 'guard_name' => 'web']);
    $user->assignRole($role);
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $affiliate = Affiliate::create([
        'user_id'       => $user->id,
        'referral_code' => strtoupper(\Illuminate\Support\Str::random(8)),
        'status'        => $status,
    ]);

    return [$user, $affiliate];
}

function makeAdmin(): User
{
    $user = User::factory()->withoutTwoFactor()->create();
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    $role = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    $user->assignRole($role);
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    return $user;
}

function makeClipperSubmission(Affiliate $affiliate, array $attrs = []): ClipperSubmission
{
    return ClipperSubmission::create(array_merge([
        'affiliate_id'  => $affiliate->id,
        'title'         => 'Test Video Clip',
        'video_url'     => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        'platform'      => 'youtube',
        'video_id'      => 'dQw4w9WgXcQ',
        'status'        => 'pending',
        'safety_status' => 'safe',
        'view_count'    => 0,
        'payment_status'=> 'unpaid',
    ], $attrs));
}

function setClipperSettings(int $minViews = 1000, float $ratePerThousand = 5000): void
{
    StoreSetting::set('clipper_min_views', $minViews);
    StoreSetting::set('clipper_rate_per_thousand', $ratePerThousand);
}

// ─── Submit Clip ──────────────────────────────────────────────────────────────

describe('Submit Clip (Affiliate)', function () {

    it('affiliate aktif bisa submit clip dengan URL YouTube valid', function () {
        [$user, $affiliate] = makeClipperUser('active');

        $this->actingAs($user)
            ->post(route('affiliate-dashboard.clipper.store'), [
                'title'     => 'Review PC Gaming',
                'video_url' => 'https://www.youtube.com/watch?v=abc123',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        expect(ClipperSubmission::where('affiliate_id', $affiliate->id)->exists())->toBeTrue();
        expect(ClipperSubmission::where('affiliate_id', $affiliate->id)->first()->status)->toBe('pending');
    });

    it('affiliate aktif bisa submit clip dengan URL TikTok', function () {
        [$user, $affiliate] = makeClipperUser('active');

        $this->actingAs($user)
            ->post(route('affiliate-dashboard.clipper.store'), [
                'title'     => 'Unboxing TikTok',
                'video_url' => 'https://www.tiktok.com/@user/video/12345678901',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $sub = ClipperSubmission::where('affiliate_id', $affiliate->id)->first();
        expect($sub->platform)->toBe('tiktok');
    });

    it('URL dari domain tidak diizinkan ditolak dan tidak disimpan', function () {
        [$user, $affiliate] = makeClipperUser('active');

        $this->actingAs($user)
            ->post(route('affiliate-dashboard.clipper.store'), [
                'title'     => 'Video Mencurigakan',
                'video_url' => 'https://malicious-site.com/video/123',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('video_url');

        expect(ClipperSubmission::where('affiliate_id', $affiliate->id)->exists())->toBeFalse();
    });

    it('affiliate yang tidak aktif tidak bisa submit', function () {
        [$user] = makeClipperUser('pending');

        $this->actingAs($user)
            ->post(route('affiliate-dashboard.clipper.store'), [
                'title'     => 'Video Test',
                'video_url' => 'https://www.youtube.com/watch?v=abc123',
            ])
            ->assertStatus(403);
    });

    it('affiliate suspended tidak bisa submit', function () {
        [$user] = makeClipperUser('suspended');

        $this->actingAs($user)
            ->post(route('affiliate-dashboard.clipper.store'), [
                'title'     => 'Video Test',
                'video_url' => 'https://www.youtube.com/watch?v=abc123',
            ])
            ->assertStatus(403);
    });

    it('title wajib diisi', function () {
        [$user] = makeClipperUser('active');

        $this->actingAs($user)
            ->post(route('affiliate-dashboard.clipper.store'), [
                'video_url' => 'https://www.youtube.com/watch?v=abc123',
            ])
            ->assertSessionHasErrors('title');
    });

});

// ─── Admin Approve ────────────────────────────────────────────────────────────

describe('Admin Approve Clip', function () {

    it('admin bisa approve clip dengan views cukup', function () {
        Mail::fake();
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate, ['view_count' => 5000]);
        setClipperSettings(minViews: 1000, ratePerThousand: 5000);

        $this->actingAs($admin)
            ->patch(route('clipper.approve', $sub->id))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $sub->refresh();
        expect($sub->status)->toBe('approved');
        // 5000 views / 1000 * 5000 = Rp 25.000
        expect((float) $sub->payment_amount)->toBe(25_000.0);
        expect((float) $sub->rate_per_thousand)->toBe(5_000.0);
    });

    it('admin tidak bisa approve jika views belum cukup', function () {
        Mail::fake();
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate, ['view_count' => 500]);
        setClipperSettings(minViews: 1000);

        $this->actingAs($admin)
            ->patch(route('clipper.approve', $sub->id))
            ->assertSessionHasErrors();

        expect($sub->fresh()->status)->toBe('pending');
    });

    it('email dikirim ke affiliate saat approve', function () {
        Mail::fake();
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate, ['view_count' => 2000]);
        setClipperSettings(minViews: 1000);

        $this->actingAs($admin)->patch(route('clipper.approve', $sub->id));

        Mail::assertQueued(ClipperStatusMail::class, function ($mail) use ($affiliate) {
            return $mail->event === 'approved'
                && $mail->user->id === $affiliate->user_id;
        });
    });

});

// ─── Admin Reject ─────────────────────────────────────────────────────────────

describe('Admin Reject Clip', function () {

    it('admin bisa reject clip dengan alasan', function () {
        Mail::fake();
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate);

        $this->actingAs($admin)
            ->patch(route('clipper.reject', $sub->id), ['admin_notes' => 'Konten tidak sesuai guidelines.'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $sub->refresh();
        expect($sub->status)->toBe('rejected');
        expect($sub->admin_notes)->toBe('Konten tidak sesuai guidelines.');
    });

    it('reject wajib mengisi alasan', function () {
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate);

        $this->actingAs($admin)
            ->patch(route('clipper.reject', $sub->id), ['admin_notes' => ''])
            ->assertSessionHasErrors('admin_notes');

        expect($sub->fresh()->status)->toBe('pending');
    });

    it('email dikirim ke affiliate saat reject', function () {
        Mail::fake();
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate);

        $this->actingAs($admin)
            ->patch(route('clipper.reject', $sub->id), ['admin_notes' => 'Tidak memenuhi syarat.']);

        Mail::assertQueued(ClipperStatusMail::class, function ($mail) use ($affiliate) {
            return $mail->event === 'rejected'
                && $mail->user->id === $affiliate->user_id;
        });
    });

});

// ─── Admin Flag ───────────────────────────────────────────────────────────────

describe('Admin Flag Clip', function () {

    it('admin bisa menandai submission pending', function () {
        Mail::fake();
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate, ['status' => 'pending']);

        $this->actingAs($admin)
            ->patch(route('clipper.flag', $sub->id), ['admin_notes' => 'Terdeteksi view bot.'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        expect($sub->fresh()->status)->toBe('flagged');
    });

    it('admin bisa menandai submission approved', function () {
        Mail::fake();
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate, ['status' => 'approved', 'payment_amount' => 10000]);

        $this->actingAs($admin)
            ->patch(route('clipper.flag', $sub->id), ['admin_notes' => 'Perlu investigasi lebih lanjut.'])
            ->assertRedirect();

        expect($sub->fresh()->status)->toBe('flagged');
    });

    it('tidak bisa menandai submission yang sudah rejected', function () {
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate, ['status' => 'rejected']);

        $this->actingAs($admin)
            ->patch(route('clipper.flag', $sub->id), ['admin_notes' => 'Alasan.'])
            ->assertStatus(422);
    });

    it('flag wajib mengisi alasan', function () {
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate);

        $this->actingAs($admin)
            ->patch(route('clipper.flag', $sub->id), ['admin_notes' => ''])
            ->assertSessionHasErrors('admin_notes');
    });

    it('email dikirim saat flag', function () {
        Mail::fake();
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate);

        $this->actingAs($admin)
            ->patch(route('clipper.flag', $sub->id), ['admin_notes' => 'Terdeteksi view bot.']);

        Mail::assertQueued(ClipperStatusMail::class, function ($mail) use ($affiliate) {
            return $mail->event === 'flagged'
                && $mail->user->id === $affiliate->user_id;
        });
    });

});

// ─── Mark Paid ────────────────────────────────────────────────────────────────

describe('Mark Paid Clip', function () {

    it('admin bisa mark paid submission yang approved', function () {
        Mail::fake();
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate, ['status' => 'approved', 'payment_amount' => 25_000]);

        $this->actingAs($admin)
            ->patch(route('clipper.mark-paid', $sub->id))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        expect($sub->fresh()->payment_status)->toBe('paid');
    });

    it('tidak bisa mark paid jika status bukan approved', function () {
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate, ['status' => 'pending']);

        $this->actingAs($admin)
            ->patch(route('clipper.mark-paid', $sub->id))
            ->assertStatus(422);

        expect($sub->fresh()->payment_status)->toBe('unpaid');
    });

    it('email dikirim saat mark paid', function () {
        Mail::fake();
        $admin = makeAdmin();
        [, $affiliate] = makeClipperUser();
        $sub = makeClipperSubmission($affiliate, ['status' => 'approved', 'payment_amount' => 25_000]);

        $this->actingAs($admin)->patch(route('clipper.mark-paid', $sub->id));

        Mail::assertQueued(ClipperStatusMail::class, function ($mail) use ($affiliate) {
            return $mail->event === 'paid'
                && $mail->user->id === $affiliate->user_id;
        });
    });

});
