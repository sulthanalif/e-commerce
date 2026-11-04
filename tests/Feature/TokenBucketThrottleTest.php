<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    // 3 token, penuh lagi dalam 1 menit = 1 token tiap 20 detik.
    Route::middleware(['web', 'throttle:3,1'])->get('/_bucket-test', fn () => 'ok')->name('bucket-test');
});

test('throttle buckets are per user, not per IP', function () {
    [$a, $b] = User::factory()->count(2)->create();

    foreach (range(1, 3) as $_) $this->actingAs($a)->get('/_bucket-test')->assertOk();
    $this->actingAs($a)->get('/_bucket-test')->assertStatus(429)->assertHeader('Retry-After');

    // User lain dari IP yang sama tidak kena.
    $this->actingAs($b)->get('/_bucket-test')->assertOk();

    // 1 token terisi lagi setelah 20 detik.
    $this->travel(21)->seconds();
    $this->actingAs($a)->get('/_bucket-test')->assertOk();
    $this->actingAs($a)->get('/_bucket-test')->assertStatus(429);
});

test('guests get a bucket per session', function () {
    $cookie = config('session.cookie');
    $sessionId = $this->get('/_bucket-test')->assertOk()->getCookie($cookie)->getValue();

    // Browser yang sama (cookie session dibawa) menghabiskan embernya.
    foreach (range(1, 2) as $_) $this->withCookie($cookie, $sessionId)->get('/_bucket-test')->assertOk();
    $this->withCookie($cookie, $sessionId)->get('/_bucket-test')->assertStatus(429);

    // Tamu lain (tanpa cookie = session baru) dari IP yang sama tidak kena.
    $this->defaultCookies = [];
    $this->get('/_bucket-test')->assertOk();
});

function drain(string $key, int $capacity): void
{
    foreach (range(1, $capacity) as $_) \App\Support\TokenBucket::take($key, $capacity, 60 / $capacity, force: true);
}

test('cookie-less guests are capped per IP on every route, logged-in users on that IP are not', function () {
    $this->freezeTime(); // ember IP terisi 10 token/detik, jangan biarkan waktu jalan
    drain('global:ip:127.0.0.1', \App\Http\Middleware\GlobalRateLimit::PER_GUEST_IP);

    $this->get('/')->assertStatus(429);
    $this->actingAs(User::factory()->create())->get('/_bucket-test')->assertOk();
});

test('webhooks are throttled per IP since they carry no session', function () {
    $this->freezeTime();
    drain('bucket:webhooks.shipper|ip:127.0.0.1', 120);

    $this->post('/webhooks/shipper', [])->assertStatus(429);
});
