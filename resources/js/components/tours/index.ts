import type { DriveStep } from 'driver.js';

export interface TourStep extends DriveStep {
    _navigateTo?: string;
    _clickBeforeNext?: string; // selector to auto-click when pressing Next (e.g. to open a sheet)
    _clickDelay?: number; // ms to wait after click before advancing (default 450)
    _navigateByClick?: string[]; // chain of selectors clicked in sequence, then wait for Inertia navigation finish
    _clickIntervalMs?: number; // ms between each click in _navigateByClick chain (default 400)
    _scrollIntoView?: boolean; // instantly scroll element into view before overlay is positioned (for nested scroll containers)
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

import { activityLogTour } from './tourActivityLog';
import {
    affiliateSettingsTour,
    affiliateTour,
    lpAffiliateTour,
} from './tourAffiliate';
import { blogTour } from './tourBlog';
import { blogKategoriTagTour } from './tourBlogKategoriTag';
import { brandTour } from './tourBrand';
import { careerSettingTour } from './tourCareerSetting';
import { dashboardTour } from './tourDashboard';
import { dashboardSalesTour } from './tourDashboardSales';
import { diskonTour } from './tourDiskon';
import { ipBlacklistTour } from './tourIpBlacklist';
import { karirTour } from './tourKarir';
import { karirKategoriTour } from './tourKarirKategori';
import { kategoriTour } from './tourKategori';
import { laporanTour } from './tourLaporan';
import { loginScheduleTour } from './tourLoginSchedule';
import { lpEventsTour } from './tourLpEvents';
import { lpFeaturedSectionTour } from './tourLpFeaturedSection';
import { lpFooterTour } from './tourLpFooter';
import { lpGamingPcTour } from './tourLpGamingPc';
import { lpHeaderTour } from './tourLpHeader';
import { lpHelpSupportTour } from './tourLpHelpSupport';
import { lpPartnerBrandTour } from './tourLpPartnerBrand';
import { lpSearchingCategoryTour } from './tourLpSearchingCategory';
import { lpTestimonialTour } from './tourLpTestimonial';
import { lpWhyChooseUsTour } from './tourLpWhyChooseUs';
import { pcBuilderCategoryTour } from './tourPcBuilderCategory';
import { pcCompatibilityTour } from './tourPcCompatibility';
import { pcOptionTour } from './tourPcOption';
import { pcPackageTour } from './tourPcPackage';
import { permissionsTour } from './tourPermissions';
import { pesananManualTour } from './tourPesananManual';
import { produkFormTour } from './tourProdukForm';
import { produkIndexTour } from './tourProdukIndex';
import { reviewsTour } from './tourReviews';
import { rolesTour } from './tourRoles';
import { setelanChatAiTour } from './tourSetelanChatAi';
import { setelanPembayaranTour } from './tourSetelanPembayaran';
import { setelanPengirimanTour } from './tourSetelanPengiriman';
import { setelanProfilTour } from './tourSetelanProfil';
import { transaksiTour } from './tourTransaksi';
import { usersTour } from './tourUsers';
import { voucherTour } from './tourVoucher';

export const tours: Record<string, TourDefinition> = {
    dashboard: dashboardTour,
    dashboardSales: dashboardSalesTour,
    kategori: kategoriTour,
    produkIndex: produkIndexTour,
    produkForm: produkFormTour,
    brand: brandTour,
    pcBuilderCategory: pcBuilderCategoryTour,
    pcOption: pcOptionTour,
    pcPackage: pcPackageTour,
    pcCompatibility: pcCompatibilityTour,
    diskon: diskonTour,
    reviews: reviewsTour,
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
    pesananManual: pesananManualTour,
    voucher: voucherTour,
    laporan: laporanTour,
    users: usersTour,
    roles: rolesTour,
    permissions: permissionsTour,
    activityLog: activityLogTour,
    ipBlacklist: ipBlacklistTour,
    loginSchedule: loginScheduleTour,
    setelanProfil: setelanProfilTour,
    setelanPengiriman: setelanPengirimanTour,
    setelanPembayaran: setelanPembayaranTour,
    setelanChatAi: setelanChatAiTour,
    careerSetting: careerSettingTour,
    affiliate: affiliateTour,
    affiliateSettings: affiliateSettingsTour,
    lpAffiliate: lpAffiliateTour,
};

export const tourList: TourDefinition[] = Object.values(tours);
