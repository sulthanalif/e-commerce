<?php

use App\Models\StoreSetting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

test('two factor challenge redirects to login when not authenticated', function () {
    if (! Features::canManageTwoFactorAuthentication()) {
        $this->markTestSkipped('Two-factor authentication is not enabled.');
    }

    StoreSetting::set('two_factor_enabled', '1');

    $response = $this->get(route('two-factor.login'));

    $response->assertRedirect(route('login'));
});

test('two factor challenge can be rendered', function () {
    if (! Features::canManageTwoFactorAuthentication()) {
        $this->markTestSkipped('Two-factor authentication is not enabled.');
    }

    StoreSetting::set('two_factor_enabled', '1');

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->create();

    $user->forceFill([
        'two_factor_secret' => encrypt('test-secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code1', 'code2'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->get(route('two-factor.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/TwoFactorChallenge')
        );
});
test('customer with 2fa gets the code step in the login drawer', function () {
    StoreSetting::set('two_factor_enabled', '1');
    \Spatie\Permission\Models\Role::findOrCreate('user', 'web');

    $user = User::factory()->create();
    $user->assignRole('user');
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code1', 'code2'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $this->from('/')->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/')->assertSessionHas('two_factor', true);

    $this->assertGuest();

    // Kode salah: kembali ke halaman asal, bukan ke halaman challenge admin.
    $this->from('/')->post(route('two-factor.login.store'), ['code' => '000000'])
        ->assertRedirect('/')
        ->assertSessionHasErrors('code');

    // Kode pemulihan benar: login, diarahkan ke home.
    $this->from('/')->post(route('two-factor.login.store'), ['recovery_code' => 'code1']);
    $this->assertAuthenticatedAs($user);
});
