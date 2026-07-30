<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { CalendarDays, Clock, Save, ShieldCheck, Users } from 'lucide-vue-next';
import { computed } from 'vue';

interface Staff {
    id: string;
    name: string;
    email: string;
    roles: string[];
}

const props = defineProps<{
    schedule: {
        is_active: boolean;
        start_time: string;
        end_time: string;
        days: number[];
        roles: string[];
        excluded_user_ids: string[];
        included_user_ids: string[];
    };
    roles: string[];
    staff: Staff[];
    warnMinutes: number;
}>();

const form = useForm({
    is_active: props.schedule.is_active,
    start_time: props.schedule.start_time,
    end_time: props.schedule.end_time,
    days: [...props.schedule.days],
    roles: [...props.schedule.roles],
    excluded_user_ids: [...props.schedule.excluded_user_ids],
    included_user_ids: [...props.schedule.included_user_ids],
});

const DAYS = [
    { value: 1, label: 'Senin' },
    { value: 2, label: 'Selasa' },
    { value: 3, label: 'Rabu' },
    { value: 4, label: 'Kamis' },
    { value: 5, label: 'Jumat' },
    { value: 6, label: 'Sabtu' },
    { value: 7, label: 'Minggu' },
];

/** Toggle sebuah nilai di dalam array form — dipakai hari, role, dan daftar akun. */
const toggle = <T,>(list: T[], value: T) => {
    const i = list.indexOf(value);
    i === -1 ? list.push(value) : list.splice(i, 1);
};

const staffInRole = (role: string) =>
    props.staff.filter((s) => s.roles.includes(role));

/** Akun yang belum tercakup role tercentang — kandidat untuk ditambahkan manual. */
const uncoveredStaff = computed(() =>
    props.staff.filter((s) => !s.roles.some((r) => form.roles.includes(r))),
);

/** Berapa akun yang benar-benar kena aturan, buat ringkasan di atas. */
const affectedCount = computed(() => {
    const covered = props.staff.filter(
        (s) =>
            s.roles.some((r) => form.roles.includes(r)) ||
            form.included_user_ids.includes(s.id),
    );
    return covered.filter((s) => !form.excluded_user_ids.includes(s.id)).length;
});

const submit = () => {
    form.put(route('login-schedule.update'), { preserveScroll: true });
};

const breadcrumbs = [
    { title: 'Manajemen Akses', href: route('users.index') },
    { title: 'Jadwal Login', href: route('login-schedule.index') },
];
</script>

