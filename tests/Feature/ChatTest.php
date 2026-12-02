<?php

use App\Models\ChatSession;
use App\Models\StoreSetting;
use App\Models\User;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'chat-page', 'guard_name' => 'web']);
    $this->admin = User::factory()->create(['name' => 'Rina']);
    $this->admin->givePermissionTo('chat-page');
    $this->customer = User::factory()->create(['name' => 'Budi']);
});

function sendAsCustomer(User $user, string $body = 'Halo, stok RTX ada?')
{
    return test()->actingAs($user)->postJson(route('chat.send'), ['body' => $body]);
}

test('first message opens a session, admin reply is unread for the customer', function () {
    $sessionId = sendAsCustomer($this->customer)->assertCreated()->json('session.id');

    expect(ChatSession::find($sessionId))->awaiting_reply->toBeTrue()->admin_unread->toBe(1);

    $this->actingAs($this->admin)->postJson(route('admin-chat.send', $sessionId), ['body' => 'Ada, kak.'])->assertCreated();

    $s = ChatSession::find($sessionId);
    expect($s->awaiting_reply)->toBeFalse()->and($s->user_unread)->toBe(1)->and($s->admin_unread)->toBe(0);
    $this->actingAs($this->customer)->get('/chat/unread')->assertJson(['unread' => 1]);

    // Membuka drawer menandai balasan sudah dibaca.
    $this->getJson(route('chat.state'))->assertJsonCount(2, 'messages');
    $this->getJson(route('chat.unread'))->assertJson(['unread' => 0]);
});

test('poll returns only newer messages and 204 when nothing changed', function () {
    $res = sendAsCustomer($this->customer);
    $sessionId = $res->json('session.id');
    $cursor = $res->json('message.id');
    $v = $res->json('session.version');

    $this->getJson(route('chat.poll', ['session' => $sessionId, 'after' => $cursor, 'v' => $v]))->assertNoContent();

    $this->actingAs($this->admin)->postJson(route('admin-chat.send', $sessionId), ['body' => 'Ada.']);

    $this->actingAs($this->customer)
        ->getJson(route('chat.poll', ['session' => $sessionId, 'after' => $cursor, 'v' => $v]))
        ->assertOk()->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.body', 'Ada.');
});

test('a customer cannot read another customer session', function () {
    $sessionId = sendAsCustomer($this->customer)->json('session.id');
    $other = User::factory()->create();

    $this->actingAs($other)->getJson(route('chat.poll', ['session' => $sessionId]))->assertNotFound();
    $this->actingAs($other)->getJson(route('chat.history', $sessionId))->assertNotFound();
    $this->actingAs($other)->getJson(route('admin-chat.show', $sessionId))->assertForbidden();
});

test('closed session is read-only and the next customer message starts a new one', function () {
    $first = sendAsCustomer($this->customer)->json('session.id');

    $this->actingAs($this->admin)->postJson(route('admin-chat.close', $first))->assertOk()->assertJsonPath('session.closed_by_name', 'Rina');
    $this->postJson(route('admin-chat.send', $first), ['body' => 'Masih di sini?'])->assertStatus(422);

    $second = sendAsCustomer($this->customer, 'Satu lagi')->json('session.id');

    expect($second)->not->toBe($first)
        ->and(ChatSession::where('user_id', $this->customer->id)->where('status', 'open')->count())->toBe(1);
    $this->getJson(route('chat.state'))->assertJsonPath('session.id', $second)->assertJsonPath('history.0.id', $first);
});

test('order refs only attach to the sender own orders', function () {
    $this->actingAs($this->customer)
        ->postJson(route('chat.send'), ['body' => 'Pesanan saya', 'ref' => ['type' => 'order', 'id' => 'INV-BUKAN-MILIK']])
        ->assertCreated()->assertJsonPath('message.ref', null);
});

