import type { DriveStep } from 'driver.js';

export interface TourStep extends DriveStep {
    _navigateTo?: string;
}

export interface TourDefinition {
    id: string;
    title: string;
    description: string;
    icon: string;
    routeName: string;
    permission?: string | string[];
    steps: TourStep[];
}

import { dashboardTour } from './tourDashboard';
import { produkIndexTour } from './tourProdukIndex';
import { produkFormTour } from './tourProdukForm';
import { kategoriTour } from './tourKategori';
import { diskonTour } from './tourDiskon';
import { transaksiTour } from './tourTransaksi';
import { blogTour } from './tourBlog';
import { karirTour } from './tourKarir';
import { laporanTour } from './tourLaporan';
import { manajemenAksesTour } from './tourManajemenAkses';
import { setelanTour } from './tourSetelan';

export const tours: Record<string, TourDefinition> = {
    dashboard: dashboardTour,
    produkIndex: produkIndexTour,
    produkForm: produkFormTour,
    kategori: kategoriTour,
    diskon: diskonTour,
    transaksi: transaksiTour,
    blog: blogTour,
    karir: karirTour,
    laporan: laporanTour,
    manajemenAkses: manajemenAksesTour,
    setelan: setelanTour,
};

export const tourList: TourDefinition[] = Object.values(tours);
