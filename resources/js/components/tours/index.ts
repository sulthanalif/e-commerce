import type { DriveStep } from 'driver.js';

export interface TourStep extends DriveStep {
    _navigateTo?: string;
    _clickBeforeNext?: string;   // selector to auto-click when pressing Next (e.g. to open a sheet)
    _clickDelay?: number;        // ms to wait after click before advancing (default 450)
    _navigateByClick?: string[]; // chain of selectors clicked in sequence, then wait for Inertia navigation finish
    _clickIntervalMs?: number;   // ms between each click in _navigateByClick chain (default 400)
}

export interface TourDefinition {
    id: string;
    title: string;
    description: string;
    icon: string;
    routeName: string;
    category: string;
    permission?: string | string[];
    steps: TourStep[];
}

import { dashboardTour } from './tourDashboard';
import { kategoriTour } from './tourKategori';
import { produkIndexTour } from './tourProdukIndex';
import { produkFormTour } from './tourProdukForm';
import { brandTour } from './tourBrand';
import { pcPackageTour } from './tourPcPackage';
import { pcCompatibilityTour } from './tourPcCompatibility';
import { diskonTour } from './tourDiskon';
import { lpHeaderTour } from './tourLpHeader';
import { lpPartnerBrandTour } from './tourLpPartnerBrand';
import { lpGamingPcTour } from './tourLpGamingPc';
import { lpSearchingCategoryTour } from './tourLpSearchingCategory';
import { lpFeaturedSectionTour } from './tourLpFeaturedSection';
import { lpWhyChooseUsTour } from './tourLpWhyChooseUs';
import { lpTestimonialTour } from './tourLpTestimonial';
import { lpFooterTour } from './tourLpFooter';
import { lpHelpSupportTour } from './tourLpHelpSupport';
import { lpEventsTour } from './tourLpEvents';
import { blogTour } from './tourBlog';
import { blogKategoriTagTour } from './tourBlogKategoriTag';
import { karirKategoriTour } from './tourKarirKategori';
import { karirTour } from './tourKarir';
import { transaksiTour } from './tourTransaksi';
import { voucherTour } from './tourVoucher';
import { laporanTour } from './tourLaporan';
import { manajemenAksesTour } from './tourManajemenAkses';
import { setelanTour } from './tourSetelan';
import { careerSettingTour } from './tourCareerSetting';

export const tours: Record<string, TourDefinition> = {
    dashboard: dashboardTour,
    kategori: kategoriTour,
    produkIndex: produkIndexTour,
    produkForm: produkFormTour,
    brand: brandTour,
    pcPackage: pcPackageTour,
    pcCompatibility: pcCompatibilityTour,
    diskon: diskonTour,
    lpHeader: lpHeaderTour,
    lpPartnerBrand: lpPartnerBrandTour,
    lpGamingPc: lpGamingPcTour,
    lpSearchingCategory: lpSearchingCategoryTour,
    lpFeaturedSection: lpFeaturedSectionTour,
    lpWhyChooseUs: lpWhyChooseUsTour,
    lpTestimonial: lpTestimonialTour,
    lpFooter: lpFooterTour,
    lpHelpSupport: lpHelpSupportTour,
    lpEvents: lpEventsTour,
    blog: blogTour,
    blogKategoriTag: blogKategoriTagTour,
    karirKategori: karirKategoriTour,
    karir: karirTour,
    transaksi: transaksiTour,
    voucher: voucherTour,
    laporan: laporanTour,
    manajemenAkses: manajemenAksesTour,
    setelan: setelanTour,
    careerSetting: careerSettingTour,
};

export const tourList: TourDefinition[] = Object.values(tours);
