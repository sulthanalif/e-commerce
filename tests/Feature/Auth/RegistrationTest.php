<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
    config(['services.turnstile.secret_key' => null]);
    RateLimiter::clear('register:127.0.0.1');
});

// Field yang dikirim BotGuard.vue dari manusia yang mengisi form sekitar 5 detik.
$human = fn (array $extra = []) => [
    'name' => 'Test User',
    'email' => 'test' . uniqid() . '@example.com',
    'password' => 'Password123!',
    'password_confirmation' => 'Password123!',
    '_hp' => '',
    '_elapsed' => 5000,
    ...$extra,
];

test('registration screen can be rendered', function () {
    $this->get(route('register'))->assertStatus(200);
});

test('new users can register', function () use ($human) {
    $this->post(route('register.store'), $human())
        ->assertRedirect(route('verification.notice'));

    $this->assertAuthenticated();
});

test('a filled honeypot is rejected', function () use ($human) {
    $this->post(route('register.store'), $human(['_hp' => 'https://spam.example']))
        ->assertSessionHasErrors('captcha');

    $this->assertGuest();
});

test('a form sent too fast or without the timer is rejected', function () use ($human) {
    $this->post(route('register.store'), $human(['_elapsed' => 800]))->assertSessionHasErrors('captcha');

    $data = $human();
    unset($data['_elapsed']);
    $this->post(route('register.store'), $data)->assertSessionHasErrors('captcha');

    $this->assertGuest();
});

test('one IP can create at most 5 accounts per hour', function () use ($human) {
    foreach (range(1, 5) as $i) {
        $this->post(route('register.store'), $human())->assertSessionHasNoErrors();
        auth()->logout();
    }

    $this->post(route('register.store'), $human())->assertSessionHasErrors('captcha');
    $this->assertGuest();
});

test('turnstile token is verified with cloudflare when a secret is set', function () use ($human) {
    config(['services.turnstile.secret_key' => 'secret']);
    Http::fake([
        'challenges.cloudflare.com/*' => Http::sequence()
            ->push(['success' => false])
            ->push(['success' => true]),
    ]);

    $this->post(route('register.store'), $human())->assertSessionHasErrors('captcha'); // tanpa token
    $this->post(route('register.store'), $human(['cf_turnstile' => 'bad']))->assertSessionHasErrors('captcha');
    $this->assertGuest();

    $this->post(route('register.store'), $human(['cf_turnstile' => 'good']))->assertSessionHasNoErrors();
    $this->assertAuthenticated();
    Http::assertSentCount(2);
});
