<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { ref, computed } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Badge } from '@/components/ui/badge'
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table'
import {
    AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent,
    AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle, AlertDialogTrigger,
} from '@/components/ui/alert-dialog'
import { Plus, Search, Pencil, Trash2, Tag, Calendar, Package } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

interface Discount {
    id: number
    title: string
    description: string | null
    start_date: string
    end_date: string
    is_active: boolean
    items_count: number
}

interface Paginator {
    data: Discount[]
    current_page: number
    last_page: number
    per_page: number
    total: number
    from: number
    to: number
    links: { url: string | null; label: string; active: boolean }[]
}

const props = defineProps<{
    discounts: Paginator
    filters: { search?: string; perPage?: number }
}>()

const page  = usePage()
const flash = computed(() => page.props.flash as { success?: string; error?: string })

const search  = ref(props.filters.search ?? '')
const perPage = ref(props.filters.perPage ?? 10)

const applyFilter = () => {
    router.get(route('discounts.index'), { search: search.value, perPage: perPage.value }, { preserveState: true, replace: true })
}

const destroy = (id: number) => {
    router.delete(route('discounts.destroy', id), {
        onSuccess: () => toast.success('Diskon berhasil dihapus.'),
        onError:   () => toast.error('Gagal menghapus diskon.'),
    })
}

const isActive = (d: Discount) => {
    if (!d.is_active) return false
    const today = new Date().toISOString().slice(0, 10)
    return d.start_date <= today && d.end_date >= today
}

const fmt = (d: string) => new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })

const breadcrumbs = [{ title: 'Diskon', href: route('discounts.index') }]
</script>

<template>
    <Head title="Manajemen Diskon" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6 space-y-6">

            <!-- Flash -->
            <div v-if="flash.success" class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm">
                {{ flash.success }}
            </div>
            <div v-if="flash.error" class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm">
                {{ flash.error }}
            </div>

            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight flex items-center gap-2">
                        <Tag class="w-6 h-6 text-primary" /> Manajemen Diskon
                    </h1>
                    <p class="text-muted-foreground text-sm mt-1">Buat dan kelola diskon untuk produk.</p>
                </div>
                <Link :href="route('discounts.create')">
                    <Button class="gap-2"><Plus class="w-4 h-4" /> Buat Diskon</Button>
                </Link>
            </div>

            <!-- Filter -->
            <div class="flex gap-3">
                <div class="relative flex-1 max-w-sm">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
                    <Input v-model="search" placeholder="Cari diskon..." class="pl-9"
                           @keydown.enter="applyFilter" />
                </div>
                <Button variant="outline" @click="applyFilter">Cari</Button>
            </div>

            <!-- Table -->
            <div class="rounded-xl border bg-card overflow-hidden">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-12">#</TableHead>
                            <TableHead>Judul Diskon</TableHead>
                            <TableHead>Periode</TableHead>
                            <TableHead class="text-center">Produk</TableHead>
                            <TableHead class="text-center">Status</TableHead>
                            <TableHead class="text-right">Aksi</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="discounts.data.length === 0">
                            <TableCell colspan="6" class="text-center py-12 text-muted-foreground">
                                Belum ada diskon. <Link :href="route('discounts.create')" class="text-primary underline">Buat diskon pertama</Link>.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="(d, i) in discounts.data" :key="d.id" class="hover:bg-muted/30">
                            <TableCell class="text-muted-foreground text-sm">
                                {{ (discounts.current_page - 1) * discounts.per_page + i + 1 }}
                            </TableCell>
                            <TableCell>
                                <div class="font-semibold">{{ d.title }}</div>
                                <div v-if="d.description" class="text-xs text-muted-foreground truncate max-w-xs">{{ d.description }}</div>
                            </TableCell>
                            <TableCell>
                                <div class="flex items-center gap-1.5 text-sm text-muted-foreground">
                                    <Calendar class="w-3.5 h-3.5" />
                                    {{ fmt(d.start_date) }} – {{ fmt(d.end_date) }}
                                </div>
                            </TableCell>
                            <TableCell class="text-center">
                                <div class="flex items-center justify-center gap-1 text-sm">
                                    <Package class="w-3.5 h-3.5 text-muted-foreground" />
                                    {{ d.items_count }}
                                </div>
                            </TableCell>
                            <TableCell class="text-center">
                                <Badge :variant="isActive(d) ? 'default' : 'secondary'">
                                    {{ isActive(d) ? 'Aktif' : d.is_active ? 'Belum Mulai / Expired' : 'Non-Aktif' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <Link :href="route('discounts.edit', d.id)">
                                        <Button variant="outline" size="sm" class="gap-1.5">
                                            <Pencil class="w-3.5 h-3.5" /> Edit
                                        </Button>
                                    </Link>
                                    <AlertDialog>
                                        <AlertDialogTrigger as-child>
                                            <Button variant="destructive" size="sm" class="gap-1.5">
                                                <Trash2 class="w-3.5 h-3.5" /> Hapus
                                            </Button>
                                        </AlertDialogTrigger>
                                        <AlertDialogContent>
                                            <AlertDialogHeader>
                                                <AlertDialogTitle>Hapus Diskon?</AlertDialogTitle>
                                                <AlertDialogDescription>
                                                    Diskon <strong>{{ d.title }}</strong> akan dihapus permanen beserta semua item-nya.
                                                </AlertDialogDescription>
                                            </AlertDialogHeader>
                                            <AlertDialogFooter>
                                                <AlertDialogCancel>Batal</AlertDialogCancel>
                                                <AlertDialogAction @click="destroy(d.id)" class="bg-destructive text-destructive-foreground hover:bg-destructive/90">
                                                    Ya, Hapus
                                                </AlertDialogAction>
                                            </AlertDialogFooter>
                                        </AlertDialogContent>
                                    </AlertDialog>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <!-- Pagination -->
            <div v-if="discounts.last_page > 1" class="flex items-center justify-between text-sm text-muted-foreground">
                <span>Menampilkan {{ discounts.from }}–{{ discounts.to }} dari {{ discounts.total }}</span>
                <div class="flex gap-1">
                    <template v-for="link in discounts.links" :key="link.label">
                        <Link v-if="link.url" :href="link.url" preserve-state>
                            <Button variant="outline" size="sm"
                                    :class="link.active ? 'bg-primary text-primary-foreground border-primary' : ''"
                                    v-html="link.label" />
                        </Link>
                        <Button v-else variant="ghost" size="sm" disabled v-html="link.label" />
                    </template>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