<template>
    <Head title="Jadwal Login" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Jadwal Login
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Batasi jam dan hari akun staff boleh masuk. Super admin
                        selalu dikecualikan.
                    </p>
                </div>
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="px-8 shadow-lg shadow-primary/20"
                >
                    <Save class="mr-2 h-4 w-4" /> Simpan Perubahan
                </Button>
            </div>

            <!-- Status -->
            <Card data-tour="login-schedule-status">
                <CardContent class="flex flex-wrap items-center gap-4 pt-6">
                    <div class="relative inline-flex h-5 w-9 items-center">
                        <input
                            id="is_active"
                            type="checkbox"
                            v-model="form.is_active"
                            class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                        />
                        <span
                            class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                        ></span>
                    </div>
                    <div class="flex-1">
                        <Label for="is_active" class="text-base"
                            >Aturan aktif</Label
                        >
                        <p class="text-sm text-muted-foreground">
                            Kalau dimatikan, semua pengaturan di bawah tetap
                            tersimpan tapi tidak berlaku — siapa pun bisa login
                            kapan saja.
                        </p>
                    </div>
                    <span
                        v-if="form.is_active"
                        class="rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary"
                    >
                        {{ affectedCount }} akun terkena aturan
                    </span>
                </CardContent>
            </Card>

            <div
                data-tour="login-schedule-window"
                class="grid gap-6 lg:grid-cols-2"
            >
                <!-- Jam -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-lg"
                            ><Clock class="h-4 w-4 text-primary" /> Jam
                            Kerja</CardTitle
                        >
                        <CardDescription
                            >Banner peringatan muncul {{ warnMinutes }} menit
                            sebelum jam selesai, lalu user otomatis
                            dikeluarkan.</CardDescription
                        >
                    </CardHeader>
                    <CardContent class="flex flex-wrap items-end gap-4">
                        <div class="space-y-2">
                            <Label for="start_time">Mulai</Label>
                            <Input
                                id="start_time"
                                v-model="form.start_time"
                                type="time"
                                class="w-36"
                            />
                        </div>
                        <span class="pb-2 text-muted-foreground">s/d</span>
                        <div class="space-y-2">
                            <Label for="end_time">Selesai</Label>
                            <Input
                                id="end_time"
                                v-model="form.end_time"
                                type="time"
                                class="w-36"
                            />
                        </div>
                        <p
                            v-if="form.errors.end_time"
                            class="w-full text-sm text-destructive"
                        >
                            {{ form.errors.end_time }}
                        </p>
                    </CardContent>
                </Card>

                <!-- Hari -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-lg"
                            ><CalendarDays class="h-4 w-4 text-primary" />
                            Hari</CardTitle
                        >
                        <CardDescription
                            >Di hari yang tidak dicentang, akun sasaran tidak
                            bisa login sama sekali.</CardDescription
                        >
                    </CardHeader>
                    <CardContent>
                        <div class="flex flex-wrap gap-3">
                            <label
                                v-for="d in DAYS"
                                :key="d.value"
                                class="flex cursor-pointer items-center gap-2 rounded-lg border bg-muted/20 px-3 py-2 text-sm"
                            >
                                <Checkbox
                                    :model-value="form.days.includes(d.value)"
                                    @update:model-value="
                                        toggle(form.days, d.value)
                                    "
                                />
                                {{ d.label }}
                            </label>
                        </div>
                        <p
                            v-if="form.errors.days"
                            class="mt-2 text-sm text-destructive"
                        >
                            {{ form.errors.days }}
                        </p>
                    </CardContent>
                </Card>
            </div>

            <!-- Role + pengecualian -->
            <Card data-tour="login-schedule-targets">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-lg"
                        ><ShieldCheck class="h-4 w-4 text-primary" /> Role yang
                        Kena Aturan</CardTitle
                    >
                    <CardDescription
                        >Centang role, lalu tandai akun di dalamnya yang ingin
                        dikecualikan.</CardDescription
                    >
                </CardHeader>
                <CardContent class="space-y-3">
                    <div
                        v-for="role in props.roles"
                        :key="role"
                        class="rounded-lg border bg-muted/20 p-4"
                    >
                        <label
                            class="flex cursor-pointer items-center gap-2 font-medium"
                        >
                            <Checkbox
                                :model-value="form.roles.includes(role)"
                                @update:model-value="toggle(form.roles, role)"
                            />
                            {{ role }}
                            <span class="text-xs text-muted-foreground"
                                >({{ staffInRole(role).length }} akun)</span
                            >
                        </label>

                        <div
                            v-if="form.roles.includes(role)"
                            class="mt-3 border-l-2 border-primary/30 pl-4"
                        >
                            <p
                                class="mb-2 text-[11px] font-bold text-muted-foreground uppercase"
                            >
                                Dikecualikan
                            </p>
                            <p
                                v-if="!staffInRole(role).length"
                                class="text-sm text-muted-foreground"
                            >
                                Belum ada akun dengan role ini.
                            </p>
                            <div v-else class="flex flex-wrap gap-3">
                                <label
                                    v-for="s in staffInRole(role)"
                                    :key="`${role}-${s.id}`"
                                    class="flex cursor-pointer items-center gap-2 rounded-md border bg-background px-3 py-1.5 text-sm"
                                >
                                    <Checkbox
                                        :model-value="
                                            form.excluded_user_ids.includes(
                                                s.id,
                                            )
                                        "
                                        @update:model-value="
                                            toggle(form.excluded_user_ids, s.id)
                                        "
                                    />
                                    {{ s.name }}
                                    <span
                                        class="text-xs text-muted-foreground"
                                        >{{ s.email }}</span
                                    >
                                </label>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Akun tambahan -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-lg"
                        ><Users class="h-4 w-4 text-primary" /> Akun Lain yang
                        Kena Aturan</CardTitle
                    >
                    <CardDescription
                        >Akun staff di luar role yang dicentang di atas, kalau
                        mau ikut dijadwalkan.</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <p
                        v-if="!uncoveredStaff.length"
                        class="text-sm text-muted-foreground"
                    >
                        Semua akun staff sudah tercakup role di atas.
                    </p>
                    <div v-else class="flex flex-wrap gap-3">
                        <label
                            v-for="s in uncoveredStaff"
                            :key="s.id"
                            class="flex cursor-pointer items-center gap-2 rounded-md border bg-muted/20 px-3 py-1.5 text-sm"
                        >
                            <Checkbox
                                :model-value="
                                    form.included_user_ids.includes(s.id)
                                "
                                @update:model-value="
                                    toggle(form.included_user_ids, s.id)
                                "
                            />
                            {{ s.name }}
                            <span class="text-xs text-muted-foreground"
                                >{{ s.roles.join(', ') }} · {{ s.email }}</span
                            >
                        </label>
                    </div>
                </CardContent>
            </Card>
        </form>
    </AppLayout>
</template>
