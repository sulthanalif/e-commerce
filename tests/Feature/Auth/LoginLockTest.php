<?php

use App\Actions\Fortify\EnsureLoginNotLocked;
use App\Models\IpBlacklist;
use App\Models\User;
use Illuminate\Routing\Middleware\ThrottleRequests;

beforeEach(fn () => $this->withoutMiddleware(ThrottleRequests::class));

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

test('many failures across emails lock the login form for that IP, site stays open', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    foreach (range(1, EnsureLoginNotLocked::IP_MAX) as $i) {
        failLogin($this, "tebak{$i}@contoh.test", 1);
    }

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->get('/')->assertOk();
});
