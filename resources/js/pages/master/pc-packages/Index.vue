<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Badge } from '@/components/ui/badge'
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table'
import { Plus, Search, Pencil, Trash2, Package, Gamepad2, Monitor, Briefcase, Server } from 'lucide-vue-next'

interface PcPackage {
    id: number
    name: string
    type: string
    budget_tier: string
    badge: string | null
    is_active: boolean
    order: number
    items_count: number
}

interface PaginatedPackages {
    data: PcPackage[]
    current_page: number
    last_page: number
    per_page: number
    total: number
    from: number
    to: number
    links: { url: string | null; label: string; active: boolean }[]
}

const props = defineProps<{
    packages: PaginatedPackages
    filters: { search?: string; perPage?: number }
}>()

const search  = ref(props.filters.search ?? '')
const perPage = ref(props.filters.perPage ?? 10)

const applyFilter = () => {
    router.get(route('master.pc-packages.index'), { search: search.value, perPage: perPage.value }, { preserveState: true, replace: true })
}

const deleting = ref<number | null>(null)

const destroy = (pkg: PcPackage) => {
    if (!confirm(`Hapus paket "${pkg.name}"?`)) return
    deleting.value = pkg.id
    router.delete(route('master.pc-packages.destroy', pkg.id), {
        preserveScroll: true,
        onFinish: () => (deleting.value = null),
    })
}

const typeLabel: Record<string, string> = {
    gaming: 'Gaming',
    kreator: 'Kreator',
    office: 'Office',
    workstation: 'Workstation',
}

const typeIcon: Record<string, any> = {
    gaming: Gamepad2,
    kreator: Monitor,
    office: Briefcase,
    workstation: Server,
}

const budgetLabel: Record<string, string> = {
    '3-5jt':   'Rp 3–5 Juta',
    '5-10jt':  'Rp 5–10 Juta',
    '10-20jt': 'Rp 10–20 Juta',
    '20jt+':   'Rp 20 Juta+',
}

const breadcrumbs = [{ title: 'Paket PC Builder', href: route('master.pc-packages.index') }]
</script>

<template>
    <Head title="Paket PC Builder" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6 space-y-6">

            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight flex items-center gap-2">
                        <Package class="w-6 h-6 text-primary" /> Paket PC Builder
                    </h1>
                    <p class="text-muted-foreground text-sm mt-1">
                        Kelola paket rekomendasi komponen PC berdasarkan budget dan kebutuhan.
                    </p>
                </div>
                <Link :href="route('master.pc-packages.create')">
                    <Button class="gap-2 bg-blue-600 hover:bg-blue-700">
                        <Plus class="w-4 h-4" /> Tambah Paket
                    </Button>
                </Link>
            </div>

            <!-- Filter -->
            <div class="flex gap-3">
                <div class="relative flex-1 max-w-sm">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
                    <Input v-model="search" placeholder="Cari nama paket..." class="pl-9"
                           @keydown.enter="applyFilter" />
                </div>
                <Button variant="outline" @click="applyFilter">Cari</Button>
                <select v-model="perPage"
                        class="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-sm"
                        @change="applyFilter">
                    <option :value="10">10 / halaman</option>
                    <option :value="25">25 / halaman</option>
                    <option :value="50">50 / halaman</option>
                </select>
            </div>

            <!-- Table -->
            <div class="rounded-xl border bg-card overflow-hidden">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-12">#</TableHead>
                            <TableHead>Nama Paket</TableHead>
                            <TableHead>Tipe</TableHead>
                            <TableHead>Budget</TableHead>
                            <TableHead class="text-center">Komponen</TableHead>
                            <TableHead class="text-center">Badge</TableHead>
                            <TableHead class="text-center">Status</TableHead>
                            <TableHead class="text-center">Urutan</TableHead>
                            <TableHead class="text-right">Aksi</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="packages.data.length === 0">
                            <TableCell colspan="9" class="text-center py-12 text-muted-foreground">
                                Belum ada paket.
                                <Link :href="route('master.pc-packages.create')" class="text-primary underline">Tambahkan paket pertama</Link>.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="(pkg, i) in packages.data" :key="pkg.id" class="hover:bg-muted/30">
                            <TableCell class="text-muted-foreground text-sm">
                                {{ (packages.current_page - 1) * packages.per_page + i + 1 }}
                            </TableCell>
                            <TableCell class="font-medium">{{ pkg.name }}</TableCell>
                            <TableCell>
                                <div class="flex items-center gap-1.5 text-sm text-muted-foreground">
                                    <component :is="typeIcon[pkg.type]" class="w-3.5 h-3.5" />
                                    {{ typeLabel[pkg.type] ?? pkg.type }}
                                </div>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ budgetLabel[pkg.budget_tier] ?? pkg.budget_tier }}
                            </TableCell>
                            <TableCell class="text-center">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-blue-100 text-blue-700 text-xs font-bold">
                                    {{ pkg.items_count }}
                                </span>
                            </TableCell>
                            <TableCell class="text-center">
                                <Badge v-if="pkg.badge" variant="secondary" class="text-xs">
                                    {{ pkg.badge }}
                                </Badge>
                                <span v-else class="text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell class="text-center">
                                <Badge :class="pkg.is_active
                                    ? 'bg-green-100 text-green-700 border-green-200'
                                    : 'bg-slate-100 text-slate-500 border-slate-200'"
                                    variant="outline">
                                    {{ pkg.is_active ? 'Aktif' : 'Non-aktif' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-center text-muted-foreground text-sm">{{ pkg.order }}</TableCell>
                            <TableCell class="text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <Link :href="route('master.pc-packages.edit', pkg.id)">
                                        <Button size="sm" variant="outline" class="h-8 w-8 p-0">
                                            <Pencil class="w-3.5 h-3.5" />
                                        </Button>
                                    </Link>
                                    <Button size="sm" variant="destructive"
                                            class="h-8 w-8 p-0"
                                            :disabled="deleting === pkg.id"
                                            @click="destroy(pkg)">
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <!-- Pagination -->
            <div v-if="packages.last_page > 1" class="flex items-center justify-between text-sm text-muted-foreground">
                <span>Menampilkan {{ packages.from }}–{{ packages.to }} dari {{ packages.total }} paket</span>
                <div class="flex gap-1">
                    <template v-for="link in packages.links" :key="link.label">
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
