<?php

namespace Tests\Feature;

use App\Models\PcBudgetTier;
use App\Models\PcPackage;
use App\Models\PcPackageType;
use App\Models\User;
use Database\Seeders\PcOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PcOptionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string ...$permissions): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $name) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }

        return $user;
    }

    private function editor(): User
    {
        return $this->admin(
            'pc-option-page',
            'pc-option-create',
            'pc-option-edit',
            'pc-option-delete',
        );
    }

    private function seedOptions(): void
    {
        $this->seed(PcOptionSeeder::class);
    }

    public function test_seeder_mengisi_nilai_yang_sama_dengan_hardcode_lama(): void
    {
        $this->seedOptions();

        $this->assertSame(
            ['0-3jt', '3-5jt', '5-10jt', '10-20jt', '20jt+'],
            PcBudgetTier::active()->pluck('key')->all(),
        );
        $this->assertSame(
            ['gaming', 'kreator', 'office', 'workstation', 'bebas'],
            PcPackageType::active()->pluck('key')->all(),
        );

        $mid = PcBudgetTier::where('key', '5-10jt')->firstOrFail();
        $this->assertSame(5_000_000, $mid->min_price);
        $this->assertSame(10_000_000, $mid->max_price);
        // Tier teratas tanpa batas atas.
        $this->assertNull(PcBudgetTier::where('key', '20jt+')->firstOrFail()->max_price);
    }

    public function test_admin_bisa_crud_budget_tier(): void
    {
        $user = $this->editor();

        $this->actingAs($user)
            ->post(route('master.pc-options.tiers.store'), [
                'key'        => '30jt+',
                'title'      => 'Rp 30 Juta+',
                'min_price'  => 30_000_000,
                'max_price'  => null,
                'sort_order' => 9,
                'is_active'  => true,
            ])->assertSessionHasNoErrors();

        $tier = PcBudgetTier::where('key', '30jt+')->firstOrFail();

        $this->actingAs($user)
            ->put(route('master.pc-options.tiers.update', $tier->id), [
                'key'        => '30jt+',
                'title'      => 'Rp 30 Juta ke Atas',
                'min_price'  => 30_000_000,
                'max_price'  => null,
                'sort_order' => 9,
                'is_active'  => false,
            ])->assertSessionHasNoErrors();

        $tier->refresh();
        $this->assertSame('Rp 30 Juta ke Atas', $tier->title);
        $this->assertFalse($tier->is_active);

        $this->actingAs($user)
            ->delete(route('master.pc-options.tiers.destroy', $tier->id))
            ->assertSessionHasNoErrors();

        $this->assertNull(PcBudgetTier::find($tier->id));
    }

    /** `key` tersimpan di pc_packages — mengubahnya akan memutus paket. */
    public function test_key_tidak_bisa_diubah_saat_edit(): void
    {
        $this->seedOptions();
        $tier = PcBudgetTier::where('key', '5-10jt')->firstOrFail();

        $this->actingAs($this->editor())
            ->put(route('master.pc-options.tiers.update', $tier->id), [
                'key'        => 'kunci-baru',
                'title'      => 'Diubah',
                'min_price'  => 5_000_000,
                'max_price'  => 10_000_000,
                'sort_order' => 2,
                'is_active'  => true,
            ])->assertSessionHasNoErrors();

        $tier->refresh();
        $this->assertSame('5-10jt', $tier->key);
        $this->assertSame('Diubah', $tier->title);
    }

    public function test_tier_yang_dipakai_paket_tidak_bisa_dihapus(): void
    {
        $this->seedOptions();
        $tier = PcBudgetTier::where('key', '5-10jt')->firstOrFail();

        PcPackage::create([
            'name'        => 'Paket Uji',
            'type'        => 'gaming',
            'budget_tier' => $tier->key,
            'is_active'   => true,
        ]);

        $this->actingAs($this->editor())
            ->delete(route('master.pc-options.tiers.destroy', $tier->id));

        $this->assertNotNull(PcBudgetTier::find($tier->id));
    }

    public function test_kebutuhan_yang_dipakai_paket_tidak_bisa_dihapus(): void
    {
        $this->seedOptions();
        $type = PcPackageType::where('key', 'gaming')->firstOrFail();

        PcPackage::create([
            'name'        => 'Paket Uji',
            'type'        => $type->key,
            'budget_tier' => '5-10jt',
            'is_active'   => true,
        ]);

        $this->actingAs($this->editor())
            ->delete(route('master.pc-options.types.destroy', $type->id));

        $this->assertNotNull(PcPackageType::find($type->id));
    }

    /** Inti permintaan: mengubah nominal benar-benar mengubah perilaku, bukan cuma label. */
    public function test_classify_mengikuti_batas_yang_diedit(): void
    {
        $this->seedOptions();

        $this->assertSame('5-10jt', PcBudgetTier::classify(7_000_000));

        PcBudgetTier::where('key', '5-10jt')->update(['min_price' => 8_000_000]);
        PcBudgetTier::where('key', '3-5jt')->update(['max_price' => 8_000_000]);

        $this->assertSame('3-5jt', PcBudgetTier::classify(7_000_000));
    }

    public function test_paket_menolak_tier_di_luar_master(): void
    {
        $this->seedOptions();
        PcBudgetTier::where('key', '20jt+')->update(['is_active' => false]);

        $user = $this->admin('pc-package-page', 'pc-package-create');

        $payload = [
            'name'                  => 'Paket Uji',
            'type'                  => 'gaming',
            'budget_tier'           => '20jt+',
            'is_active'             => true,
            'enforce_compatibility' => true,
            'order'                 => 0,
            'items'                 => [],
        ];

        $this->actingAs($user)
            ->post(route('master.pc-packages.store'), $payload)
            ->assertSessionHasErrors('budget_tier');

        $this->actingAs($user)
            ->post(route('master.pc-packages.store'), array_merge($payload, [
                'budget_tier' => 'tier-karangan',
            ]))
            ->assertSessionHasErrors('budget_tier');
    }

    public function test_halaman_rakit_pc_menerima_master(): void
    {
        $this->seedOptions();

        $this->get(route('pc-builder'))
            ->assertOk()
            ->assertInertia(function ($page) {
                $props = $page->toArray()['props'];

                $this->assertSame(
                    ['0-3jt', '3-5jt', '5-10jt', '10-20jt', '20jt+'],
                    collect($props['budgetTiers'])->pluck('key')->all(),
                );
                $this->assertCount(5, $props['packageTypes']);
            });
    }
}
