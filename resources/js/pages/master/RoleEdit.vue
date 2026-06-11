<script setup lang="ts">
import { reactive, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { toast } from 'vue-sonner';
import { type BreadcrumbItem } from '@/types';
import Spinner from '@/components/ui/spinner/Spinner.vue';
import { ArrowLeft } from 'lucide-vue-next';

interface Permission {
    id: string | number;
    name: string;
}
interface Role {
    id?: string | number;
    name: string;
    permissions: Permission[];
}

const props = defineProps<{
    role?: Role | null;
    permissions: Permission[];
}>();

const isEdit = computed(() => !!props.role?.id);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Hak Akses', href: '/roles' },
    { title: isEdit.value ? 'Edit' : 'Tambah', href: '#' },
];

const permissionGroups = [
    { label: 'Dashboard',        permissions: ['dashboard'] },
    { label: 'Katalog',          permissions: ['category-page','category-create','category-edit','category-delete','product-page','product-create','product-edit','product-delete','brand-page','brand-create','brand-edit','brand-delete'] },
    { label: 'Halaman Depan',    permissions: ['landingpage-page','landingpage-event-create','landingpage-event-edit','landingpage-event-delete'] },
    { label: 'Blog',             permissions: ['blog-page','blog-post-create','blog-post-edit','blog-post-delete','blog-category-create','blog-category-edit','blog-category-delete','blog-tag-create','blog-tag-edit','blog-tag-delete'] },
    { label: 'Karir',            permissions: ['job-category-page','job-category-create','job-category-edit','job-category-delete','job-posting-page','job-posting-create','job-posting-edit','job-posting-delete','job-application-page','job-application-edit','job-application-delete'] },
    { label: 'Transaksi',        permissions: ['order-page','order-create','order-update-status','order-update-shipping','order-shipper','order-export','voucher-page','voucher-create','voucher-edit','voucher-delete'] },
    { label: 'Laporan',          permissions: ['laporan-page','laporan-orders','laporan-products','laporan-vouchers','laporan-points','laporan-sales','laporan-stock','laporan-applications','laporan-reviews'] },
    { label: 'Manajemen Akses',  permissions: ['user-page','user-create','user-edit','user-delete','user-toggle-active','role-page','role-create','role-edit','role-delete','permission-page','permission-create','permission-edit','permission-delete','activity-log-page','ip-blacklist-page','ip-blacklist-create','ip-blacklist-edit','ip-blacklist-toggle','ip-blacklist-delete'] },
    { label: 'Setelan',          permissions: ['setting-store','setting-shipping','setting-payment','career-setting-page','career-setting-edit','chat-ai-setting','appearance-edit'] },
];

