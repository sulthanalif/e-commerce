import type { TourDefinition } from './index';

export const careerSettingTour: TourDefinition = {
    id: 'careerSetting',
    title: 'Setelan Karir',
    description:
        'Konfigurasi email HRD untuk menerima notifikasi otomatis setiap kali ada lamaran kerja masuk.',
    icon: 'Briefcase',
    routeName: 'admin-settings.career.index',
    category: 'setelan',
    permission: 'career-setting-page',
    steps: [
        {
            element: '[data-tour="career-setting-card"]',
            popover: {
                title: 'Setelan Karir',
                description:
                    'Halaman ini mengatur <b>email notifikasi HRD</b>. Setiap kali ada pelamar yang mengirim lamaran melalui website, sistem akan mengirim email pemberitahuan ke alamat yang didaftarkan di sini.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="career-setting-email"]',
            popover: {
                title: 'Email HRD',
                description:
                    'Masukkan <b>alamat email HRD</b> atau tim rekrutmen yang bertanggung jawab menangani lamaran. Bisa berupa email personal maupun email grup (misalnya <code>hrd@perusahaan.com</code>). <b>Kosongkan</b> jika tidak ingin menerima notifikasi email.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="career-setting-save"]',
            popover: {
                title: 'Simpan Perubahan',
                description:
                    'Klik <b>"Simpan"</b> untuk menyimpan alamat email. Setelah disimpan, semua lamaran baru yang masuk akan langsung mengirim notifikasi ke email tersebut secara otomatis.',
                side: 'top',
            },
        },
    ],
};
