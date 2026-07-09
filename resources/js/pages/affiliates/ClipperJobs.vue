<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { fmt } from '@/composables/useClipperFormatters';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface ClipperJob {
    id: string;
    title: string;
    deadline: string;
    rate_per_thousand: number | null;
    status: string;
    submissions_count: number;
    created_at: string;
}
interface Paginated {
    data: ClipperJob[];
    current_page: number;
    last_page: number;
    total: number;
    links: any[];
}

const props = defineProps<{
    jobs: Paginated;
    filters: { status?: string };
    default_rate: number;
}>();

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);
const open = ref(false);
const editJob = ref<ClipperJob | null>(null);
const statusFilter = ref(props.filters.status ?? '');

const form = useForm({
    title: '',
    description: '',
    video_url: '',
    deadline: '',
    rate_per_thousand: '' as string | number,
    status: 'draft' as string,
});

const openCreate = () => {
    editJob.value = null;
    form.reset();
    form.status = 'draft';
    open.value = true;
};

const openEdit = (j: ClipperJob) => {
    editJob.value = j;
    form.title = j.title;
    form.description = '';
    form.video_url = '';
    form.deadline = '';
    form.rate_per_thousand = j.rate_per_thousand ?? '';
    form.status = j.status;
    open.value = true;
};

const close = () => {
    open.value = false;
    editJob.value = null;
    form.reset();
};

const submit = () => {
    if (editJob.value) {
        form.put(route('clipper-jobs.update', editJob.value.id), {
            onSuccess: close,
        });
    } else {
        form.post(route('clipper-jobs.store'), { onSuccess: close });
    }
};

const destroy = (id: string) => {
    if (confirm('Hapus job ini?'))
        router.delete(route('clipper-jobs.destroy', id));
};

const statusBadgeVariant = (s: string) =>
    s === 'active' ? 'default' : s === 'closed' ? 'secondary' : 'outline';
const statusLabel = (s: string) =>
    ({ draft: 'Draft', active: 'Aktif', closed: 'Ditutup' })[s] ?? s;

const doFilter = () =>
    router.get(
        route('clipper-jobs.index'),
        { status: statusFilter.value },
        { preserveState: true, replace: true },
    );

const breadcrumbs = [{ title: 'Admin' }, { title: 'Clipper Jobs' }];
</script>

<template>
    <Head title="Clipper Jobs" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Clipper Jobs</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Rate default toko: {{ fmt(default_rate) }} / 1.000 views
                    </p>
                </div>
                <Button @click="openCreate">+ Buat Job</Button>
            </div>

            <div
                v-if="flash.success"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            >
                {{ flash.success }}
            </div>
            <div
                v-if="flash.error"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            >
                {{ flash.error }}
            </div>

            <!-- Filter -->
            <div class="flex gap-2">
                <select
                    v-model="statusFilter"
                    @change="doFilter"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option value="">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="active">Aktif</option>
                    <option value="closed">Ditutup</option>
                </select>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-xl border bg-card">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium">
                                Judul
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Deadline
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Rate / 1K Views
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Submissions
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Status
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="j in jobs.data"
                            :key="j.id"
                            class="border-b last:border-0 hover:bg-muted/30"
                        >
                            <td class="px-4 py-3 font-medium">{{ j.title }}</td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ j.deadline }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span v-if="j.rate_per_thousand">{{
                                    fmt(j.rate_per_thousand)
                                }}</span>
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                    >Default toko</span
                                >
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ j.submissions_count }}
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="statusBadgeVariant(j.status)"
                                    >{{ statusLabel(j.status) }}</Badge
                                >
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        @click="openEdit(j)"
                                        >Edit</Button
                                    >
                                    <Button
                                        size="sm"
                                        variant="destructive"
                                        @click="destroy(j.id)"
                                        :disabled="j.submissions_count > 0"
                                        >Hapus</Button
                                    >
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!jobs.data.length">
                            <td
                                colspan="6"
                                class="px-4 py-8 text-center text-muted-foreground"
                            >
                                Belum ada job clipper
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="jobs.last_page > 1" class="flex gap-1">
                <template v-for="link in jobs.links" :key="link.label">
                    <a
                        v-if="link.url"
                        :href="link.url"
                        class="rounded border px-3 py-1 text-sm"
                        :class="
                            link.active
                                ? 'bg-primary text-primary-foreground'
                                : 'hover:bg-muted'
                        "
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="rounded border px-3 py-1 text-sm text-muted-foreground"
                        v-html="link.label"
                    />
                </template>
            </div>
        </div>

        <!-- Modal Form -->
        <Dialog
            :open="open"
            @update:open="
                (val) => {
                    if (!val) close();
                }
            "
        >
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>{{
                        editJob ? 'Edit Job' : 'Buat Job Baru'
                    }}</DialogTitle>
                </DialogHeader>

                <form @submit.prevent="submit" class="flex flex-col gap-4 py-2">
                    <div class="flex flex-col gap-1.5">
                        <Label>Judul <span class="text-red-500">*</span></Label>
                        <Input
                            v-model="form.title"
                            placeholder="Judul job clipper"
                            maxlength="255"
                        />
                        <p
                            v-if="form.errors.title"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.title }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label>Deskripsi</Label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            maxlength="5000"
                            class="w-full resize-none rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring focus:outline-none"
                            placeholder="Instruksi untuk clipper (opsional)"
                        ></textarea>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label>Link Video Referensi</Label>
                        <Input
                            v-model="form.video_url"
                            type="url"
                            placeholder="https://youtube.com/..."
                            maxlength="500"
                        />
                        <p class="text-xs text-muted-foreground">
                            Video yang ingin diklip/dipromosikan (opsional).
                        </p>
                        <p
                            v-if="form.errors.video_url"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.video_url }}
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <Label
                                >Deadline
                                <span class="text-red-500">*</span></Label
                            >
                            <Input v-model="form.deadline" type="date" />
                            <p
                                v-if="form.errors.deadline"
                                class="text-xs text-red-500"
                            >
                                {{ form.errors.deadline }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <Label>Rate / 1.000 Views (Rp)</Label>
                            <Input
                                v-model.number="form.rate_per_thousand"
                                type="number"
                                min="0"
                                :placeholder="`Default: ${default_rate.toLocaleString('id-ID')}`"
                            />
                            <p class="text-xs text-muted-foreground">
                                Kosongkan = default toko.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label
                            >Status <span class="text-red-500">*</span></Label
                        >
                        <select
                            v-model="form.status"
                            class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="draft">Draft</option>
                            <option value="active">Aktif</option>
                            <option value="closed">Ditutup</option>
                        </select>
                    </div>
                </form>

                <DialogFooter>
                    <Button variant="ghost" @click="close">Batal</Button>
                    <Button @click="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
