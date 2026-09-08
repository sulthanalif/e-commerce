<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Storage::fake('public');
    $this->user = User::first() ?? User::factory()->create();
    
    // Ensure permission exists
    Permission::firstOrCreate(['name' => 'landingpage-event-page', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'landingpage-event-create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'landingpage-event-edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'landingpage-event-delete', 'guard_name' => 'web']);
    $this->user->givePermissionTo(['landingpage-event-page', 'landingpage-event-create', 'landingpage-event-edit', 'landingpage-event-delete']);
});

it('can create and update an event with 1600px width banner image and remove it', function () {
    $banner = UploadedFile::fake()->image('contoh_banner_event.jpg', 1600, 532);

    $response = $this->actingAs($this->user)->post(route('landingpage.events.store'), [
        'name' => 'Flash Sale Spesial',
        'slug' => 'flash-sale-spesial-' . rand(1000, 9999),
        'type' => 'flash_sale',
        'headline' => 'Super Flash Sale 80%',
        'subheadline' => 'Hanya berlaku hari ini',
        'theme_color' => '#ef4444',
        'is_active' => false,
        'banner_image' => $banner,
    ]);

    $response->assertRedirect(route('landingpage.events.index'));

    $event = Event::where('name', 'Flash Sale Spesial')->latest()->first();
    expect($event)->not->toBeNull();
    expect($event->banner_image)->not->toBeNull();
    Storage::disk('public')->assertExists($event->banner_image);

    // Update with removing banner image
    $response = $this->actingAs($this->user)->put(route('landingpage.events.update', $event->id), [
        'name' => 'Flash Sale Spesial Updated',
        'slug' => $event->slug,
        'type' => 'flash_sale',
        'headline' => 'Super Flash Sale Updated',
        'subheadline' => 'Hanya berlaku hari ini',
        'theme_color' => '#ef4444',
        'is_active' => false,
        'remove_banner_image' => true,
    ]);

    $response->assertRedirect(route('landingpage.events.index'));
    $event->refresh();
    expect($event->name)->toBe('Flash Sale Spesial Updated');
    expect($event->banner_image)->toBeNull();

    // Delete event
    $response = $this->actingAs($this->user)->delete(route('landingpage.events.destroy', $event->id));
    $response->assertRedirect(route('landingpage.events.index'));
    expect(Event::find($event->id))->toBeNull();
});
