<?php

use App\Models\StoreSetting;
use App\Models\User;
use Spatie\Permission\Models\Role;

function userWithRole(string $role): User
{
    return tap(User::factory()->create(), fn ($u) => $u->assignRole(Role::firstOrCreate(['name' => $role, 'guard_name' => 'web'])));
}

test('only superadmin can toggle 2FA globally', function () {
    $this->actingAs(userWithRole('admin'))
        ->put(route('authentication.update'), ['two_factor_enabled' => true])
        ->assertSessionHas('error'); // app redirect-back untuk akses ditolak
    expect(StoreSetting::get('two_factor_enabled', '0'))->toBe('0');

    $this->actingAs(userWithRole('superadmin'))
        ->put(route('authentication.update'), ['two_factor_enabled' => true])
        ->assertRedirect();
    expect(StoreSetting::get('two_factor_enabled'))->toBe('1');
});
