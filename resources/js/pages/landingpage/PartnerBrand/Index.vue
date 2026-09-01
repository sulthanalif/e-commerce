<script setup lang="ts">
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    Calendar,
    CheckCircle2,
    Clock,
    Edit,
    Plus,
    Store,
    Trash2,
} from 'lucide-vue-next';
import { toast } from 'vue-sonner';

interface PartnerBrandListItem {
    id: string;
    brand_name: string;
    brand_names?: string[];
    start_date: string;
    end_date: string;
    is_active: boolean;
    banner_title: string;
    banner_image: string | null;
}

const props = defineProps<{
    items: PartnerBrandListItem[];
}>();

const deleteForm = useForm({});

const deleteItem = (id: string) => {
    deleteForm.delete(route('landingpage.partner-brand.destroy', id), {
        onSuccess: () => toast.success('Jadwal berhasil dihapus'),
        onError: () => toast.error('Gagal menghapus jadwal'),
    });
};

const getStatus = (item: PartnerBrandListItem) => {
    if (!item.is_active)
        return {
            label: 'Non-Aktif',
            variant: 'secondary' as const,
            icon: AlertCircle,
        };

    const today = new Date().toISOString().slice(0, 10);
    if (item.start_date > today)
        return {
            label: 'Akan Datang',
            variant: 'outline' as const,
            icon: Clock,
        };
    if (item.end_date < today)
        return {
            label: 'Sudah Berakhir',
            variant: 'destructive' as const,
            icon: AlertCircle,
        };

    return {
        label: 'Sedang Aktif',
        variant: 'default' as const,
        icon: CheckCircle2,
    };
};

const breadcrumbs = [
    { title: 'Landingpage', href: '#' },
    { title: 'Partner Brand', href: '#' },
];
</script>

