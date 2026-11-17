<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    getNotificationPermission,
    playNotificationChime,
    registerServiceWorkerAndPush,
    showTestNotification,
} from '@/lib/chatNotification';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    Activity,
    AlertTriangle,
    Bell,
    BellRing,
    CheckCircle2,
    Eye,
    EyeOff,
    Info,
    KeyRound,
    Loader2,
    MessagesSquare,
    Radio,
    Send,
    ShieldAlert,
    Users,
    Volume2,
    Wifi,
    XCircle,
} from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';

interface Settings {
    chat_enabled: boolean;
    chat_guest_enabled: boolean;
    pusher_enabled: boolean;
    pusher_app_id: string;
    pusher_app_key: string;
    pusher_app_secret: string;
    pusher_app_cluster: string;
    chat_idle_close_hours: number;
    chat_guest_cookie_days: number;
    chat_notif_target: 'staff_only' | 'staff_and_customer';
    webpush_enabled: boolean;
    webpush_vapid_public_key: string;
}

const props = defineProps<{ settings: Settings }>();

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);

const form = useForm({
    chat_enabled: props.settings.chat_enabled,
    chat_guest_enabled: props.settings.chat_guest_enabled,
    pusher_enabled: props.settings.pusher_enabled,
    pusher_app_id: props.settings.pusher_app_id,
    pusher_app_key: props.settings.pusher_app_key,
    pusher_app_secret: props.settings.pusher_app_secret,
    pusher_app_cluster: props.settings.pusher_app_cluster || 'ap1',
    chat_idle_close_hours: props.settings.chat_idle_close_hours ?? 24,
    chat_guest_cookie_days: props.settings.chat_guest_cookie_days ?? 30,
    chat_notif_target: props.settings.chat_notif_target || 'staff_only',
    webpush_enabled: props.settings.webpush_enabled,
    webpush_vapid_public_key: props.settings.webpush_vapid_public_key || '',
});

const showSecret = ref(false);
const testingPusher = ref(false);
const pusherTestResult = ref<{ success: boolean; message: string } | null>(null);

const testPusherConnection = async () => {
    testingPusher.value = true;
    pusherTestResult.value = null;
    try {
        const { data } = await axios.post(route('admin-settings.notification.test-pusher'), {
            pusher_app_id: form.pusher_app_id,
            pusher_app_key: form.pusher_app_key,
            pusher_app_secret: form.pusher_app_secret,
            pusher_app_cluster: form.pusher_app_cluster,
        });
        pusherTestResult.value = data;
        if (data.success) {
            toast.success(data.message);
        } else {
            toast.error(data.message);
        }
    } catch (err: any) {
        const msg = err.response?.data?.message || 'Gagal menghubungi endpoint uji coba Pusher.';
        pusherTestResult.value = { success: false, message: msg };
        toast.error(msg);
    } finally {
        testingPusher.value = false;
    }
};

const browserPerm = ref<'granted' | 'denied' | 'default' | 'unsupported'>('default');
const testingBrowserNotif = ref(false);
const testingServerPush = ref(false);

onMounted(() => {
    browserPerm.value = getNotificationPermission();
});

const testChime = async () => {
    await playNotificationChime();
    toast.info('Suara denting chat sintetis berhasil dibunyikan.');
};

const testBrowserNotification = async () => {
    testingBrowserNotif.value = true;
    try {
        const ok = await showTestNotification(
            'Uji Coba Notifikasi — Jaya PC Jakarta',
            'Notifikasi pop-up desktop dan denting suara Anda berfungsi dengan baik.',
        );
        browserPerm.value = getNotificationPermission();

        if (ok) {
            toast.success('Pop-up notifikasi desktop & nada denting berhasil diuji!');
            if (form.webpush_vapid_public_key) {
                await registerServiceWorkerAndPush(form.webpush_vapid_public_key);
            }
        } else {
            if (browserPerm.value === 'denied') {
                toast.error('Izin notifikasi diblokir browser. Buka setelan izin situs di URL bar browser lalu ubah ke Allow/Izinkan.');
            } else if (browserPerm.value === 'unsupported') {
                toast.error('Browser ini tidak mendukung Notification API.');
            } else {
                toast.warning('Izin notifikasi belum disetujui pengguna.');
            }
        }
    } finally {
        testingBrowserNotif.value = false;
    }
};