const permissionLabels: Record<string, string> = {
    'dashboard': 'Dashboard',
    'user-page': 'Lihat Pengguna', 'user-create': 'Tambah Pengguna', 'user-edit': 'Edit Pengguna', 'user-delete': 'Hapus Pengguna', 'user-toggle-active': 'Aktif/Non-aktif',
    'role-page': 'Lihat Hak Akses', 'role-create': 'Tambah Hak Akses', 'role-edit': 'Edit Hak Akses', 'role-delete': 'Hapus Hak Akses',
    'permission-page': 'Lihat Izin', 'permission-create': 'Tambah Izin', 'permission-edit': 'Edit Izin', 'permission-delete': 'Hapus Izin',
    'activity-log-page': 'Log Aktivitas',
    'ip-blacklist-page': 'Lihat IP Blacklist', 'ip-blacklist-create': 'Blokir IP', 'ip-blacklist-edit': 'Edit IP Blacklist', 'ip-blacklist-toggle': 'Aktif/Non-aktif IP', 'ip-blacklist-delete': 'Hapus IP Blacklist',
    'setting-store': 'Profil Toko', 'setting-shipping': 'Pengiriman', 'setting-payment': 'Pembayaran',
    'career-setting-page': 'Lihat Setelan Karir', 'career-setting-edit': 'Edit Setelan Karir', 'chat-ai-setting': 'Setelan Chat AI', 'appearance-edit': 'Edit Tampilan',
    'laporan-page': 'Akses Laporan',
    'category-page': 'Lihat Kategori', 'category-create': 'Tambah Kategori', 'category-edit': 'Edit Kategori', 'category-delete': 'Hapus Kategori',
    'product-page': 'Lihat Produk', 'product-create': 'Tambah Produk', 'product-edit': 'Edit Produk', 'product-delete': 'Hapus Produk',
    'brand-page': 'Lihat Brand', 'brand-create': 'Tambah Brand', 'brand-edit': 'Edit Brand', 'brand-delete': 'Hapus Brand',
    'order-page': 'Lihat Pesanan', 'order-create': 'Buat Pesanan Manual', 'order-update-status': 'Ubah Status Pesanan', 'order-update-shipping': 'Edit Info Pengiriman', 'order-shipper': 'Aksi Shipper', 'order-export': 'Invoice & Label',
    'voucher-page': 'Lihat Voucher', 'voucher-create': 'Tambah Voucher', 'voucher-edit': 'Edit Voucher', 'voucher-delete': 'Hapus Voucher',
    'laporan-page': 'Akses Laporan',
    'laporan-orders': 'Laporan Pesanan', 'laporan-products': 'Laporan Produk Terlaris', 'laporan-vouchers': 'Laporan Voucher',
    'laporan-points': 'Laporan Poin Pelanggan', 'laporan-sales': 'Laporan Performa Sales', 'laporan-stock': 'Laporan Stok Produk',
    'laporan-applications': 'Laporan Lamaran Kerja', 'laporan-reviews': 'Laporan Ulasan Produk',
    'landingpage-page': 'Akses Halaman Depan', 'landingpage-event-create': 'Tambah Event', 'landingpage-event-edit': 'Edit Event', 'landingpage-event-delete': 'Hapus Event',
    'blog-page': 'Lihat Blog', 'blog-post-create': 'Tambah Post', 'blog-post-edit': 'Edit Post', 'blog-post-delete': 'Hapus Post',
    'blog-category-create': 'Tambah Kategori Blog', 'blog-category-edit': 'Edit Kategori Blog', 'blog-category-delete': 'Hapus Kategori Blog',
    'blog-tag-create': 'Tambah Tag', 'blog-tag-edit': 'Edit Tag', 'blog-tag-delete': 'Hapus Tag',
    'job-category-page': 'Lihat Kategori Lowongan', 'job-category-create': 'Tambah Kategori Lowongan', 'job-category-edit': 'Edit Kategori Lowongan', 'job-category-delete': 'Hapus Kategori Lowongan',
    'job-posting-page': 'Lihat Lowongan', 'job-posting-create': 'Tambah Lowongan', 'job-posting-edit': 'Edit Lowongan', 'job-posting-delete': 'Hapus Lowongan',
    'job-application-page': 'Lihat Lamaran', 'job-application-edit': 'Edit Lamaran', 'job-application-delete': 'Hapus Lamaran',
};

// Build set of DB permission names for filtering
const dbPermNames = computed(() => new Set(props.permissions.map(p => p.name)));

const filteredGroups = computed(() =>
    permissionGroups
        .map(g => ({ ...g, permissions: g.permissions.filter(p => dbPermNames.value.has(p)) }))
        .filter(g => g.permissions.length > 0)
);

// Reactive boolean map: permChecked[name] = true/false
// This is the direct pattern that works with Reka UI's v-model
const rolePermNames = new Set(
    Array.isArray(props.role?.permissions)
        ? props.role!.permissions.map((p: any) => String(p.name))
        : []
);
const permChecked = reactive<Record<string, boolean>>(
    Object.fromEntries(
        props.permissions.map(p => [p.name, rolePermNames.has(p.name)])
    )
);

// ── Group helpers ───────────────────────────────────────────────
function groupCheckState(perms: string[]): boolean | 'indeterminate' {
    const count = perms.filter(p => permChecked[p]).length;
    if (count === perms.length && perms.length > 0) return true;
    if (count > 0) return 'indeterminate';
    return false;
}

function toggleGroup(perms: string[]) {
    const allChecked = perms.every(p => permChecked[p]);
    perms.forEach(p => { permChecked[p] = !allChecked; });
}

