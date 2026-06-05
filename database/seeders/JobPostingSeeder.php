<?php

namespace Database\Seeders;

use App\Models\JobCategory;
use App\Models\JobPosting;
use Illuminate\Database\Seeder;

class JobPostingSeeder extends Seeder
{
    public function run(): void
    {
        $cat = fn (string $slug) => JobCategory::where('slug', $slug)->value('id');

        $postings = [
            [
                'job_category_id' => $cat('teknologi-engineering'),
                'title'           => 'Frontend Developer (Vue.js)',
                'slug'            => 'frontend-developer-vuejs',
                'employment_type' => 'full-time',
                'location_type'   => 'hybrid',
                'location'        => 'Jakarta Selatan',
                'description'     => '<p>Kami mencari Frontend Developer berpengalaman untuk membangun antarmuka pengguna yang modern dan performatif menggunakan Vue.js dan TypeScript. Kamu akan berkolaborasi erat dengan tim desain dan backend.</p>',
                'requirements'    => '<ul><li>Pengalaman minimal 2 tahun dengan Vue.js / React</li><li>Menguasai TypeScript dan Tailwind CSS</li><li>Familiar dengan Inertia.js atau SPA patterns</li><li>Memahami konsep RESTful API</li><li>Kemampuan problem solving yang baik</li></ul>',
                'benefits'        => '<ul><li>Gaji kompetitif sesuai pengalaman</li><li>BPJS Kesehatan & Ketenagakerjaan</li><li>Laptop kerja disediakan</li><li>Flexible working hours</li><li>Lingkungan kerja kolaboratif & inovatif</li></ul>',
                'salary_range'    => 'Rp 8jt - Rp 15jt',
                'quota'           => 2,
                'published_at'    => now()->subDays(10),
                'expired_at'      => now()->addDays(20),
                'is_active'       => true,
            ],
            [
                'job_category_id' => $cat('teknologi-engineering'),
                'title'           => 'Backend Developer (Laravel)',
                'slug'            => 'backend-developer-laravel',
                'employment_type' => 'full-time',
                'location_type'   => 'on-site',
                'location'        => 'Jakarta Pusat',
                'description'     => '<p>Bergabunglah sebagai Backend Developer dan bantu kami membangun API yang skalabel untuk platform e-commerce kami. Kamu akan bekerja erat dengan tim frontend dan QA untuk menghadirkan fitur-fitur baru secara cepat dan andal.</p>',
                'requirements'    => '<ul><li>Pengalaman minimal 2 tahun dengan Laravel / PHP 8</li><li>Memahami arsitektur REST API dan keamanan aplikasi</li><li>Familiar dengan MySQL, Redis, dan queue system</li><li>Pengalaman dengan Docker merupakan nilai plus</li><li>Terbiasa bekerja dalam lingkungan Agile</li></ul>',
                'benefits'        => '<ul><li>Gaji kompetitif + bonus performa tahunan</li><li>BPJS Kesehatan & Ketenagakerjaan</li><li>Makan siang disediakan</li><li>Training & sertifikasi ditanggung perusahaan</li></ul>',
                'salary_range'    => 'Rp 10jt - Rp 18jt',
                'quota'           => 1,
                'published_at'    => now()->subDays(7),
                'expired_at'      => now()->addDays(23),
                'is_active'       => true,
            ],
            [
                'job_category_id' => $cat('desain-kreatif'),
                'title'           => 'UI/UX Designer',
                'slug'            => 'ui-ux-designer',
                'employment_type' => 'full-time',
                'location_type'   => 'hybrid',
                'location'        => 'Bandung',
                'description'     => '<p>Kami mencari UI/UX Designer kreatif yang mampu merancang pengalaman pengguna yang intuitif dan menarik. Kamu akan terlibat dari riset pengguna hingga pembuatan prototipe siap implementasi.</p>',
                'requirements'    => '<ul><li>Pengalaman minimal 1 tahun sebagai UI/UX Designer</li><li>Mahir menggunakan Figma atau Adobe XD</li><li>Memahami prinsip desain responsif dan aksesibilitas</li><li>Portofolio desain yang kuat</li><li>Kemampuan komunikasi visual yang baik</li></ul>',
                'benefits'        => '<ul><li>Gaji kompetitif</li><li>BPJS Kesehatan & Ketenagakerjaan</li><li>Akses ke tools desain premium</li><li>Remote work 3 hari per minggu</li></ul>',
                'salary_range'    => 'Rp 6jt - Rp 12jt',
                'quota'           => 1,
                'published_at'    => now()->subDays(5),
                'expired_at'      => now()->addDays(25),
                'is_active'       => true,
            ],
            [
                'job_category_id' => $cat('pemasaran-sales'),
                'title'           => 'Digital Marketing Specialist',
                'slug'            => 'digital-marketing-specialist',
                'employment_type' => 'full-time',
                'location_type'   => 'on-site',
                'location'        => 'Jakarta Barat',
                'description'     => '<p>Kami membuka posisi Digital Marketing Specialist untuk memperkuat kehadiran online brand kami. Kamu akan bertanggung jawab merancang dan mengeksekusi strategi pemasaran digital yang efektif di berbagai platform.</p>',
                'requirements'    => '<ul><li>Pengalaman minimal 2 tahun di bidang digital marketing</li><li>Menguasai Google Ads, Meta Ads, dan SEO</li><li>Familiar dengan tools analitik seperti Google Analytics dan Meta Pixel</li><li>Kemampuan copywriting dan pembuatan konten yang baik</li><li>Berorientasi pada data dan hasil</li></ul>',
                'benefits'        => '<ul><li>Gaji pokok + insentif performa</li><li>BPJS Kesehatan & Ketenagakerjaan</li><li>Budget iklan dikelola sendiri</li><li>Peluang karir yang jelas</li></ul>',
                'salary_range'    => 'Rp 7jt - Rp 12jt',
                'quota'           => 1,
                'published_at'    => now()->subDays(3),
                'expired_at'      => now()->addDays(27),
                'is_active'       => true,
            ],
            [
                'job_category_id' => $cat('operasional-logistik'),
                'title'           => 'Staff Operasional & Gudang',
                'slug'            => 'staff-operasional-gudang',
                'employment_type' => 'full-time',
                'location_type'   => 'on-site',
                'location'        => 'Tangerang',
                'description'     => '<p>Kami membutuhkan Staff Operasional & Gudang yang teliti dan bertanggung jawab untuk mengelola arus barang masuk dan keluar. Posisi ini berperan penting dalam memastikan pengiriman produk ke pelanggan berjalan lancar.</p>',
                'requirements'    => '<ul><li>Pendidikan minimal SMA/SMK sederajat</li><li>Pengalaman di bidang gudang/logistik menjadi nilai plus</li><li>Fisik sehat dan mampu bekerja shift</li><li>Teliti, disiplin, dan bertanggung jawab</li><li>Mampu mengoperasikan komputer dasar</li></ul>',
                'benefits'        => '<ul><li>Gaji UMR + tunjangan kehadiran</li><li>BPJS Kesehatan & Ketenagakerjaan</li><li>Uang makan & transportasi</li><li>Jenjang karir di bidang operasional</li></ul>',
                'salary_range'    => 'Rp 4jt - Rp 6jt',
                'quota'           => 3,
                'published_at'    => now()->subDays(2),
                'expired_at'      => now()->addDays(28),
                'is_active'       => true,
            ],
        ];

        foreach ($postings as $data) {
            JobPosting::firstOrCreate(['slug' => $data['slug']], $data);
        }

        $this->command->info('JobPostingSeeder: ' . count($postings) . ' lowongan seeded.');
    }
}
