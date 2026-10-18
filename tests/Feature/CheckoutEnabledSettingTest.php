<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CheckoutEnabledSettingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_checkout_is_disabled_by_default(): void
    {
        StoreSetting::set('checkout_enabled', '0');

        $response = $this->get(route('checkout'));

        $response->assertRedirect(route('cart'));
        $response->assertSessionHas('error');
    }

    public function test_post_checkout_is_blocked_when_disabled(): void
    {
        StoreSetting::set('checkout_enabled', '0');

        $jsonResponse = $this->postJson(route('checkout.store'), [
            'cart_items' => [['sku_id' => 'dummy', 'qty' => 1]],
        ]);
        $jsonResponse->assertStatus(403);
    }

    public function test_admin_can_toggle_checkout_enabled_setting(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('superadmin');

        $this->actingAs($admin)
            ->put(route('admin-settings.profile.update'), [
                'store_name'       => 'Toko Jaya',
                'checkout_enabled' => true,
            ])
            ->assertRedirect();

        $this->assertEquals('1', StoreSetting::get('checkout_enabled'));

        // When enabled, guest or user can access /checkout
        $response = $this->get(route('checkout'));
        $response->assertOk();
    }

    public function test_admin_can_view_store_profile_page_even_when_settings_are_empty(): void
    {
        StoreSetting::query()->delete();

        $admin = User::factory()->create();
        $admin->assignRole('superadmin');

        $response = $this->actingAs($admin)->get(route('admin-settings.profile.index'));
        $response->assertOk();
    }
}