// ── Master helpers ──────────────────────────────────────────────
const allPermissions = computed(() => filteredGroups.value.flatMap(g => g.permissions));

function masterCheckState(): boolean | 'indeterminate' {
    const all = allPermissions.value;
    const count = all.filter(p => permChecked[p]).length;
    if (all.length > 0 && count === all.length) return true;
    if (count > 0) return 'indeterminate';
    return false;
}

function toggleMasterAll() {
    const all = allPermissions.value;
    const allChecked = all.every(p => permChecked[p]);
    all.forEach(p => { permChecked[p] = !allChecked; });
}

// ── Form & submit ───────────────────────────────────────────────
const form = useForm({
    name: props.role?.name ?? '',
    permissions: [] as string[],
});

function onSubmit() {
    form.permissions = Object.entries(permChecked)
        .filter(([, v]) => v)
        .map(([k]) => k);

    const url = isEdit.value ? route('roles.update', props.role!.id) : route('roles.store');
    const method = isEdit.value ? 'put' : 'post';
    form[method](url, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success(isEdit.value ? 'Hak akses berhasil diperbarui.' : 'Hak akses berhasil dibuat.');
            router.visit(route('roles.index'));
        },
        onError: (errors: any) => {
            if (errors.message) toast.error(errors.message);
        },
    });
}
</script>

<template>
    <Head :title="isEdit ? 'Edit Hak Akses' : 'Tambah Hak Akses'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-6 p-6 pt-4 max-w-5xl mx-auto w-full">
            <div class="flex items-center gap-3">
                <Button variant="ghost" size="icon" @click="router.visit(route('roles.index'))">
                    <ArrowLeft class="h-4 w-4" />
                </Button>
                <div>
                    <h2 class="text-2xl font-bold">{{ isEdit ? 'Edit Hak Akses' : 'Tambah Hak Akses' }}</h2>
                    <p class="text-sm text-muted-foreground">Atur nama dan izin untuk hak akses ini</p>
                </div>
            </div>

            <form @submit.prevent="onSubmit" class="space-y-6">
                <!-- Role Name -->
                <Card data-tour="roles-form-name">
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">Informasi Dasar</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="space-y-2 max-w-sm">
                            <Label for="name">Nama Hak Akses</Label>
                            <Input
                                id="name"
                                v-model="form.name"
                                placeholder="cth. Admin, Sales, Operator"
                                required
                                autofocus
                            />
                            <InputError :message="form.errors.name" />
                        </div>
                    </CardContent>
                </Card>

                <!-- Permissions -->
                <Card data-tour="roles-form-permissions">
                    <CardHeader class="pb-3">
                        <div class="flex items-center justify-between">
                            <CardTitle class="text-base">Izin Akses</CardTitle>
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <Checkbox
                                    :model-value="masterCheckState()"
                                    @update:model-value="toggleMasterAll"
                                />
                                <span class="text-sm font-medium">Pilih Semua</span>
                            </label>
                        </div>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div
                            v-for="group in filteredGroups"
                            :key="group.label"
                            class="border rounded-lg p-4"
                        >
                            <div class="flex items-center justify-between mb-3">
                                <h4 class="text-sm font-semibold">{{ group.label }}</h4>
                                <label class="flex items-center gap-2 cursor-pointer select-none">
                                    <Checkbox
                                        :model-value="groupCheckState(group.permissions)"
                                        @update:model-value="() => toggleGroup(group.permissions)"
                                    />
                                    <span class="text-xs text-muted-foreground">Pilih Semua</span>
                                </label>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                                <label
                                    v-for="perm in group.permissions"
                                    :key="perm"
                                    class="flex items-center gap-2 cursor-pointer select-none"
                                >
                                    <Checkbox v-model="permChecked[perm]" />
                                    <span class="text-sm leading-tight">
                                        {{ permissionLabels[perm] ?? perm }}
                                    </span>
                                </label>
                            </div>
                        </div>

                        <InputError :message="form.errors.permissions" />
                    </CardContent>
                </Card>

                <!-- Actions -->
                <div class="flex items-center gap-3">
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" class="animate-spin mr-2" />
                        Simpan
                    </Button>
                    <Button type="button" variant="outline" @click="router.visit(route('roles.index'))">
                        Batal
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
