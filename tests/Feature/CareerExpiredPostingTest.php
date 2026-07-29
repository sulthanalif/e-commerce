<?php

namespace Tests\Feature;

use App\Models\JobCategory;
use App\Models\JobPosting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CareerExpiredPostingTest extends TestCase
{
    use RefreshDatabase;

    private function posting(string $title, ?string $expiredAt): JobPosting
    {
        $category = JobCategory::firstOrCreate(
            ['slug' => 'teknisi'],
            ['name' => 'Teknisi', 'is_active' => true],
        );

        return JobPosting::create([
            'job_category_id' => $category->id,
            'title'           => $title,
            'slug'            => str($title)->slug()->value(),
            'employment_type' => 'full-time',
            'location_type'   => 'on-site',
            'description'     => 'Deskripsi',
            'requirements'    => 'Syarat',
            'quota'           => 1,
            'published_at'    => now()->subDay(),
            'expired_at'      => $expiredAt,
            'is_active'       => true,
        ]);
    }

    public function test_lowongan_kedaluwarsa_tetap_tampil_di_daftar_tapi_ditandai(): void
    {
        $this->posting('Teknisi Aktif', now()->addWeek()->toDateTimeString());
        $this->posting('Teknisi Lewat', now()->subWeek()->toDateTimeString());

        $this->get(route('careers.index'))
            ->assertOk()
            ->assertInertia(function ($page) {
                $titles = collect($page->toArray()['props']['postings']['data'])
                    ->pluck('title')->all();

                // dua-duanya tampil, yang kedaluwarsa diurutkan paling bawah
                $this->assertSame(['Teknisi Aktif', 'Teknisi Lewat'], $titles);

                $expired = collect($page->toArray()['props']['postings']['data'])
                    ->firstWhere('title', 'Teknisi Lewat');
                $this->assertTrue($expired['is_expired']);
            });
    }

    public function test_detail_lowongan_kedaluwarsa_tidak_bisa_dibuka(): void
    {
        $posting = $this->posting('Teknisi Lewat', now()->subWeek()->toDateTimeString());

        $this->get(route('careers.show', $posting->slug))->assertNotFound();
    }

    public function test_lamaran_ke_lowongan_kedaluwarsa_ditolak(): void
    {
        $posting = $this->posting('Teknisi Lewat', now()->subWeek()->toDateTimeString());

        $this->post(route('careers.apply', $posting->id), [
            'name'  => 'Budi',
            'email' => 'budi@example.test',
            'phone' => '08123456789',
            'cv'    => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertNotFound();

        $this->assertSame(0, $posting->applications()->count());
    }

    public function test_lowongan_tanpa_tanggal_kedaluwarsa_tetap_bisa_dibuka(): void
    {
        $posting = $this->posting('Teknisi Terbuka', null);

        $this->assertFalse($posting->is_expired);
        $this->get(route('careers.show', $posting->slug))->assertOk();
    }
}
