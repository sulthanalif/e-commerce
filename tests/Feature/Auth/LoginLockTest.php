<?php

use App\Actions\Fortify\EnsureLoginNotLocked;
use App\Http\Middleware\TokenBucketThrottle;
use App\Models\IpBlacklist;
use App\Models\User;
use Illuminate\Routing\Middleware\ThrottleRequests;

// Batas 5/menit Fortify dimatikan supaya yang diuji hanya kunci gagal-login.
beforeEach(fn () => $this->withoutMiddleware([ThrottleRequests::class, TokenBucketThrottle::class]));

function failLogin($test, string $email, int $times): void
{
    for ($i = 0; $i < $times; $i++) {
        $test->post(route('login.store'), ['email' => $email, 'password' => 'salah']);
    }
}

test('repeated failures lock only that account on that IP, not the office or the site', function () {
    $lupa = User::factory()->withoutTwoFactor()->create();
    $rekan = User::factory()->withoutTwoFactor()->create();

    failLogin($this, $lupa->email, EnsureLoginNotLocked::ACCOUNT_MAX);

    // Password benar pun ditolak selama terkunci.
    $this->post(route('login.store'), ['email' => $lupa->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    expect(IpBlacklist::count())->toBe(0);
    $this->get('/')->assertOk();

    // Rekan sekantor (IP sama) tetap bisa login.
    $this->post(route('login.store'), ['email' => $rekan->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($rekan);
});

test('the IP token bucket locks the login form when empty and refills over time', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    foreach (range(1, EnsureLoginNotLocked::IP_BUCKET_SIZE) as $i) {
        failLogin($this, "tebak{$i}@contoh.test", 1);
    }

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->get('/')->assertOk();

    // Satu token terisi lagi setelah IP_REFILL_SECONDS, login boleh dicoba lagi.
    $this->travel(EnsureLoginNotLocked::IP_REFILL_SECONDS + 1)->seconds();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($user);
});