const testServerPush = async () => {
    testingServerPush.value = true;
    try {
        if (form.webpush_vapid_public_key) {
            await registerServiceWorkerAndPush(form.webpush_vapid_public_key);
        }
        const { data } = await axios.post(route('admin-settings.notification.test-push'));
        if (data.success) {
            toast.success(data.message);
        } else {
            toast.error(data.message);
        }
    } catch (err: any) {
        const msg = err.response?.data?.message || 'Gagal mengirim Web Push dari server.';
        toast.error(msg);
    } finally {
        testingServerPush.value = false;
    }
};

const submit = () => {
    form.put(route('admin-settings.notification.update'), {
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Pengaturan notifikasi berhasil diperbarui.');
        },
    });
};

const breadcrumbs = [
    { title: 'Setelan', href: route('admin-settings.profile.index') },
    { title: 'Notifikasi & Chat', href: route('admin-settings.notification.index') },
];
</script>

<template>
    <Head title="Setelan Notifikasi & Chat" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex max-w-4xl flex-1 flex-col gap-6 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Notifikasi & Realtime Chat</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Atur koneksi WebSocket Pusher untuk obrolan langsung, cakupan target notifikasi, serta notifikasi Web Push browser.
                </p>
            </div>

            <!-- Flash Alert -->
            <div
                v-if="flash.success"
                class="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
            >
                <CheckCircle2 class="size-4 shrink-0 text-emerald-600" />
                <span>{{ flash.success }}</span>
            </div>
            <div
                v-if="flash.error"
                class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
            >
                <XCircle class="size-4 shrink-0 text-red-600" />
                <span>{{ flash.error }}</span>
            </div>

            <form @submit.prevent="submit" class="flex flex-col gap-6">
                <!-- ── 0. Saklar Layanan Chat ── -->
                <div class="flex flex-col gap-5 rounded-xl border bg-card p-6 shadow-sm">
                    <div class="flex items-center justify-between border-b pb-3">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <MessagesSquare class="size-5" />
                            </div>
                            <div>
                                <h2 class="text-base font-semibold">Layanan Live Chat</h2>
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        form.chat_enabled
                                            ? 'Tombol chat tampil di toko. Pelanggan bisa mengirim pesan, dan staf membalas dari menu Chat Pelanggan.'
                                            : 'Semua tombol chat di toko disembunyikan dan pelanggan tidak bisa mengirim pesan. Riwayat chat tetap tersimpan.'
                                    }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <Label for="chat_enabled_toggle" class="text-xs font-medium cursor-pointer">
                                {{ form.chat_enabled ? 'Aktif' : 'Nonaktif' }}
                            </Label>
                            <Switch
                                id="chat_enabled_toggle"
                                :checked="form.chat_enabled"
                                @update:checked="(val: boolean) => (form.chat_enabled = val)"
                            />
                        </div>
                    </div>

                    <!-- Chat Tamu -->
                    <div v-if="form.chat_enabled" class="flex items-center justify-between pt-1">
                        <div class="space-y-0.5">
                            <h3 class="text-sm font-semibold">Izinkan Chat Tamu (Tanpa Login)</h3>
                            <p class="text-xs text-muted-foreground max-w-xl">
                                {{
                                    form.chat_guest_enabled
                                        ? 'Pengunjung tanpa akun bisa chat cukup dengan mengisi nama dan lolos verifikasi Cloudflare Turnstile.'
                                        : 'Pengunjung tanpa akun diarahkan untuk login atau menghubungi WhatsApp toko. Hanya pelanggan login yang bisa chat.'
                                }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <Label for="chat_guest_toggle" class="text-xs font-medium cursor-pointer">
                                {{ form.chat_guest_enabled ? 'Aktif' : 'Nonaktif' }}
                            </Label>
                            <Switch
                                id="chat_guest_toggle"
                                :checked="form.chat_guest_enabled"
                                @update:checked="(val: boolean) => (form.chat_guest_enabled = val)"
                            />
                        </div>
                    </div>

                    <!-- Batas Waktu Sesi -->
                    <div v-if="form.chat_enabled" class="grid gap-4 border-t pt-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="chat_idle_close_hours" class="text-sm font-semibold">Tutup otomatis kalau pelanggan diam (jam)</Label>
                            <Input
                                id="chat_idle_close_hours"
                                v-model.number="form.chat_idle_close_hours"
                                type="number"
                                min="0"
                                max="720"
                                inputmode="numeric"
                            />
                            <p class="text-xs text-muted-foreground">
                                Dihitung dari balasan staf terakhir. Sesi yang masih menunggu balasan staf tidak ditutup. Isi 0 untuk mematikan.
                            </p>
                            <p v-if="form.errors.chat_idle_close_hours" class="text-xs text-destructive">{{ form.errors.chat_idle_close_hours }}</p>
                        </div>
                        <div v-if="form.chat_guest_enabled" class="space-y-1.5">
                            <Label for="chat_guest_cookie_days" class="text-sm font-semibold">Ingat chat tamu selama (hari)</Label>
                            <Input
                                id="chat_guest_cookie_days"
                                v-model.number="form.chat_guest_cookie_days"
                                type="number"
                                min="1"
                                max="365"
                                inputmode="numeric"
                            />
                            <p class="text-xs text-muted-foreground">
                                Lewat dari ini, browser tamu lupa riwayat chatnya. Berlaku untuk sesi tamu yang dimulai setelah disimpan.
                            </p>
                            <p v-if="form.errors.chat_guest_cookie_days" class="text-xs text-destructive">{{ form.errors.chat_guest_cookie_days }}</p>
                        </div>
                    </div>
                </div>

                <!-- ── 1. Target Notifikasi ── -->
                <div class="flex flex-col gap-5 rounded-xl border bg-card p-6 shadow-sm">
                    <div class="flex items-center gap-3 border-b pb-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <Users class="size-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold">Sasaran Notifikasi Pesan</h2>
                            <p class="text-xs text-muted-foreground">Tentukan siapa saja yang menerima notifikasi denting & pop-up saat ada pesan baru.</p>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <!-- Pilihan 1: Hanya Staf -->
                        <label
                            class="relative flex cursor-pointer flex-col gap-2 rounded-lg border p-4 transition-all hover:bg-muted/50"
                            :class="form.chat_notif_target === 'staff_only' ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-border'"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-semibold text-foreground">Hanya Staf Admin & Sales</span>
                                <input
                                    type="radio"
                                    value="staff_only"
                                    v-model="form.chat_notif_target"
                                    class="text-primary focus:ring-primary"
                                />
                            </div>
                            <p class="text-xs text-muted-foreground">
                                <strong>Rekomendasi saat ini:</strong> Hanya staf internal yang mendapatkan notifikasi saat pelanggan mengirim pesan atau membuka chat baru.
                            </p>
                        </label>

                        <!-- Pilihan 2: Staf & Pelanggan -->
                        <label
                            class="relative flex cursor-pointer flex-col gap-2 rounded-lg border p-4 transition-all hover:bg-muted/50"
                            :class="form.chat_notif_target === 'staff_and_customer' ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-border'"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-semibold text-foreground">Staf dan Pelanggan</span>
                                <input
                                    type="radio"
                                    value="staff_and_customer"
                                    v-model="form.chat_notif_target"
                                    class="text-primary focus:ring-primary"
                                />
                            </div>
                            <p class="text-xs text-muted-foreground">
                                Staf mendapatkan notifikasi dari pelanggan, dan pelanggan juga akan menerima pemberitahuan browser saat admin membalas chat.
                            </p>
                        </label>
                    </div>
                </div>

                <!-- ── 2. Konfigurasi Pusher WebSocket ── -->
                <div class="flex flex-col gap-5 rounded-xl border bg-card p-6 shadow-sm">
                    <div class="flex items-center justify-between border-b pb-3">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <Radio class="size-5" />
                            </div>
                            <div>
                                <h2 class="text-base font-semibold">Pusher WebSocket Realtime</h2>
                                <p class="text-xs text-muted-foreground">Transmisi pesan real-time instan tanpa menunggu polling HTTP.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <Label for="pusher_toggle" class="text-xs font-medium cursor-pointer">
                                {{ form.pusher_enabled ? 'Aktif' : 'Nonaktif' }}
                            </Label>
                            <Switch
                                id="pusher_toggle"
                                :checked="form.pusher_enabled"
                                @update:checked="(val: boolean) => (form.pusher_enabled = val)"
                            />
                        </div>
                    </div>

                    <!-- Info / Warning Box Resilience / Fallback -->
                    <div class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50/80 p-3.5 text-xs text-amber-900">
                        <AlertTriangle class="size-4 shrink-0 text-amber-600 mt-0.5" />
                        <div>
                            <strong class="font-semibold text-amber-950">Fitur Auto-Fallback Aktif:</strong> Jika Pusher diaktifkan namun koneksi internet pengguna terputus atau limit kuota Pusher tercapai, sistem secara otomatis beralih (<em>fallback</em>) ke mode polling standar tanpa mengganggu kelancaran chat.
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2" :class="{ 'opacity-60 pointer-events-none': !form.pusher_enabled }">
                        <div class="flex flex-col gap-1.5">
                            <Label for="pusher_app_id" class="text-xs font-semibold">App ID</Label>
                            <Input
                                id="pusher_app_id"
                                v-model="form.pusher_app_id"
                                placeholder="Contoh: 1234567"
                            />
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <Label for="pusher_app_key" class="text-xs font-semibold">App Key</Label>
                            <Input
                                id="pusher_app_key"
                                v-model="form.pusher_app_key"
                                placeholder="Contoh: 8a7b6c5d4e..."
                            />
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <Label for="pusher_app_secret" class="text-xs font-semibold">App Secret</Label>
                            <div class="relative">
                                <Input
                                    id="pusher_app_secret"
                                    :type="showSecret ? 'text' : 'password'"
                                    v-model="form.pusher_app_secret"
                                    placeholder="Masukkan App Secret"
                                    class="pr-10"
                                />
                                <button
                                    type="button"
                                    class="absolute inset-y-0 right-0 flex items-center px-3 text-muted-foreground hover:text-foreground"
                                    @click="showSecret = !showSecret"
                                    tabindex="-1"
                                >
                                    <component :is="showSecret ? EyeOff : Eye" class="size-4" />
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <Label for="pusher_app_cluster" class="text-xs font-semibold">Cluster</Label>
                            <Input
                                id="pusher_app_cluster"
                                v-model="form.pusher_app_cluster"
                                placeholder="ap1 (Asia Pacific - Singapore)"
                            />
                        </div>
                    </div>

                    <!-- Tombol Uji Coba Pusher -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2">
                        <div class="flex items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="gap-1.5"
                                :disabled="testingPusher || !form.pusher_enabled"
                                @click="testPusherConnection"
                            >
                                <Loader2 v-if="testingPusher" class="size-3.5 animate-spin" />
                                <Wifi v-else class="size-3.5" />
                                <span>Test Koneksi Pusher</span>
                            </Button>
                        </div>

                        <!-- Status Test Result -->
                        <div v-if="pusherTestResult" class="flex items-center gap-1.5 text-xs font-medium" :class="pusherTestResult.success ? 'text-emerald-700' : 'text-red-600'">
                            <component :is="pusherTestResult.success ? CheckCircle2 : XCircle" class="size-3.5 shrink-0" />
                            <span>{{ pusherTestResult.message }}</span>
                        </div>
                    </div>
                </div>

                <!-- ── 3. Web Push & Notifikasi Browser ── -->
                <div class="flex flex-col gap-5 rounded-xl border bg-card p-6 shadow-sm">
                    <div class="flex items-center justify-between border-b pb-3">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <Bell class="size-5" />
                            </div>
                            <div>
                                <h2 class="text-base font-semibold">Notifikasi Desktop & Browser</h2>
                                <p class="text-xs text-muted-foreground">Pop-up Action Center OS Windows/macOS, denting suara audio, dan Service Worker.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <Label for="webpush_toggle" class="text-xs font-medium cursor-pointer">
                                {{ form.webpush_enabled ? 'Aktif' : 'Nonaktif' }}
                            </Label>
                            <Switch
                                id="webpush_toggle"
                                :checked="form.webpush_enabled"
                                @update:checked="(val: boolean) => (form.webpush_enabled = val)"
                            />
                        </div>
                    </div>

                    <!-- Status Izin Notifikasi Browser Saat Ini -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-lg border p-3.5 bg-muted/30">
                        <div class="flex items-center gap-2.5">
                            <span class="text-xs font-semibold">Status Izin Browser:</span>
                            <span
                                v-if="browserPerm === 'granted'"
                                class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700"
                            >
                                <CheckCircle2 class="size-3.5" />
                                Diizinkan (Granted)
                            </span>
                            <span
                                v-else-if="browserPerm === 'denied'"
                                class="inline-flex items-center gap-1 rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700"
                            >
                                <XCircle class="size-3.5" />
                                Diblokir oleh Browser (Denied)
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700"
                            >
                                <AlertTriangle class="size-3.5" />
                                Belum Diminta / Default
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-8 gap-1.5 text-xs"
                                :disabled="testingBrowserNotif"
                                @click="testBrowserNotification"
                            >
                                <Loader2 v-if="testingBrowserNotif" class="size-3.5 animate-spin" />
                                <BellRing v-else class="size-3.5 text-primary" />
                                <span>Uji Pop-up & Denting</span>
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-8 gap-1.5 text-xs"
                                :disabled="testingServerPush || !form.webpush_enabled"
                                @click="testServerPush"
                            >
                                <Loader2 v-if="testingServerPush" class="size-3.5 animate-spin" />
                                <Send v-else class="size-3.5 text-primary" />
                                <span>Test Web Push (Server)</span>
                            </Button>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="flex flex-col gap-1.5">
                            <Label for="vapid_public_key" class="text-xs font-semibold">VAPID Public Key</Label>
                            <Input
                                id="vapid_public_key"
                                v-model="form.webpush_vapid_public_key"
                                placeholder="Dihasilkan otomatis dari perintah artisan webpush:vapid"
                            />
                            <p class="text-[11px] text-muted-foreground">Digunakan oleh Service Worker browser untuk memvalidasi payload push dari server.</p>
                        </div>

                        <div class="flex flex-col justify-end gap-2">
                            <Label class="text-xs font-semibold">Uji Coba Suara Chime</Label>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="w-fit gap-1.5 text-xs"
                                @click="testChime"
                            >
                                <Volume2 class="size-3.5" />
                                <span>Uji Suara Denting Saja</span>
                            </Button>
                            <p class="text-[11px] text-muted-foreground">Mainkan nada denting sintetis 2-frekuensi via Web Audio API.</p>
                        </div>
                    </div>

                    <!-- Panduan Troubleshooting Sistem Operasi & Browser -->
                    <div class="rounded-lg border border-border bg-muted/40 p-3.5 text-[11px] text-muted-foreground space-y-1.5">
                        <p class="font-medium text-foreground">Panduan jika Notifikasi Tidak Muncul:</p>
                        <ul class="list-disc list-inside space-y-1 pl-1">
                            <li><strong>Windows 10 / 11:</strong> Buka <em>Settings > System > Notifications</em>, pastikan notifikasi untuk browser Anda (Google Chrome, Microsoft Edge, atau Brave) aktif, dan fitur <em>Focus Assist / Do Not Disturb</em> tidak sedang membisukan banner.</li>
                            <li><strong>macOS:</strong> Buka <em>System Settings > Notifications > [Browser]</em>, pastikan opsi <em>Allow Notifications</em> dalam posisi aktif dan mode <em>Focus / Do Not Disturb</em> dimatikan.</li>
                            <li><strong>Izin Situs Browser:</strong> Klik ikon setelan atau gembok di sebelah kiri kolom URL browser, lalu pastikan opsi <em>Notifikasi</em> diatur ke <em>Izinkan (Allow)</em>.</li>
                            <li><strong>Perilaku Tab Chat:</strong> Pop-up desktop otomatis dikirim saat tab chat sedang di-minimize atau Anda sedang membuka tab/aplikasi lain agar tidak menumpuk saat sedang aktif mengetik balasan.</li>
                        </ul>
                    </div>
                </div>

                <!-- Tombol Submit Form -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <Button type="submit" :disabled="form.processing" class="min-w-32">
                        <Loader2 v-if="form.processing" class="mr-2 size-4 animate-spin" />
                        <span>Simpan Perubahan</span>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