test('customers cannot send while live chat is off, and it is on by default', function () {
    sendAsCustomer($this->customer)->assertCreated();

    StoreSetting::set('chat_enabled', '0');

    sendAsCustomer($this->customer)->assertStatus(422)->assertJsonPath('message', 'Live chat sedang tidak tersedia. Silakan hubungi kami lewat WhatsApp.');
    expect(ChatSession::where('user_id', $this->customer->id)->first()->messages()->count())->toBe(1);
});

test('notification settings saves the live chat toggle', function () {
    Permission::firstOrCreate(['name' => 'setting-notification', 'guard_name' => 'web']);
    $this->admin->givePermissionTo('setting-notification');

    $this->actingAs($this->admin)
        ->put(route('admin-settings.notification.update'), [
            'chat_enabled'      => false,
            'chat_notif_target' => 'staff_only',
        ]);
    expect(StoreSetting::get('chat_enabled'))->toBe('0');

    $this->put(route('admin-settings.notification.update'), [
        'chat_enabled'      => true,
        'chat_notif_target' => 'staff_only',
    ]);
    expect(StoreSetting::get('chat_enabled'))->toBe('1');
});

test('empty messages are rejected', function () {
    sendAsCustomer($this->customer, '   ')->assertJsonValidationErrors('body');
});

test('closing a session with reason tags it properly', function () {
    Permission::firstOrCreate(['name' => 'chat-block', 'guard_name' => 'web']);
    $this->admin->givePermissionTo('chat-block');

    $first = sendAsCustomer($this->customer)->json('session.id');

    $this->actingAs($this->admin)->postJson(route('admin-chat.close', $first), [
        'reason' => 'trolling',
        'block'  => true,
    ])->assertOk()
        ->assertJsonPath('session.close_reason', 'trolling')
        ->assertJsonPath('session.close_reason_label', 'Iseng / Trolling');

    $session = ChatSession::find($first);
    expect($session->status)->toBe('closed')
        ->and($session->close_reason)->toBe('trolling');

    // Customer diblokir sementara
    sendAsCustomer($this->customer, 'Coba chat lagi')->assertStatus(422);
});

test('closing a session as spam moves it to spam status and blocks customer', function () {
    $first = sendAsCustomer($this->customer)->json('session.id');

    $this->actingAs($this->admin)->postJson(route('admin-chat.close', $first), [
        'reason' => 'spam',
    ])->assertOk()
        ->assertJsonPath('session.status', 'spam')
        ->assertJsonPath('session.close_reason', 'spam')
        ->assertJsonPath('session.close_reason_label', 'Spam / Iklan');

    $session = ChatSession::find($first);
    expect($session->status)->toBe('spam');

    // Customer diblokir sementara
    sendAsCustomer($this->customer, 'Promo produk xyz')->assertStatus(422);
});

test('admin can search active products and reply with product card ref', function () {
    $category = \App\Models\Category::create(['name' => 'GPU', 'slug' => 'gpu-' . uniqid(), 'is_active' => true]);
    $product = \App\Models\Product::create([
        'category_id' => $category->id,
        'name'        => 'RTX 4070 Super 12GB',
        'slug'        => 'rtx-4070-super-' . uniqid(),
        'description' => 'Deskripsi RTX 4070',
        'is_active'   => true,
    ]);
    \App\Models\ProductSku::create([
        'product_id' => $product->id,
        'sku_code'   => 'SKU-4070-' . uniqid(),
        'price'      => 9500000,
        'stock'      => 5,
        'weight'     => 1000,
    ]);

    $this->actingAs($this->admin);

    // Search endpoint
    $this->getJson(route('admin-chat.products', ['q' => '4070']))
        ->assertOk()
        ->assertJsonCount(1, 'products')
        ->assertJsonPath('products.0.name', 'RTX 4070 Super 12GB');

    // Send product card as admin
    $sessionId = sendAsCustomer($this->customer, 'Ada saran VGA?')->json('session.id');

    $res = $this->actingAs($this->admin)->postJson(route('admin-chat.send', $sessionId), [
        'body' => 'Rekomendasi terbaik kami:',
        'ref'  => [
            'type' => 'product',
            'id'   => $product->id,
        ],
    ])->assertCreated();

    expect($res->json('message.ref.title'))->toBe('RTX 4070 Super 12GB')
        ->and($res->json('message.ref.type'))->toBe('product')
        ->and($res->json('message.ref.subtitle'))->toContain('Rp 9.500.000');

    // Customer receives the card via poll/history
    $this->actingAs($this->customer)
        ->getJson(route('chat.poll', ['session' => $sessionId]))
        ->assertOk()
        ->assertJsonPath('messages.1.ref.title', 'RTX 4070 Super 12GB');
});

