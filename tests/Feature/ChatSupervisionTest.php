<?php

use App\Models\ChatSession;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    config(['services.turnstile.secret_key' => null]);
    ChatSession::withTrashed()->forceDelete();
    foreach (['chat-page', 'chat-manage', 'chat-delete', 'chat-restore'] as $p) {
        Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
    }

    $this->staff = User::factory()->create(['name' => 'Sari']);
    $this->staff->givePermissionTo('chat-page');

    $this->boss = User::factory()->create(['name' => 'Pak Bos']);
    $this->boss->givePermissionTo(['chat-page', 'chat-manage', 'chat-delete', 'chat-restore']);

    $this->customer = User::factory()->create(['name' => 'Budi']);
});

function closedSession(User $customer): ChatSession
{
    return ChatSession::create([
        'user_id' => $customer->id, 'customer_name' => $customer->name,
        'status' => ChatSession::STATUS_CLOSED, 'closed_at' => now(),
    ]);
}

function spamSession(string $tokenHash = 'abc', string $ip = '10.0.0.9'): ChatSession
{
    return ChatSession::create([
        'customer_name' => 'Spammer', 'guest_token_hash' => $tokenHash, 'guest_ip' => $ip,
        'status' => ChatSession::STATUS_SPAM, 'closed_at' => now(),
    ]);
}

test('staff without supervision permissions cannot see spam or trash, or act on sessions', function () {
    $closed = closedSession($this->customer);
    $spam = spamSession();

    $this->actingAs($this->staff);
    $this->getJson(route('admin-chat.inbox', ['status' => 'spam']))->assertForbidden();
    $this->getJson(route('admin-chat.inbox', ['status' => 'trashed']))->assertForbidden();
    $this->getJson(route('admin-chat.show', $spam->id))->assertNotFound();

    foreach (['delete', 'restore', 'unspam'] as $action) {
        $this->postJson(route('admin-chat.bulk'), ['action' => $action, 'ids' => [$closed->id]])->assertForbidden();
    }
    expect($closed->fresh()->trashed())->toBeFalse();
});

test('open sessions cannot be deleted', function () {
    $open = ChatSession::create(['user_id' => $this->customer->id, 'customer_name' => 'Budi', 'status' => 'open']);

    $this->actingAs($this->boss)->postJson(route('admin-chat.bulk'), ['action' => 'delete', 'ids' => [$open->id]])
        ->assertOk()->assertJson(['done' => 0, 'skipped' => 1]);
    expect($open->fresh()->trashed())->toBeFalse();
});

test('deleting moves a session to trash and out of the customer history, restoring brings it back', function () {
    $closed = closedSession($this->customer);

    $this->actingAs($this->boss)->postJson(route('admin-chat.bulk'), ['action' => 'delete', 'ids' => [$closed->id]])
        ->assertOk()->assertJson(['done' => 1]);

    expect(ChatSession::withTrashed()->find($closed->id))->trashed()->toBeTrue()->deleted_by->toBe($this->boss->id);
    $this->getJson(route('admin-chat.inbox', ['status' => 'closed']))->assertJsonCount(0, 'sessions.data');
    $this->getJson(route('admin-chat.inbox', ['status' => 'trashed']))
        ->assertJsonCount(1, 'sessions.data')
        ->assertJsonPath('sessions.data.0.deleted_by_name', 'Pak Bos');
    // Atasan masih bisa membaca isinya dari tab Terhapus.
    $this->getJson(route('admin-chat.show', $closed->id))->assertOk()->assertJsonPath('session.deleted_by_name', 'Pak Bos');

    $this->actingAs($this->customer)->getJson(route('chat.history', $closed->id))->assertNotFound();

    $this->actingAs($this->boss)->postJson(route('admin-chat.bulk'), ['action' => 'restore', 'ids' => [$closed->id]])
        ->assertOk()->assertJson(['done' => 1]);
    expect($closed->fresh())->trashed()->toBeFalse()->deleted_by->toBeNull()->status->toBe('closed');
    $this->getJson(route('admin-chat.inbox', ['status' => 'closed']))->assertJsonCount(1, 'sessions.data');
});