<template>
    <Head title="Manajemen Partner Brand" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Manajemen Partner Brand
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Atur penjadwalan brand yang akan ditampilkan di halaman
                        depan.
                    </p>
                </div>
                <Link :href="route('landingpage.partner-brand.create')">
                    <Button data-tour="lp-partner-brand-add-btn" class="gap-2">
                        <Plus class="h-4 w-4" /> Tambah Jadwal
                    </Button>
                </Link>
            </div>

            <Card data-tour="lp-partner-brand-table">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Calendar class="h-4 w-4 text-primary" /> Daftar Jadwal
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="relative overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead
                                class="border-b bg-muted/30 text-xs text-muted-foreground uppercase"
                            >
                                <tr>
                                    <th class="px-4 py-3 font-medium">Brand</th>
                                    <th class="px-4 py-3 font-medium">
                                        Banner / Judul
                                    </th>
                                    <th
                                        class="px-4 py-3 text-center font-medium"
                                    >
                                        Periode Tampil
                                    </th>
                                    <th
                                        class="px-4 py-3 text-center font-medium"
                                    >
                                        Status
                                    </th>
                                    <th
                                        class="px-4 py-3 text-right font-medium"
                                    >
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-if="items.length === 0">
                                    <td
                                        colspan="5"
                                        class="px-4 py-12 text-center text-muted-foreground"
                                    >
                                        <div
                                            class="flex flex-col items-center gap-2"
                                        >
                                            <Store class="h-8 w-8 opacity-20" />
                                            <p>Belum ada jadwal yang dibuat.</p>
                                            <Link
                                                :href="
                                                    route(
                                                        'landingpage.partner-brand.create',
                                                    )
                                                "
                                                class="text-primary hover:underline"
                                            >
                                                Buat jadwal pertama sekarang
                                            </Link>
                                        </div>
                                    </td>
                                </tr>
                                <tr
                                    v-for="item in items"
                                    :key="item.id"
                                    class="transition-colors hover:bg-muted/20"
                                >
                                    <td
                                        class="px-4 py-4 font-semibold text-foreground"
                                    >
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <template v-if="item.brand_names && item.brand_names.length > 1">
                                                <Badge
                                                    v-for="bname in item.brand_names"
                                                    :key="bname"
                                                    variant="secondary"
                                                    class="font-medium text-xs bg-primary/10 text-primary border-primary/20"
                                                >
                                                    {{ bname }}
                                                </Badge>
                                            </template>
                                            <span v-else>{{ item.brand_name }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="h-8 w-12 shrink-0 overflow-hidden rounded border bg-muted"
                                            >
                                                <img
                                                    v-if="item.banner_image"
                                                    :src="item.banner_image"
                                                    class="h-full w-full object-cover"
                                                />
                                                <div
                                                    v-else
                                                    class="flex h-full w-full items-center justify-center"
                                                >
                                                    <Store
                                                        class="h-3 w-3 text-muted-foreground/40"
                                                    />
                                                </div>
                                            </div>
                                            <span
                                                class="max-w-[200px] truncate"
                                                >{{
                                                    item.banner_title || '-'
                                                }}</span
                                            >
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <div class="flex flex-col items-center">
                                            <span class="font-medium">{{
                                                item.start_date
                                            }}</span>
                                            <span
                                                class="text-[10px] tracking-wider text-muted-foreground uppercase"
                                                >s/d</span
                                            >
                                            <span class="font-medium">{{
                                                item.end_date
                                            }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <Badge
                                            :variant="getStatus(item).variant"
                                            class="gap-1.5"
                                        >
                                            <component
                                                :is="getStatus(item).icon"
                                                class="h-3 w-3"
                                            />
                                            {{ getStatus(item).label }}
                                        </Badge>
                                    </td>
                                    <td class="px-4 py-4 text-right">
                                        <div
                                            class="flex items-center justify-end gap-2"
                                        >
                                            <Link
                                                :href="
                                                    route(
                                                        'landingpage.partner-brand.edit',
                                                        item.id,
                                                    )
                                                "
                                            >
                                                <Button
                                                    variant="outline"
                                                    size="icon"
                                                    class="h-8 w-8"
                                                >
                                                    <Edit class="h-3.5 w-3.5" />
                                                </Button>
                                            </Link>

                                            <AlertDialog>
                                                <AlertDialogTrigger as-child>
                                                    <Button
                                                        variant="outline"
                                                        size="icon"
                                                        class="h-8 w-8 text-destructive hover:bg-destructive/10"
                                                    >
                                                        <Trash2
                                                            class="h-3.5 w-3.5"
                                                        />
                                                    </Button>
                                                </AlertDialogTrigger>
                                                <AlertDialogContent>
                                                    <AlertDialogHeader>
                                                        <AlertDialogTitle
                                                            >Hapus
                                                            Jadwal?</AlertDialogTitle
                                                        >
                                                        <AlertDialogDescription>
                                                            Tindakan ini tidak
                                                            dapat dibatalkan.
                                                            Jadwal untuk brand
                                                            <strong>{{
                                                                item.brand_name
                                                            }}</strong>
                                                            akan dihapus secara
                                                            permanen.
                                                        </AlertDialogDescription>
                                                    </AlertDialogHeader>
                                                    <AlertDialogFooter>
                                                        <AlertDialogCancel
                                                            >Batal</AlertDialogCancel
                                                        >
                                                        <AlertDialogAction
                                                            @click="
                                                                deleteItem(
                                                                    item.id,
                                                                )
                                                            "
                                                            class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                                                        >
                                                            Hapus
                                                        </AlertDialogAction>
                                                    </AlertDialogFooter>
                                                </AlertDialogContent>
                                            </AlertDialog>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <!-- Info Box -->
            <div
                class="flex gap-4 rounded-xl border border-primary/10 bg-primary/5 p-4"
            >
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10"
                >
                    <AlertCircle class="h-5 w-5 text-primary" />
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-semibold">Tentang Penjadwalan</p>
                    <p class="text-xs leading-relaxed text-muted-foreground">
                        Sistem akan secara otomatis mengambil satu jadwal yang
                        berstatus <strong>Aktif</strong> dan berada dalam
                        rentang tanggal hari ini untuk ditampilkan di Landing
                        Page. Pastikan tidak ada jadwal yang bentrok (overlap)
                        pada rentang tanggal yang sama.
                    </p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
