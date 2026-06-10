<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { 
    Plus, 
    Edit, 
    Trash2, 
    Calendar, 
    Store, 
    ExternalLink, 
    AlertCircle, 
    CheckCircle2, 
    Clock 
} from 'lucide-vue-next'
import { toast } from 'vue-sonner'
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
} from '@/components/ui/alert-dialog'

interface PartnerBrandListItem {
    id: string
    brand_name: string
    start_date: string
    end_date: string
    is_active: boolean
    banner_title: string
    banner_image: string | null
}

const props = defineProps<{
    items: PartnerBrandListItem[]
}>()

const deleteForm = useForm({})

const deleteItem = (id: string) => {
    deleteForm.delete(route('landingpage.partner-brand.destroy', id), {
        onSuccess: () => toast.success('Jadwal berhasil dihapus'),
        onError: () => toast.error('Gagal menghapus jadwal'),
    })
}

const getStatus = (item: PartnerBrandListItem) => {
    if (!item.is_active) return { label: 'Non-Aktif', variant: 'secondary' as const, icon: AlertCircle }
    
    const today = new Date().toISOString().slice(0, 10)
    if (item.start_date > today) return { label: 'Akan Datang', variant: 'outline' as const, icon: Clock }
    if (item.end_date < today) return { label: 'Sudah Berakhir', variant: 'destructive' as const, icon: AlertCircle }
    
    return { label: 'Sedang Aktif', variant: 'default' as const, icon: CheckCircle2 }
}

const breadcrumbs = [
    { title: 'Landingpage', href: '#' },
    { title: 'Partner Brand', href: '#' },
]
</script>

<template>
    <Head title="Manajemen Partner Brand" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Manajemen Partner Brand</h1>
                    <p class="text-muted-foreground text-sm mt-1">
                        Atur penjadwalan brand yang akan ditampilkan di halaman depan.
                    </p>
                </div>
                <Link :href="route('landingpage.partner-brand.create')">
                    <Button data-tour="lp-partner-brand-add-btn" class="gap-2">
                        <Plus class="w-4 h-4" /> Tambah Jadwal
                    </Button>
                </Link>
            </div>

            <Card data-tour="lp-partner-brand-table">
                <CardHeader>
                    <CardTitle class="text-base flex items-center gap-2">
                        <Calendar class="w-4 h-4 text-primary" /> Daftar Jadwal
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="relative overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-muted-foreground uppercase border-b bg-muted/30">
                                <tr>
                                    <th class="px-4 py-3 font-medium">Brand</th>
                                    <th class="px-4 py-3 font-medium">Banner / Judul</th>
                                    <th class="px-4 py-3 font-medium text-center">Periode Tampil</th>
                                    <th class="px-4 py-3 font-medium text-center">Status</th>
                                    <th class="px-4 py-3 font-medium text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-if="items.length === 0">
                                    <td colspan="5" class="px-4 py-12 text-center text-muted-foreground">
                                        <div class="flex flex-col items-center gap-2">
                                            <Store class="w-8 h-8 opacity-20" />
                                            <p>Belum ada jadwal yang dibuat.</p>
                                            <Link :href="route('landingpage.partner-brand.create')" class="text-primary hover:underline">
                                                Buat jadwal pertama sekarang
                                            </Link>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-for="item in items" :key="item.id" class="hover:bg-muted/20 transition-colors">
                                    <td class="px-4 py-4 font-semibold text-foreground">
                                        {{ item.brand_name }}
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-12 h-8 rounded border bg-muted shrink-0 overflow-hidden">
                                                <img v-if="item.banner_image" :src="item.banner_image" class="w-full h-full object-cover" />
                                                <div v-else class="w-full h-full flex items-center justify-center">
                                                    <Store class="w-3 h-3 text-muted-foreground/40" />
                                                </div>
                                            </div>
                                            <span class="truncate max-w-[200px]">{{ item.banner_title || '-' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <div class="flex flex-col items-center">
                                            <span class="font-medium">{{ item.start_date }}</span>
                                            <span class="text-[10px] text-muted-foreground uppercase tracking-wider">s/d</span>
                                            <span class="font-medium">{{ item.end_date }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <Badge :variant="getStatus(item).variant" class="gap-1.5">
                                            <component :is="getStatus(item).icon" class="w-3 h-3" />
                                            {{ getStatus(item).label }}
                                        </Badge>
                                    </td>
                                    <td class="px-4 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <Link :href="route('landingpage.partner-brand.edit', item.id)">
                                                <Button variant="outline" size="icon" class="h-8 w-8">
                                                    <Edit class="w-3.5 h-3.5" />
                                                </Button>
                                            </Link>

                                            <AlertDialog>
                                                <AlertDialogTrigger as-child>
                                                    <Button variant="outline" size="icon" class="h-8 w-8 text-destructive hover:bg-destructive/10">
                                                        <Trash2 class="w-3.5 h-3.5" />
                                                    </Button>
                                                </AlertDialogTrigger>
                                                <AlertDialogContent>
                                                    <AlertDialogHeader>
                                                        <AlertDialogTitle>Hapus Jadwal?</AlertDialogTitle>
                                                        <AlertDialogDescription>
                                                            Tindakan ini tidak dapat dibatalkan. Jadwal untuk brand <strong>{{ item.brand_name }}</strong> akan dihapus secara permanen.
                                                        </AlertDialogDescription>
                                                    </AlertDialogHeader>
                                                    <AlertDialogFooter>
                                                        <AlertDialogCancel>Batal</AlertDialogCancel>
                                                        <AlertDialogAction @click="deleteItem(item.id)" class="bg-destructive text-destructive-foreground hover:bg-destructive/90">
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
            <div class="bg-primary/5 border border-primary/10 rounded-xl p-4 flex gap-4">
                <div class="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center shrink-0">
                    <AlertCircle class="w-5 h-5 text-primary" />
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-semibold">Tentang Penjadwalan</p>
                    <p class="text-xs text-muted-foreground leading-relaxed">
                        Sistem akan secara otomatis mengambil satu jadwal yang berstatus <strong>Aktif</strong> dan berada dalam rentang tanggal hari ini untuk ditampilkan di Landing Page. 
                        Pastikan tidak ada jadwal yang bentrok (overlap) pada rentang tanggal yang sama.
                    </p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