test('a deleted spam session is restored as spam', function () {
    $spam = spamSession();

    $this->actingAs($this->boss);
    $this->postJson(route('admin-chat.bulk'), ['action' => 'delete', 'ids' => [$spam->id]])->assertJson(['done' => 1]);
    $this->postJson(route('admin-chat.bulk'), ['action' => 'restore', 'ids' => [$spam->id]])->assertJson(['done' => 1]);

    expect($spam->fresh()->status)->toBe('spam');
    $this->getJson(route('admin-chat.inbox', ['status' => 'spam']))->assertJsonCount(1, 'sessions.data');
});

test('marking not spam closes the session and lifts the guest block', function () {
    $spam = spamSession('tok-hash', '10.0.0.9');
    Cache::put('chat:guest:block:token:tok-hash', true, now()->addDay());
    Cache::put('chat:guest:block:ip:10.0.0.9', true, now()->addDay());

    $this->actingAs($this->boss)->postJson(route('admin-chat.bulk'), ['action' => 'unspam', 'ids' => [$spam->id]])
        ->assertJson(['done' => 1]);

    expect($spam->fresh()->status)->toBe('closed')
        ->and(Cache::has('chat:guest:block:token:tok-hash'))->toBeFalse()
        ->and(Cache::has('chat:guest:block:ip:10.0.0.9'))->toBeFalse();
});

test('the IP block stays while another recent spam session from that IP exists', function () {
    $first = spamSession('hash-1', '10.0.0.7');
    spamSession('hash-2', '10.0.0.7');
    Cache::put('chat:guest:block:ip:10.0.0.7', true, now()->addDay());

    $this->actingAs($this->boss)->postJson(route('admin-chat.bulk'), ['action' => 'unspam', 'ids' => [$first->id]]);

    expect(Cache::has('chat:guest:block:ip:10.0.0.7'))->toBeTrue();
});

test('a guest can chat again after being marked not spam', function () {
    $res = $this->postJson(route('chat.guest.start'), ['name' => 'Budi', 'body' => 'Stok RTX ada?', '_elapsed' => 5000]);
    $token = $res->getCookie(ChatService::GUEST_COOKIE)->getValue();
    $id = $res->json('session.id');

    $this->actingAs($this->boss)->postJson(route('admin-chat.spam', $id))->assertNoContent();
    $this->postJson(route('admin-chat.bulk'), ['action' => 'unspam', 'ids' => [$id]])->assertJson(['done' => 1]);
    app('auth')->forgetGuards();

    $this->withCredentials()->withCookie(ChatService::GUEST_COOKIE, $token)
        ->postJson(route('chat.guest.start'), ['name' => 'Budi', 'body' => 'Halo lagi', '_elapsed' => 5000])
        ->assertCreated();
});

test('bulk delete processes many sessions and skips the ones that do not qualify', function () {
    $a = closedSession($this->customer);
    $b = spamSession();
    $open = ChatSession::create(['user_id' => $this->customer->id, 'customer_name' => 'Budi', 'status' => 'open']);

    $this->actingAs($this->boss)->postJson(route('admin-chat.bulk'), ['action' => 'delete', 'ids' => [$a->id, $b->id, $open->id]])
        ->assertJson(['done' => 2, 'skipped' => 1]);

    expect(ChatSession::onlyTrashed()->count())->toBe(2);
});

test('a role with only chat-delete can delete but not restore', function () {
    $mod = User::factory()->create();
    $mod->givePermissionTo(['chat-page', 'chat-delete']);
    $closed = closedSession($this->customer);

    $this->actingAs($mod)->postJson(route('admin-chat.bulk'), ['action' => 'delete', 'ids' => [$closed->id]])->assertJson(['done' => 1]);
    $this->postJson(route('admin-chat.bulk'), ['action' => 'restore', 'ids' => [$closed->id]])->assertForbidden();
});

test('bulk input is validated', function () {
    $this->actingAs($this->boss);
    $this->postJson(route('admin-chat.bulk'), ['action' => 'delete', 'ids' => []])->assertJsonValidationErrors('ids');
    $this->postJson(route('admin-chat.bulk'), ['action' => 'nuke', 'ids' => [str_repeat('A', 26)]])->assertJsonValidationErrors('action');
});
