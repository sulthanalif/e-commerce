<?php

use App\Models\ChatSession;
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

test('empty messages are rejected', function () {
    sendAsCustomer($this->customer, '   ')->assertJsonValidationErrors('body');
});
