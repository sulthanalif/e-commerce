<?php

namespace Database\Seeders;

use App\Models\Header;
use Illuminate\Database\Seeder;

class NavbarSeeder extends Seeder
{
    public function run(): void
    {
        $navbar = [
            [
                'title'    => 'Gaming PC',
                'link'     => '/shop?cat=gaming',
                'is_sale'  => false,
                'sections' => [
                    [
                        'label' => 'Komponen Gaming',
                        'cols'  => 3,
                        'items' => [
                            ['icon' => 'fa-solid fa-microchip',  'title' => 'Graphics Card',    'desc' => 'NVIDIA GeForce & AMD Radeon',  'link' => '/shop?cat=gpu'],
                            ['icon' => 'fa-solid fa-cpu',         'title' => 'Processor',         'desc' => 'AMD Ryzen & Intel Core',       'link' => '/shop?cat=cpu'],
                            ['icon' => 'fa-solid fa-memory',      'title' => 'RAM DDR4 & DDR5',   'desc' => 'G.Skill, Corsair, Kingston',   'link' => '/shop?cat=ram'],
                            ['icon' => 'fa-solid fa-hard-drive',  'title' => 'Storage',            'desc' => 'SSD NVMe & HDD Internal',      'link' => '/shop?cat=storage'],
                            ['icon' => 'fa-solid fa-server',      'title' => 'Motherboard',        'desc' => 'AM5, LGA1700 — LGA1851',       'link' => '/shop?cat=motherboard'],
                            ['icon' => 'fa-solid fa-wind',        'title' => 'CPU Cooler',         'desc' => 'Air & AIO Liquid Cooling',     'link' => '/shop?cat=cooling'],
                        ],
                    ],
                    [
                        'label' => 'Aksesoris Gaming',
                        'cols'  => 3,
                        'items' => [
                            ['icon' => 'fa-solid fa-plug',    'title' => 'Power Supply', 'desc' => '80+ Bronze hingga Platinum', 'link' => '/shop?cat=psu'],
                            ['icon' => 'fa-solid fa-box',     'title' => 'PC Case',      'desc' => 'ATX, mATX, ITX',             'link' => '/shop?cat=case'],
                            ['icon' => 'fa-solid fa-display', 'title' => 'Monitor',      'desc' => '144Hz, 240Hz, 4K Gaming',    'link' => '/shop?cat=monitor'],
                        ],
                    ],
                ],
            ],
            [
                'title'    => 'Pre-Built PC',
                'link'     => '/shop?cat=prebuilt',
                'is_sale'  => false,
                'sections' => [
                    [
                        'label' => '',
                        'cols'  => 2,
                        'items' => [
                            ['icon' => 'fa-solid fa-gamepad',  'title' => 'Gaming Point (Rakitan)', 'desc' => 'PC rakitan siap pakai',         'link' => '/shop?cat=gaming-pc'],
                            ['icon' => 'fa-solid fa-computer', 'title' => 'PC Fullset + Monitor',   'desc' => 'Paket lengkap siap kerja',      'link' => '/shop?cat=fullset'],
                            ['icon' => 'fa-solid fa-tv',       'title' => 'All-in-One PC',           'desc' => 'Hemat tempat, performa tinggi', 'link' => '/shop?cat=aio'],
                            ['icon' => 'fa-solid fa-cube',     'title' => 'Mini AIO PC',             'desc' => 'Compact & powerful',            'link' => '/shop?cat=mini-aio'],
                        ],
                    ],
                ],
            ],
            [
                'title'    => 'Office & Kerja',
                'link'     => '/shop?cat=office',
                'is_sale'  => false,
                'sections' => [
                    [
                        'label' => '',
                        'cols'  => 2,
                        'items' => [
                            ['icon' => 'fa-solid fa-network-wired', 'title' => 'Networking',        'desc' => 'Router, Switch, Access Point', 'link' => '/shop?cat=networking'],
                            ['icon' => 'fa-solid fa-camera',        'title' => 'CCTV Camera',        'desc' => 'IP Cam, DVR, NVR System',      'link' => '/shop?cat=cctv'],
                            ['icon' => 'fa-solid fa-key',           'title' => 'Software & Lisensi', 'desc' => 'Windows, Office, Antivirus',   'link' => '/shop?cat=software'],
                            ['icon' => 'fa-solid fa-briefcase',     'title' => 'PC Workstation',     'desc' => 'Rendering, CAD, 3D Design',    'link' => '/shop?cat=workstation'],
                        ],
                    ],
                ],
            ],
            [
                'title'    => 'Aksesoris',
                'link'     => '/shop?cat=aksesoris',
                'is_sale'  => false,
                'sections' => [
                    [
                        'label' => '',
                        'cols'  => 2,
                        'items' => [
                            ['icon' => 'fa-solid fa-keyboard',       'title' => 'Keyboard',           'desc' => 'Mechanical & Membrane',   'link' => '/shop?cat=keyboard'],
                            ['icon' => 'fa-solid fa-computer-mouse', 'title' => 'Mouse Gaming',        'desc' => 'Wired & Wireless',         'link' => '/shop?cat=mouse'],
                            ['icon' => 'fa-solid fa-headphones',     'title' => 'Headset & Speaker',   'desc' => 'Gaming & Studio Audio',    'link' => '/shop?cat=headset'],
                            ['icon' => 'fa-solid fa-expand',         'title' => 'Mousepad & Desk Mat', 'desc' => 'Small, Medium, XL, XXL',   'link' => '/shop?cat=mousepad'],
                        ],
                    ],
                ],
            ],
            [
                'title'    => 'Karir',
                'link'     => '/careers',
                'is_sale'  => false,
                'sections' => [],
            ],
            [
                'title'    => 'Blog',
                'link'     => '/blog',
                'is_sale'  => false,
                'sections' => [],
            ],
        ];

        $header = Header::first();

        if ($header) {
            $header->update(['navbar' => $navbar]);
        }
    }
}
