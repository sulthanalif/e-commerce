<?php

use App\Models\User;
use App\Models\StoreSetting;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('superadmin');
});

test('admin can save multi whatsapp contacts and widget headers in store profile', function () {
    $contacts = [
        [
            'id' => 'wa-1',
            'name' => 'CS Garansi & Retur',
            'number' => '081280097479',
            'role_desc' => 'Bantuan klaim garansi produk',
            'hours' => 'Senin - Sabtu: 09:00 - 18:00',
            'is_active' => true,
        ],
        [
            'id' => 'wa-2',
            'name' => 'Konsultasi PC Gaming',
            'number' => '081299998888',
            'role_desc' => 'Simulasi rakit PC budget & spesifikasi',
            'hours' => 'Setiap Hari: 09:00 - 21:00',
            'is_active' => true,
        ],
    ];

    $response = $this->actingAs($this->admin)->put(route('admin-settings.profile.update'), [
        'store_name' => 'Jaya PC Jakarta',
        'whatsapp_number' => '081280097479',
        'whatsapp_widget_title' => 'Butuh Bantuan CS?',
        'whatsapp_widget_subtitle' => 'Silakan pilih divisi kami:',
        'whatsapp_contacts' => $contacts,
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    expect(StoreSetting::get('whatsapp_widget_title'))->toBe('Butuh Bantuan CS?');
    expect(StoreSetting::get('whatsapp_widget_subtitle'))->toBe('Silakan pilih divisi kami:');

    $saved = json_decode(StoreSetting::get('whatsapp_contacts'), true);
    expect($saved)->toHaveCount(2);
    expect($saved[0]['name'])->toBe('CS Garansi & Retur');
    expect($saved[1]['name'])->toBe('Konsultasi PC Gaming');
});

test('frontend inertia props share active whatsapp contacts and widget title', function () {
    StoreSetting::set('whatsapp_widget_title', 'Hubungi Kami');
    StoreSetting::set('whatsapp_widget_subtitle', 'Pilih kontak yang sesuai:');
    StoreSetting::set('whatsapp_contacts', json_encode([
        [
            'id' => 'wa-active',
            'name' => 'Layanan Aktif',
            'number' => '081234567890',
            'role_desc' => 'Siap melayani',
            'hours' => '24 Jam',
            'is_active' => true,
        ],
        [
            'id' => 'wa-inactive',
            'name' => 'Layanan Nonaktif',
            'number' => '089876543210',
            'role_desc' => 'Tutup sementara',
            'hours' => 'Tutup',
            'is_active' => false,
        ],
    ]));

    $response = $this->get(route('home'));
    $response->assertOk();

    $page = $response->viewData('page');
    $whatsapp = $page['props']['whatsapp'] ?? [];

    expect($whatsapp['widget_title'])->toBe('Hubungi Kami');
    expect($whatsapp['widget_subtitle'])->toBe('Pilih kontak yang sesuai:');
    expect($whatsapp['contacts'])->toHaveCount(1);
    expect($whatsapp['contacts'][0]['name'])->toBe('Layanan Aktif');
    expect($whatsapp['contacts'][0]['number'])->toBe('6281234567890');
});
