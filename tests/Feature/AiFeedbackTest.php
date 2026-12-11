<?php

namespace Tests\Feature;

use App\Models\AiFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AiFeedbackTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $u = User::factory()->create();
        $u->assignRole('admin');
        return $u;
    }

    public function test_rating_is_saved_and_can_be_changed_only_by_its_owner(): void
    {
        $a = $this->admin();
        $payload = ['rating' => 'down', 'question' => 'gimana naikin orderan?', 'answer' => 'Daftar Produk (20 hasil)'];

        $id = $this->actingAs($a)->postJson(route('ai.feedback'), $payload)->assertOk()->json('id');
        $this->actingAs($a)->postJson(route('ai.feedback'), ['id' => $id, 'rating' => 'up'] + $payload)->assertOk();
        $this->assertSame('up', AiFeedback::find($id)->rating);
        $this->assertSame(1, AiFeedback::where('user_id', $a->id)->count());

        // admin lain memakai ID yang sama → dibuat baris baru, punya admin pertama tidak berubah
        $this->actingAs($this->admin())->postJson(route('ai.feedback'), ['id' => $id] + $payload)->assertOk();
        $this->assertSame('up', AiFeedback::find($id)->rating);

        $this->actingAs($a)->postJson(route('ai.feedback'), ['rating' => 'meh'] + $payload)->assertStatus(422);
    }

    public function test_settings_page_lists_thumbs_down(): void
    {
        Permission::firstOrCreate(['name' => 'chat-ai-setting', 'guard_name' => 'web']);
        $a = $this->admin();
        $a->givePermissionTo('chat-ai-setting');
        AiFeedback::create(['user_id' => $a->id, 'rating' => 'down', 'question' => 'Pertanyaan gagal uji', 'answer' => 'x']);

        $this->actingAs($a)->get(route('admin-settings.chat-ai.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('feedback.recentDown.0.question', 'Pertanyaan gagal uji')
                ->etc());
    }
}