test('chat messages dispatch ChatMessageSent synchronously across customer, guest, and admin paths', function () {
    \Illuminate\Support\Facades\Event::fake([\App\Events\ChatMessageSent::class]);

    StoreSetting::set('pusher_enabled', '1');
    StoreSetting::set('pusher_app_id', '123456');
    StoreSetting::set('pusher_app_key', 'test-key');
    StoreSetting::set('pusher_app_secret', 'test-secret');
    StoreSetting::set('pusher_app_cluster', 'ap1');

    expect(is_subclass_of(\App\Events\ChatMessageSent::class, \Illuminate\Contracts\Broadcasting\ShouldBroadcastNow::class))->toBeTrue();

    // 1. Customer message
    $sessionId = sendAsCustomer($this->customer, 'Halo dari pelanggan')->assertCreated()->json('session.id');

    // 2. Admin reply
    $this->actingAs($this->admin)->postJson(route('admin-chat.send', $sessionId), ['body' => 'Halo balik'])->assertCreated();

    // 3. Guest start + follow-up message
    $chatService = app(\App\Services\ChatService::class);
    [$firstGuestMsg, $guestToken] = $chatService->startGuest('Sulthan', 'Pesan pertama tamu', null, null, '127.0.0.1');
    $chatService->sendFromGuest($guestToken, 'Pesan kedua tamu', null, '127.0.0.1');

    \Illuminate\Support\Facades\Event::assertDispatchedTimes(\App\Events\ChatMessageSent::class, 4);
});

test('broadcasting auth signs private chat channels dynamically from store settings even when default driver is log', function () {
    config(['broadcasting.default' => 'log']);

    StoreSetting::set('pusher_enabled', '1');
    StoreSetting::set('pusher_app_id', '123456');
    StoreSetting::set('pusher_app_key', 'test-key');
    StoreSetting::set('pusher_app_secret', 'test-secret');
    StoreSetting::set('pusher_app_cluster', 'ap1');

    // Staf dengan permission chat-page diizinkan subscribe ke private-chat.inbox
    $this->actingAs($this->admin)
        ->postJson('/broadcasting/auth', [
            'socket_id'    => '12345.67890',
            'channel_name' => 'private-chat.inbox',
        ])
        ->assertOk()
        ->assertJsonStructure(['auth'])
        ->assertJsonPath('auth', 'test-key:' . hash_hmac('sha256', '12345.67890:private-chat.inbox', 'test-secret'));

    // Pelanggan biasa ditolak subscribe ke private-chat.inbox
    $this->actingAs($this->customer)
        ->postJson('/broadcasting/auth', [
            'socket_id'    => '12345.67890',
            'channel_name' => 'private-chat.inbox',
        ])
        ->assertForbidden();

    // Saat Pusher dimatikan, /broadcasting/auth langsung ditolak (bukan 200 kosong dari LogBroadcaster)
    StoreSetting::set('pusher_enabled', '0');
    $this->actingAs($this->admin)
        ->postJson('/broadcasting/auth', [
            'socket_id'    => '12345.67890',
            'channel_name' => 'private-chat.inbox',
        ])
        ->assertForbidden();
});
