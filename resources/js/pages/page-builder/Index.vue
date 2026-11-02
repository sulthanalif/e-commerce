<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Copy,
    ExternalLink,
    FileText,
    LayoutTemplate,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-vue-next';
import { ref } from 'vue';

interface Row {
    id: string;
    title: string;
    slug: string;
    type: 'page' | 'redirect';
    redirect_to: string | null;
    status: 'draft' | 'published';
    updated_at: string;
}

defineProps<{ pages: Row[] }>();

const breadcrumbs = [
    { title: 'Halaman Depan', href: '#' },
    { title: 'Halaman Kustom', href: route('pages.index') },
];

const deleteTarget = ref<Row | null>(null);
const deleting = ref(false);

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    deleting.value = true;
    router.delete(route('pages.destroy', deleteTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => (deleteTarget.value = null),
        onFinish: () => (deleting.value = false),
    });
};

const fmt = (d: string) =>
    new Date(d).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
</script>

<template>
    <Head title="Halaman Kustom" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Halaman Kustom
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Buat halaman promo atau koleksi dengan memilih produk,
                        atau susun sendiri dari blok di builder lengkap.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button as-child variant="outline" class="gap-2">
                        <Link :href="route('pages.create')"
                            ><LayoutTemplate class="h-4 w-4" /> Builder
                            lengkap</Link
                        >
                    </Button>
                    <Button as-child class="gap-2">
                        <Link :href="route('pages.create', { mode: 'simple' })"
                            ><Plus class="h-4 w-4" /> Halaman produk</Link
                        >
                    </Button>
                </div>
            </div>

            <div
                v-if="pages.length === 0"
                class="rounded-xl border bg-card p-12 text-center text-muted-foreground"
            >
                <FileText class="mx-auto mb-3 h-10 w-10 opacity-30" />
                <p class="font-medium">Belum ada halaman kustom</p>
                <p class="mt-1 text-sm">
                    Halaman yang kamu buat akan muncul di sini.
                </p>
            </div>

            <div v-else class="overflow-x-auto rounded-xl border bg-card">
                <table class="w-full min-w-[640px] text-sm">
                    <thead
                        class="border-b bg-muted/40 text-left text-muted-foreground"
                    >
                        <tr>
                            <th class="px-4 py-3 font-medium">Halaman</th>
                            <th class="px-4 py-3 font-medium">Tipe</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium">Diubah</th>
                            <th class="px-4 py-3 text-right font-medium">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="p in pages"
                            :key="p.id"
                            class="hover:bg-muted/20"
                        >
                            <td class="px-4 py-3">
                                <Link
                                    :href="route('pages.edit', p.id)"
                                    class="font-semibold hover:underline"
                                    >{{ p.title }}</Link
                                >
                                <div class="text-xs text-muted-foreground">
                                    /{{ p.slug
                                    }}<template v-if="p.type === 'redirect'">
                                        → {{ p.redirect_to }}</template
                                    >
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                {{
                                    p.type === 'redirect'
                                        ? 'Redirect'
                                        : 'Halaman'
                                }}
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    variant="outline"
                                    :class="
                                        p.status === 'published'
                                            ? 'border-emerald-200 bg-emerald-100 text-emerald-700'
                                            : 'border-slate-200 bg-slate-100 text-slate-600'
                                    "
                                >
                                    {{
                                        p.status === 'published'
                                            ? 'Tayang'
                                            : 'Draft'
                                    }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ fmt(p.updated_at) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <Button
                                        v-if="p.status === 'published'"
                                        variant="ghost"
                                        size="icon"
                                        as-child
                                    >
                                        <a
                                            :href="`/${p.slug}`"
                                            target="_blank"
                                            rel="noopener"
                                            :aria-label="`Buka /${p.slug}`"
                                            ><ExternalLink class="h-4 w-4"
                                        /></a>
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        :aria-label="`Duplikat ${p.title}`"
                                        @click="
                                            router.post(
                                                route('pages.duplicate', p.id),
                                            )
                                        "
                                    >
                                        <Copy class="h-4 w-4" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        as-child
                                    >
                                        <Link
                                            :href="route('pages.edit', p.id)"
                                            :aria-label="`Ubah ${p.title}`"
                                            ><Pencil class="h-4 w-4"
                                        /></Link>
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="text-destructive"
                                        :aria-label="`Hapus ${p.title}`"
                                        @click="deleteTarget = p"
                                    >
                                        <Trash2 class="h-4 w-4" />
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
            title="Hapus halaman?"
            :description="`/${deleteTarget?.slug} akan langsung tidak bisa dibuka pengunjung.`"
            confirm-text="Hapus"
            variant="destructive"
            :is-loading="deleting"
            @update:open="(v) => !v && (deleteTarget = null)"
            @confirm="confirmDelete"
        />
    </AppLayout>
</template>
