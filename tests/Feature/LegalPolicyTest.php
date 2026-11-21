<?php

use App\Models\ActivityLog;
use App\Models\LegalPolicy;
use App\Models\User;
use App\Services\LegalPolicyService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    app(LegalPolicyService::class)->ensureDefaultsExist();

    Permission::firstOrCreate(['name' => 'landingpage-legal-page', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'landingpage-legal-edit', 'guard_name' => 'web']);
});

test('public legal hub opens and renders frontend/Legal component with default policy', function () {
    $response = $this->get('/kebijakan');

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('frontend/Legal')
            ->has('activePolicy')
            ->has('policies', 4)
            ->where('activePolicy.key', 'warranty')
            ->where('activePolicy.last_updated_at', fn ($date) => !str_contains($date, 'T') && !str_contains($date, '000000Z'))
        );
});

test('public legal page can open specific slug', function () {
    $response = $this->get('/kebijakan/kebijakan-retur');

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('frontend/Legal')
            ->where('activePolicy.key', 'return')
            ->where('activePolicy.slug', 'kebijakan-retur')
        );
});

test('legacy direct urls redirect to /kebijakan/{slug}', function () {
    $this->get('/kebijakan-garansi')->assertRedirect(route('legal.show', 'kebijakan-garansi'));
    $this->get('/kebijakan-retur')->assertRedirect(route('legal.show', 'kebijakan-retur'));
    $this->get('/kebijakan-privasi')->assertRedirect(route('legal.show', 'kebijakan-privasi'));
    $this->get('/syarat-ketentuan')->assertRedirect(route('legal.show', 'syarat-ketentuan'));
});

test('admin can view legal policies cms page', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(['landingpage-legal-page']);

    $response = $this->actingAs($admin)->get(route('landingpage.legal.index'));

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('landingpage/Legal')
            ->has('policies', 4)
        );
});

test('admin can update a legal policy and activity log is recorded', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(['landingpage-legal-page', 'landingpage-legal-edit']);

    $policy = LegalPolicy::where('key', 'warranty')->firstOrFail();

    $payload = [
        'title'            => 'Kebijakan Garansi Toko & Distributor Terpercaya',
        'slug'             => 'kebijakan-garansi-update',
        'summary'          => 'Ringkasan garansi baru',
        'content'          => '<h2>Ketentuan Baru Garansi</h2><p>Isi garansi yang sudah diperbarui oleh admin.</p>',
        'meta_title'       => 'SEO Garansi Baru',
        'meta_description' => 'Meta deskripsi baru',
        'is_active'        => true,
        'last_updated_at'  => '2026-11-21',
    ];

    $response = $this->actingAs($admin)
        ->put(route('landingpage.legal.update', $policy->id), $payload);

    $response->assertRedirect();
    $response->assertSessionHas('success', 'Kebijakan berhasil diperbarui.');

    $policy->refresh();
    expect($policy->title)->toBe('Kebijakan Garansi Toko & Distributor Terpercaya')
        ->and($policy->slug)->toBe('kebijakan-garansi-update')
        ->and($policy->summary)->toBe('Ringkasan garansi baru');

    $log = ActivityLog::where('subject_type', LegalPolicy::class)
        ->where('subject_id', $policy->id)
        ->latest()
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->action)->toBe('update')
        ->and($log->module)->toBe('landingpage');
});
