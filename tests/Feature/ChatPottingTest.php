<?php

use App\Models\ChatSession;
use App\Models\User;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'chat-page', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'chat-manage', 'guard_name' => 'web']);

    $this->staffA = User::factory()->create(['name' => 'Staff A']);
    $this->staffA->givePermissionTo('chat-page');

    $this->staffB = User::factory()->create(['name' => 'Staff B']);
    $this->staffB->givePermissionTo('chat-page');

    $this->supervisor = User::factory()->create(['name' => 'Supervisor']);
    $this->supervisor->givePermissionTo(['chat-page', 'chat-manage']);

    $this->customer = User::factory()->create(['name' => 'Customer Joko']);
});

test('incoming session is unassigned by default and in unassigned scope', function () {
    $this->actingAs($this->customer)->postJson(route('chat.send'), ['body' => 'Tanya stok PC'])->assertCreated();

    $session = ChatSession::where('user_id', $this->customer->id)->first();
    expect($session->assigned_to)->toBeNull();

    // Staff A melihat di antrean (unassigned)
    $res = $this->actingAs($this->staffA)->getJson('/admin/chat/inbox?scope=unassigned');
    $res->assertOk();
    expect($res->json('sessions.data'))->toHaveCount(1)
        ->and($res->json('sessions.data.0.id'))->toBe($session->id);

    // Di Chat Saya (mine) Staff A masih kosong
    $resMine = $this->actingAs($this->staffA)->getJson('/admin/chat/inbox?scope=mine');
    $resMine->assertOk();
    expect($resMine->json('sessions.data'))->toBeEmpty();
});

test('staff can claim an unassigned chat', function () {
    $this->actingAs($this->customer)->postJson(route('chat.send'), ['body' => 'Tanya stok PC'])->assertCreated();
    $session = ChatSession::where('user_id', $this->customer->id)->first();

    // Staff A klaim chat
    $claimRes = $this->actingAs($this->staffA)->postJson(route('admin-chat.claim', $session->id));
    $claimRes->assertOk()->assertJsonPath('session.assigned_to', $this->staffA->id);

    expect($session->refresh()->assigned_to)->toBe($this->staffA->id);

    // Sekarang muncul di Chat Saya milik Staff A
    $resMine = $this->actingAs($this->staffA)->getJson('/admin/chat/inbox?scope=mine');
    expect($resMine->json('sessions.data'))->toHaveCount(1);

    // Dan tidak lagi muncul di Chat Saya milik Staff B
    $resStaffB = $this->actingAs($this->staffB)->getJson('/admin/chat/inbox?scope=mine');
    expect($resStaffB->json('sessions.data'))->toBeEmpty();
});

test('staff B cannot access or reply to chat assigned to staff A without manage permission', function () {
    $this->actingAs($this->customer)->postJson(route('chat.send'), ['body' => 'Tanya stok PC'])->assertCreated();
    $session = ChatSession::where('user_id', $this->customer->id)->first();

    // Staff A klaim
    $this->actingAs($this->staffA)->postJson(route('admin-chat.claim', $session->id))->assertOk();

    // Staff B mencoba membuka chat Staff A -> 403 Forbidden
    $this->actingAs($this->staffB)->getJson(route('admin-chat.show', $session->id))->assertForbidden();

    // Staff B mencoba membalas chat Staff A -> 422
    $this->actingAs($this->staffB)->postJson(route('admin-chat.send', $session->id), [
        'body' => 'Halo dari Staff B',
    ])->assertStatus(422);
});

test('supervisor can view any chat and reassign to another staff', function () {
    $this->actingAs($this->customer)->postJson(route('chat.send'), ['body' => 'Tanya stok PC'])->assertCreated();
    $session = ChatSession::where('user_id', $this->customer->id)->first();

    // Staff A klaim
    $this->actingAs($this->staffA)->postJson(route('admin-chat.claim', $session->id))->assertOk();

    // Supervisor bisa melihat chat
    $this->actingAs($this->supervisor)->getJson(route('admin-chat.show', $session->id))->assertOk();

    // Supervisor mengalihkan ke Staff B
    $this->actingAs($this->supervisor)->postJson(route('admin-chat.assign', $session->id), [
        'staff_id' => $this->staffB->id,
    ])->assertOk()->assertJsonPath('session.assigned_to', $this->staffB->id);

    expect($session->refresh()->assigned_to)->toBe($this->staffB->id);

    // Sekarang Staff B bisa membuka chat
    $this->actingAs($this->staffB)->getJson(route('admin-chat.show', $session->id))->assertOk();
});

test('staff can release chat back to unassigned queue', function () {
    $this->actingAs($this->customer)->postJson(route('chat.send'), ['body' => 'Tanya stok PC'])->assertCreated();
    $session = ChatSession::where('user_id', $this->customer->id)->first();

    $this->actingAs($this->staffA)->postJson(route('admin-chat.claim', $session->id))->assertOk();
    expect($session->refresh()->assigned_to)->toBe($this->staffA->id);

    // Lepas chat
    $this->actingAs($this->staffA)->postJson(route('admin-chat.release', $session->id))->assertOk();
    expect($session->refresh()->assigned_to)->toBeNull();

    // Muncul kembali di antrean
    $res = $this->actingAs($this->staffB)->getJson('/admin/chat/inbox?scope=unassigned');
    expect($res->json('sessions.data'))->toHaveCount(1);
});
