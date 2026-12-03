<?php

use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    config(['services.turnstile.secret_key' => null]);
    ChatSession::withTrashed()->forceDelete();
    Permission::firstOrCreate(['name' => 'chat-page', 'guard_name' => 'web']);
    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('chat-page');
});

function startGuest(array $overrides = [])
{
    return test()->postJson(route('chat.guest.start'), $overrides + [
        'name' => 'Budi', 'body' => 'Stok RTX ada?', '_elapsed' => 5000,
    ]);
}

function guestToken($response): string
{
    return $response->getCookie(ChatService::GUEST_COOKIE)->getValue();
}

/** Request JSON di tes Laravel tidak membawa cookie tanpa withCredentials(). */
function asGuest(string $token)
{
    return test()->withCredentials()->withCookie(ChatService::GUEST_COOKIE, $token);
}

test('guest starts a chat with only a name and the token is stored hashed', function () {
    $res = startGuest()->assertCreated();
    $token = guestToken($res);
    $session = ChatSession::findOrFail($res->json('session.id'));

    expect($res->getCookie(ChatService::GUEST_COOKIE)->isHttpOnly())->toBeTrue()
        ->and($session->user_id)->toBeNull()
        ->and($session->guest_token_hash)->toBe(hash('sha256', $token))
        ->and($session->customer_name)->toBe('Budi')
        ->and($session->admin_unread)->toBe(1)
        ->and($res->json('session'))->not->toHaveKey('guest_token_hash');
});

test('bots are rejected before any row is written', function (array $payload) {
    startGuest($payload)->assertStatus(422)->assertJsonValidationErrors('captcha');

    expect(ChatSession::count())->toBe(0);
})->with([
    'honeypot filled' => [['_hp' => 'x']],
    'submitted too fast' => [['_elapsed' => 500]],
]);

test('turnstile is enforced when a secret is set and fails closed', function () {
    config(['services.turnstile.secret_key' => 'secret']);

    startGuest()->assertJsonValidationErrors('captcha');

    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);
    startGuest(['cf_turnstile' => 'bad'])->assertJsonValidationErrors('captcha');

    Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('down'));
    startGuest(['cf_turnstile' => 'any'])->assertJsonValidationErrors('captcha');

    expect(ChatSession::count())->toBe(0);
});

test('turnstile token that cloudflare accepts opens the chat', function () {
    config(['services.turnstile.secret_key' => 'secret']);
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

    startGuest(['cf_turnstile' => 'good'])->assertCreated();
});

test('guest chat is unavailable in production without a turnstile key', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(app(ChatService::class)->guestChatAvailable())->toBeFalse();

    config(['services.turnstile.secret_key' => 'secret']);
    expect(app(ChatService::class)->guestChatAvailable())->toBeTrue();
});

test('links and bad names are rejected', function (array $payload, string $field) {
    startGuest($payload)->assertStatus(422)->assertJsonValidationErrors($field);
})->with([
    [['body' => 'cek https://spam.test'], 'body'],
    [['body' => 'promo di www.spam.test'], 'body'],
    [['body' => 'klik bit.ly/abc'], 'body'],
    [['body' => 'chat wa.me/62812'], 'body'],
    [['body' => str_repeat('a', 1001)], 'body'],
    [['name' => 'spam.com'], 'name'],
    [['name' => '<b>x</b>'], 'name'],
    [['name' => ''], 'name'],
]);

test('ordinary product talk is not mistaken for a link', function () {
    startGuest(['body' => 'RTX 4060 8GB harga 5.500.000 ready? Kirim ke Jakarta.'])->assertCreated();
});

test('a guest only reaches its own session through the cookie', function () {
    $first = startGuest();
    $second = asGuest('token-orang-lain');

    $second->getJson(route('chat.guest.state'))->assertJson(['session' => null, 'messages' => []]);
    $second->getJson(route('chat.guest.poll', ['session' => $first->json('session.id')]))->assertNoContent();
    $second->postJson(route('chat.guest.send'), ['body' => 'Halo'])->assertStatus(422);

    expect(ChatMessage::count())->toBe(1);
});

test('guest and admin can talk both ways and read marks clear', function () {
    $res = startGuest();
    $token = guestToken($res);
    $id = $res->json('session.id');

    $this->actingAs($this->admin)->postJson(route('admin-chat.send', $id), ['body' => 'Ada, kak.'])->assertCreated();
    app('auth')->forgetGuards();

    asGuest($token)->getJson(route('chat.guest.unread'))->assertJson(['unread' => 1]);
    asGuest($token)->getJson(route('chat.guest.state'))->assertJsonCount(2, 'messages');
    asGuest($token)->getJson(route('chat.guest.unread'))->assertJson(['unread' => 0]);

    $sent = asGuest($token)->postJson(route('chat.guest.send'), ['body' => 'Oke makasih'])->assertCreated();
    expect($sent->json('message.sender_name'))->toBe('Budi')
        ->and(ChatMessage::find($sent->json('message.id'))->sender_id)->toBeNull();
});

