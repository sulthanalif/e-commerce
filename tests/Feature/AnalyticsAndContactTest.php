<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Mail\ContactMessageMail;
use App\Models\BlogPost;
use App\Models\StoreSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    config(['services.turnstile.secret_key' => null]);
    $this->withoutMiddleware(Illuminate\Routing\Middleware\ThrottleRequests::class);
    // Pengaturan di-cache statis per proses, jadi harus dikosongkan antar tes.
    (new ReflectionProperty(HandleInertiaRequests::class, 'cachedSettings'))->setValue(null, null);
    Mail::fake();
});

$message = fn (array $extra = []) => $extra + [
    'name' => 'Budi', 'phone' => '08123456789', 'email' => 'budi@example.com',
    'subject' => 'Tanya VGA', 'message' => 'Stok ada?', 'topic' => 'Produk',
    'consent' => true, '_hp' => '', '_elapsed' => 5000,
];

$admin = function () {
    test()->seed(RolePermissionSeeder::class);

    return User::factory()->create()->assignRole('superadmin');
};

test('gtm id is null until configured, then shared with public pages', function () {
    StoreSetting::set('gtm_container_id', '');
    $this->get(route('contact'))->assertInertia(fn ($p) => $p->where('gtmId', null));

    StoreSetting::set('gtm_container_id', 'GTM-ABC1234');
    (new ReflectionProperty(HandleInertiaRequests::class, 'cachedSettings'))->setValue(null, null);
    $this->get(route('contact'))->assertInertia(fn ($p) => $p->where('gtmId', 'GTM-ABC1234'));
});

test('admin saves a valid gtm id and a ga4 id is rejected', function () use ($admin) {
    $this->actingAs($admin());
    $save = fn ($data) => $this->put(route('admin-settings.profile.update'), ['store_name' => 'Toko'] + $data);

    $save(['gtm_container_id' => 'G-ABC1234567'])->assertSessionHasErrors('gtm_container_id');
    $save(['gtm_container_id' => 'GTM-ABC1234'])->assertSessionHasNoErrors();
    expect(StoreSetting::get('gtm_container_id'))->toBe('GTM-ABC1234');

    $save([]);
    expect(StoreSetting::get('gtm_container_id'))->toBe('GTM-ABC1234');
});

test('contact message goes to the configured email', function () use ($message) {
    StoreSetting::set('store_email', 'toko@example.com');
    StoreSetting::set('contact_form_email', 'cs@example.com');

    $this->post(route('contact.send'), $message())->assertSessionHasNoErrors();

    Mail::assertQueued(ContactMessageMail::class, function ($mail) {
        $mail->assertSeeInHtml('Stok ada?');

        return $mail->hasTo('cs@example.com') && $mail->hasReplyTo('budi@example.com');
    });
});

test('contact message falls back to store email and fails honestly without any', function () use ($message) {
    StoreSetting::set('contact_form_email', '');
    StoreSetting::set('store_email', 'toko@example.com');
    $this->post(route('contact.send'), $message())->assertSessionHasNoErrors();
    Mail::assertQueued(ContactMessageMail::class, fn ($mail) => $mail->hasTo('toko@example.com'));

    StoreSetting::set('store_email', '');
    $this->post(route('contact.send'), $message())->assertSessionHasErrors('form');
    Mail::assertQueuedCount(1);
});

test('contact form rejects bots and incomplete input', function () use ($message) {
    StoreSetting::set('contact_form_email', 'cs@example.com');

    $this->post(route('contact.send'), $message(['_hp' => 'spam']))->assertSessionHasErrors('captcha');
    $this->post(route('contact.send'), $message(['_elapsed' => 10]))->assertSessionHasErrors('captcha');
    $this->post(route('contact.send'), $message(['consent' => false, 'email' => 'x']))->assertSessionHasErrors(['consent', 'email']);
    Mail::assertNothingQueued();
});

test('recipient email is editable in the contact cms and never exposed publicly', function () use ($admin) {
    $this->actingAs($admin())->put(route('landingpage.contact.update'), [
        'hero_title' => 'Kontak', 'info_title' => 'Info', 'form_title' => 'Form',
        'contact_form_email' => 'rahasia-cs@example.com',
    ])->assertSessionHasNoErrors();

    expect(StoreSetting::get('contact_form_email'))->toBe('rahasia-cs@example.com');
    $this->get(route('landingpage.contact.index'))->assertInertia(fn ($p) => $p->where('formEmail', 'rahasia-cs@example.com'));
    $this->get(route('contact'))->assertDontSee('rahasia-cs@example.com');
});

test('campaign name is saved on articles and reaches the public page', function () use ($admin) {
    $this->actingAs($admin())->post(route('blogs.posts.store'), [
        'title' => 'Artikel Campaign', 'content' => '<p>Isi</p>', 'status' => 'published', 'campaign_name' => 'promo-januari',
    ])->assertSessionHasNoErrors();

    $post = BlogPost::where('title', 'Artikel Campaign')->firstOrFail();
    $this->travel(1)->minutes();
    $this->get(route('blog.detail', $post->slug))->assertInertia(fn ($p) => $p->where('post.campaign_name', 'promo-januari'));
});
