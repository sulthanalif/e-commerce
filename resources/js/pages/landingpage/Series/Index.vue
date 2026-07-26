<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { LayoutGrid, Package, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';

interface SeriesItem {
    id: string;
    name: string;
    slug: string;
    is_active: boolean;
    theme_color: string;
    hero_image: string | null;
    products: number;
}

const props = defineProps<{ series: SeriesItem[] }>();

const page = usePage();
const authPerms = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canCreate = computed(() => !!authPerms['landingpage-series-create']);
const canEdit = computed(() => !!authPerms['landingpage-series-edit']);
const canDelete = computed(() => !!authPerms['landingpage-series-delete']);

const breadcrumbs = [
    { title: 'Halaman Depan', href: '#' },
    { title: 'Series / Portfolio', href: route('landingpage.series.index') },
];

// Delete
const deleteTarget = ref<SeriesItem | null>(null);
const deleteLoading = ref(false);
const deleteForm = useForm({});

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    deleteLoading.value = true;
    deleteForm.delete(route('landingpage.series.destroy', deleteTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
            toast.success('Series berhasil dihapus.');
        },
        onError: () => toast.error('Gagal menghapus series.'),
        onFinish: () => {
            deleteLoading.value = false;
        },
    });
};
</script>

<template>
    <Head title="Series / Portfolio" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1
                        class="flex items-center gap-2 text-2xl font-bold tracking-tight"
                    >
                        <LayoutGrid class="h-6 w-6" /> Series / Portfolio
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola halaman showcase produk bertema (mis. koleksi
                        rakitan / kolaborasi).
                    </p>
                </div>
                <Link v-if="canCreate" :href="route('landingpage.series.create')">
                    <Button class="gap-2">
                        <Plus class="h-4 w-4" /> Buat Series
                    </Button>
                </Link>
            </div>

            <div
                v-if="series.length === 0"
                class="rounded-xl border bg-card p-12 text-center text-muted-foreground shadow-sm"
            >
                <LayoutGrid class="mx-auto mb-3 h-10 w-10 opacity-30" />
                <p class="text-base font-medium">Belum ada series</p>
                <p class="mt-1 text-sm">Buat series pertama untuk mulai.</p>
            </div>

            <div
                v-else
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
            >
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/40">
                        <tr>
                            <th
                                class="px-4 py-3 text-left font-medium text-muted-foreground"
                            >
                                Series
                            </th>
                            <th
                                class="px-4 py-3 text-left font-medium text-muted-foreground"
                            >
                                Produk
                            </th>
                            <th
                                class="px-4 py-3 text-left font-medium text-muted-foreground"
                            >
                                Status
                            </th>
                            <th
                                class="px-4 py-3 text-right font-medium text-muted-foreground"
                            >
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="item in series"
                            :key="item.id"
                            class="transition-colors hover:bg-muted/20"
                        >
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div
                                        v-if="item.hero_image"
                                        class="h-10 w-10 flex-shrink-0 rounded-lg border bg-cover bg-center"
                                        :style="`background-image: url('${item.hero_image}')`"
                                    />
                                    <div
                                        v-else
                                        class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-lg border"
                                        :style="`background-color: ${item.theme_color}22; border-color: ${item.theme_color}44`"
                                    >
                                        <LayoutGrid
                                            class="h-4 w-4"
                                            :style="`color: ${item.theme_color}`"
                                        />
                                    </div>
                                    <div>
                                        <div class="font-semibold">
                                            {{ item.name }}
                                        </div>
                                        <div
                                            class="text-xs text-muted-foreground"
                                        >
                                            /series/{{ item.slug }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                <div class="flex items-center gap-1.5 text-xs">
                                    <Package class="h-3 w-3" />
                                    {{ item.products }} produk
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    variant="outline"
                                    :class="
                                        item.is_active
                                            ? 'border-emerald-200 bg-emerald-100 text-emerald-700'
                                            : 'border-slate-200 bg-slate-100 text-slate-500'
                                    "
                                >
                                    {{ item.is_active ? 'Aktif' : 'Non-aktif' }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3">
                                <div
                                    class="flex items-center justify-end gap-1"
                                >
                                    <a
                                        v-if="item.is_active"
                                        :href="`/series/${item.slug}`"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            class="h-8 px-2 text-xs"
                                        >
                                            Lihat
                                        </Button>
                                    </a>
                                    <Link
                                        v-if="canEdit"
                                        :href="
                                            route(
                                                'landingpage.series.edit',
                                                item.id,
                                            )
                                        "
                                    >
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            class="h-8 w-8 p-0"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                        </Button>
                                    </Link>
                                    <Button
                                        v-if="canDelete"
                                        size="sm"
                                        variant="ghost"
                                        class="h-8 w-8 p-0 text-destructive hover:text-destructive"
                                        @click="deleteTarget = item"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmDialog
            :open="!!deleteTarget"
            title="Hapus Series"
            :description="`Yakin ingin menghapus series '${deleteTarget?.name}'? Tindakan ini tidak bisa dibatalkan.`"
            confirm-text="Hapus"
            variant="destructive"
            :is-loading="deleteLoading"
            @confirm="confirmDelete"
            @update:open="
                (v) => {
                    if (!v) deleteTarget = null;
                }
            "
        />
    </AppLayout>
</template>