test('a guest cannot flood a session waiting for a reply', function () {
    $res = startGuest();
    ChatSession::whereKey($res->json('session.id'))->update(['admin_unread' => 10]);

    asGuest(guestToken($res))
        ->postJson(route('chat.guest.send'), ['body' => 'Halo lagi'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('body');
});

test('the hourly cap stops new guest sessions', function () {
    foreach (range(1, 30) as $i) {
        ChatSession::create(['guest_token_hash' => hash('sha256', "t{$i}"), 'customer_name' => 'X', 'status' => 'open']);
    }

    startGuest()->assertStatus(422);
    expect(ChatSession::count())->toBe(30);
});

test('a guest can attach an active product when starting a chat', function () {
    $category = \App\Models\Category::create(['name' => 'GPU', 'slug' => 'gpu-' . uniqid(), 'is_active' => true]);
    $product = \App\Models\Product::create([
        'category_id' => $category->id,
        'name'        => 'RTX 4070 Super',
        'slug'        => 'rtx-4070-super-' . uniqid(),
        'description' => 'GPU gaming',
        'is_active'   => true,
    ]);
    \App\Models\ProductSku::create([
        'product_id' => $product->id,
        'sku_code'   => 'SKU-G-' . uniqid(),
        'price'      => 9500000,
        'stock'      => 3,
        'weight'     => 1000,
    ]);

    $res = startGuest([
        'body' => 'Apakah produk ini ready stok?',
        'ref'  => ['type' => 'product', 'id' => $product->id],
    ])->assertCreated();

    expect($res->json('message.ref.type'))->toBe('product')
        ->and($res->json('message.ref.title'))->toBe('RTX 4070 Super')
        ->and($res->json('message.ref.url'))->toBe('/product/' . $product->id);
});

test('a guest cannot attach an order', function () {
    $owner = User::factory()->create();
    Order::create([
        'order_number' => 'T-GUEST-1', 'user_id' => $owner->id, 'total_product_price' => 1000, 'shipping_cost' => 0,
        'grand_total' => 1000, 'status' => 'completed', 'payment_method' => 'bank_transfer',
    ]);

    $res = startGuest(['ref' => ['type' => 'order', 'id' => 'T-GUEST-1']])->assertCreated();

    expect($res->json('message.ref'))->toBeNull();
});

test('marking spam hides the session and blocks the guest', function () {
    $res = startGuest();
    $token = guestToken($res);
    $id = $res->json('session.id');

    $this->actingAs($this->admin)->postJson(route('admin-chat.spam', $id))->assertNoContent();
    expect(ChatSession::find($id)->status)->toBe('spam');
    $this->getJson(route('admin-chat.inbox', ['status' => 'open']))->assertJsonCount(0, 'sessions.data');
    $this->getJson(route('admin-chat.inbox', ['status' => 'closed']))->assertJsonCount(0, 'sessions.data');
    app('auth')->forgetGuards();

    asGuest($token)->getJson(route('chat.guest.state'))->assertJson(['session' => null]);
    asGuest($token)->postJson(route('chat.guest.send'), ['body' => 'Halo'])->assertStatus(422);

    // Browser baru (tanpa cookie) dari IP yang sama tetap kena blokir.
    $this->defaultCookies = [];
    startGuest(['name' => 'Baru'])->assertStatus(422);

    expect(ChatSession::count())->toBe(1);
});

test('only open guest sessions can be marked spam', function () {
    $customer = User::factory()->create();
    $session = ChatSession::create(['user_id' => $customer->id, 'customer_name' => 'Ani', 'status' => 'open']);

    $this->actingAs($this->admin)->postJson(route('admin-chat.spam', $session->id))->assertStatus(422);
});

test('the guest switch and the main chat switch both turn guest chat off', function (string $key) {
    StoreSetting::set($key, '0');

    startGuest()->assertStatus(422);
    expect(ChatSession::count())->toBe(0);
})->with(['chat_guest_enabled', 'chat_enabled']);

test('a closed guest session needs a new start and keeps the same cookie', function () {
    $res = startGuest();
    $token = guestToken($res);

    $this->actingAs($this->admin)->postJson(route('admin-chat.close', $res->json('session.id')))->assertOk();
    app('auth')->forgetGuards();

    asGuest($token)->postJson(route('chat.guest.send'), ['body' => 'Halo'])->assertStatus(422);

    $again = asGuest($token)->postJson(route('chat.guest.start'), [
        'name' => 'Budi', 'body' => 'Halo lagi', '_elapsed' => 5000,
    ])->assertCreated();

    expect($again->json('session.id'))->not->toBe($res->json('session.id'))
        ->and(guestToken($again))->toBe($token);
});
