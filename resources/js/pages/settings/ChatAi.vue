<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    Bot,
    CheckCircle,
    Eye,
    EyeOff,
    Key,
    Loader2,
    MessageSquareWarning,
    ShieldCheck,
    Thermometer,
    ThumbsDown,
    ThumbsUp,
    XCircle,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface RolePermission {
    enabled: boolean;
    can_read: boolean;
    can_create: boolean;
    can_edit: boolean;
    can_delete: boolean;
    can_analyze: boolean;
}

interface Settings {
    chat_ai_enabled: boolean;
    chat_ai_provider: string;
    chat_ai_api_key_tail: string;
    chat_ai_base_url: string;
    chat_ai_model: string;
    chat_ai_temperature: number;
    chat_ai_role_permissions: Record<string, RolePermission>;
}

interface Feedback {
    up: number;
    down: number;
    recentDown: {
        id: string;
        question: string;
        answer: string;
        user: string;
        at: string;
    }[];
}

const props = defineProps<{ settings: Settings; feedback: Feedback }>();

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);

const modelOptions: Record<string, { label: string; value: string }[]> = {
    gemini: [
        { label: 'Gemini 3.5 Flash', value: 'gemini-3.5-flash' },
        { label: 'Gemini 3.1 Flash Lite', value: 'gemini-3.1-flash-lite' },
        { label: 'Gemini 3.0 Pro Preview', value: 'gemini-3.1-pro-preview' },
        { label: 'Gemini 2.5 Flash', value: 'gemini-2.5-flash' },
        { label: 'Gemini 2.5 Pro', value: 'gemini-2.5-pro' },
        { label: 'Gemini 2.0 Pro', value: 'gemini-2.0-pro-exp-02-05' },
        { label: 'Gemini 2.0 Flash', value: 'gemini-2.0-flash' },
        { label: 'Gemini 1.5 Pro', value: 'gemini-1.5-pro' },
        { label: 'Gemini 1.5 Flash', value: 'gemini-1.5-flash' },
    ],
    openai: [
        { label: 'GPT-4o', value: 'gpt-4o' },
        { label: 'GPT-4o Mini', value: 'gpt-4o-mini' },
        { label: 'GPT-4 Turbo', value: 'gpt-4-turbo' },
    ],
    claude: [
        { label: 'Claude Sonnet 4.6', value: 'claude-sonnet-4-6' },
        { label: 'Claude Haiku 4.5', value: 'claude-haiku-4-5-20251001' },
        { label: 'Claude Opus 4.8', value: 'claude-opus-4-8' },
    ],
    deepseek: [
        { label: 'DeepSeek Chat', value: 'deepseek-chat' },
    ],
};

const roles: { key: string; label: string; badge: string }[] = [
    {
        key: 'superadmin',
        label: 'Superadmin',
        badge: 'bg-red-100 text-red-700',
    },
    { key: 'admin', label: 'Admin', badge: 'bg-blue-100 text-blue-700' },
    { key: 'sales', label: 'Sales', badge: 'bg-green-100 text-green-700' },
    { key: 'user', label: 'User', badge: 'bg-gray-100 text-gray-600' },
];

const capabilities: { key: keyof RolePermission; label: string }[] = [
    { key: 'can_read', label: 'Baca' },
    { key: 'can_analyze', label: 'Analisis' },
    { key: 'can_create', label: 'Tambah' },
    { key: 'can_edit', label: 'Edit' },
    { key: 'can_delete', label: 'Hapus' },
];

const defaultRolePerms: Record<string, RolePermission> = {
    superadmin: {
        enabled: true,
        can_read: true,
        can_create: true,
        can_edit: true,
        can_delete: true,
        can_analyze: true,
    },
    admin: {
        enabled: true,
        can_read: true,
        can_create: false,
        can_edit: false,
        can_delete: false,
        can_analyze: true,
    },
    sales: {
        enabled: true,
        can_read: true,
        can_create: false,
        can_edit: false,
        can_delete: false,
        can_analyze: false,
    },
    user: {
        enabled: false,
        can_read: false,
        can_create: false,
        can_edit: false,
        can_delete: false,
        can_analyze: false,
    },
};

// Merge default dengan saved — deep merge per role agar tidak overwrite semua key
function mergeRolePerms(
    saved: Record<string, RolePermission>,
): Record<string, RolePermission> {
    const result: Record<string, RolePermission> = {};
    for (const roleKey of Object.keys(defaultRolePerms)) {
        result[roleKey] = {
            ...defaultRolePerms[roleKey],
            ...(saved[roleKey] ?? {}),
        };
    }
    return result;
}

const form = useForm({
    chat_ai_enabled: props.settings.chat_ai_enabled ?? false,
    chat_ai_provider: props.settings.chat_ai_provider ?? 'gemini',
    chat_ai_api_key: '',
    chat_ai_model: props.settings.chat_ai_model ?? 'gemini-2.5-flash',
    chat_ai_base_url: props.settings.chat_ai_base_url ?? '',
    chat_ai_temperature: props.settings.chat_ai_temperature ?? 0.7,
    chat_ai_role_permissions: mergeRolePerms(
        props.settings.chat_ai_role_permissions ?? {},
    ),
});

watch(
    () => form.chat_ai_provider,
    (newProvider) => {
        const models = modelOptions[newProvider] ?? [];
        form.chat_ai_model = models[0]?.value ?? '';
    },
);

const showKey = ref(false);
const testState = ref<'idle' | 'loading' | 'success' | 'error'>('idle');
const testMsg = ref('');

const currentModels = computed(() => modelOptions[form.chat_ai_provider] ?? []);

const hasStoredKey = computed(() => !!props.settings.chat_ai_api_key_tail);

async function testConnection() {
    testState.value = 'loading';
    testMsg.value = '';
    try {
        const { data } = await axios.post(
            route('admin-settings.chat-ai.test'),
            {
                provider: form.chat_ai_provider,
                api_key: form.chat_ai_api_key,
                model: form.chat_ai_model,
                base_url: form.chat_ai_base_url,
            },
        );
        testState.value = data.success ? 'success' : 'error';
        testMsg.value = data.message;
    } catch (e: any) {
        testState.value = 'error';
        testMsg.value = e.response?.data?.message ?? 'Koneksi gagal.';
    }
}

function updatePerm(
    roleKey: string,
    permKey: keyof RolePermission,
    val: boolean,
) {
    // Replace seluruh object agar Inertia useForm mendeteksi perubahan
    form.chat_ai_role_permissions = {
        ...form.chat_ai_role_permissions,
        [roleKey]: {
            ...form.chat_ai_role_permissions[roleKey],
            [permKey]: val,
        },
    };
}

function toggleRoleEnabled(roleKey: string, val: boolean) {
    const updated = { ...form.chat_ai_role_permissions[roleKey], enabled: val };
    if (!val) {
        updated.can_read =
            updated.can_create =
            updated.can_edit =
            updated.can_delete =
            updated.can_analyze =
                false;
    }
    form.chat_ai_role_permissions = {
        ...form.chat_ai_role_permissions,
        [roleKey]: updated,
    };
}

const submit = () => {
    form.put(route('admin-settings.chat-ai.update'), { preserveScroll: true });
};

const breadcrumbs = [
    { title: 'Setelan', href: route('admin-settings.profile.index') },
    { title: 'Chat AI', href: route('admin-settings.chat-ai.index') },
];

const providerLabels: Record<string, string> = {
    gemini: 'Google Gemini',
    openai: 'OpenAI (ChatGPT)',
    claude: 'Claude (Anthropic)',
    deepseek: 'DeepSeek',
    custom: 'Kompatibel OpenAI (custom)',
};
</script>

<template>
    <Head title="Setelan Chat AI" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex max-w-3xl flex-1 flex-col gap-6 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Chat AI</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Konfigurasi asisten AI untuk panel admin. AI dapat membaca
                    data, menganalisis, dan membantu mengelola toko.
                </p>
            </div>

            <!-- Flash messages -->
            <div
                v-if="flash.success"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            >
                {{ flash.success }}
            </div>
            <div
                v-if="flash.error"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600"
            >
                {{ flash.error }}
            </div>

            <!-- ── Section 1: Konfigurasi Provider ── -->
            <div
                class="flex flex-col gap-5 rounded-xl border bg-card p-6"
                data-tour="chat-ai-provider"
            >
                <div class="flex items-center gap-3 border-b pb-2">
                    <div
                        class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10"
                    >
                        <Bot class="h-5 w-5 text-primary" />
                    </div>
                    <div>
                        <p class="text-sm font-semibold">
                            Konfigurasi Provider
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Pilih layanan AI dan masukkan API key
                        </p>
                    </div>
                    <div class="ml-auto flex items-center gap-2">
                        <span class="text-sm text-muted-foreground"
                            >Aktifkan Chat AI</span
                        >
                        <div class="relative inline-flex h-5 w-9 items-center">
                            <input
                                type="checkbox"
                                v-model="form.chat_ai_enabled"
                                class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                            />
                            <span
                                class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                            ></span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <!-- Provider -->
                    <div class="flex flex-col gap-1.5">
                        <Label>Provider AI</Label>
                        <Select v-model="form.chat_ai_provider">
                            <SelectTrigger>
                                <SelectValue
                                    :placeholder="
                                        providerLabels[form.chat_ai_provider] ??
                                        'Pilih provider'
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value="gemini"
                                        >Google Gemini</SelectItem
                                    >
                                    <SelectItem value="openai"
                                        >OpenAI (ChatGPT)</SelectItem
                                    >
                                    <SelectItem value="claude"
                                        >Claude (Anthropic)</SelectItem
                                    >
                                    <SelectItem value="deepseek"
                                        >DeepSeek</SelectItem
                                    >
                                    <SelectItem value="custom"
                                        >Kompatibel OpenAI (custom)</SelectItem
                                    >
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>

                    <!-- Model -->
                    <div class="flex flex-col gap-1.5">
                        <Label for="chat-ai-model">Model</Label>
                        <Input
                            v-if="form.chat_ai_provider === 'custom'"
                            id="chat-ai-model"
                            v-model="form.chat_ai_model"
                            placeholder="contoh: deepseek-v4.1-flash"
                        />
                        <Select v-else v-model="form.chat_ai_model">
                            <SelectTrigger>
                                <SelectValue placeholder="Pilih model" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem
                                        v-for="m in currentModels"
                                        :key="m.value"
                                        :value="m.value"
                                        >{{ m.label }}</SelectItem
                                    >
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>

                    <div
                        v-if="form.chat_ai_provider === 'custom'"
                        class="flex flex-col gap-1.5 sm:col-span-2"
                    >
                        <Label for="chat-ai-base-url">Base URL</Label>
                        <Input
                            id="chat-ai-base-url"
                            v-model="form.chat_ai_base_url"
                            type="url"
                            placeholder="https://ai.helipod.io/v1"
                        />
                        <p class="text-xs text-muted-foreground">
                            Alamat API yang formatnya sama dengan OpenAI.
                            Akhiran /chat/completions boleh ditulis atau tidak.
                        </p>
                        <p
                            v-if="form.errors.chat_ai_base_url"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.chat_ai_base_url }}
                        </p>
                    </div>
                </div>

                <!-- API Key -->
                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center gap-2">
                        <Key class="h-4 w-4 text-muted-foreground" />
                        <Label>API Key</Label>
                        <span
                            v-if="hasStoredKey"
                            class="rounded-full bg-green-50 px-2 py-0.5 text-xs text-green-600"
                        >
                            Key tersimpan (…{{ settings.chat_ai_api_key_tail }}),
                            kosongkan untuk mempertahankan
                        </span>
                    </div>
                    <div class="relative">
                        <Input
                            v-model="form.chat_ai_api_key"
                            :type="showKey ? 'text' : 'password'"
                            :placeholder="
                                hasStoredKey
                                    ? '••••••••••••••••'
                                    : 'Masukkan API key...'
                            "
                            class="pr-10"
                        />
                        <button
                            type="button"
                            class="absolute top-1/2 right-3 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                            @click="showKey = !showKey"
                        >
                            <EyeOff v-if="showKey" class="h-4 w-4" />
                            <Eye v-else class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <!-- Temperature -->
                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center gap-2">
                        <Thermometer class="h-4 w-4 text-muted-foreground" />
                        <Label
                            >Temperature:
                            <span class="font-mono font-semibold">{{
                                form.chat_ai_temperature
                            }}</span></Label
                        >
                    </div>
                    <input
                        v-model.number="form.chat_ai_temperature"
                        type="range"
                        min="0"
                        max="1"
                        step="0.1"
                        class="w-full cursor-pointer accent-primary"
                    />
                    <div
                        class="flex justify-between text-xs text-muted-foreground"
                    >
                        <span>0.0 — Presisi</span>
                        <span>1.0 — Kreatif</span>
                    </div>
                </div>

                <!-- Test Koneksi -->
                <div class="flex items-center gap-3 border-t pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="testState === 'loading'"
                        @click="testConnection"
                    >
                        <Loader2
                            v-if="testState === 'loading'"
                            class="mr-2 h-4 w-4 animate-spin"
                        />
                        Test Koneksi
                    </Button>
                    <span
                        v-if="testState === 'success'"
                        class="flex items-center gap-1.5 text-sm text-green-600"
                    >
                        <CheckCircle class="h-4 w-4" /> {{ testMsg }}
                    </span>
                    <span
                        v-if="testState === 'error'"
                        class="flex items-center gap-1.5 text-sm text-red-600"
                    >
                        <XCircle class="h-4 w-4" /> {{ testMsg }}
                    </span>
                </div>
            </div>

            <!-- ── Section 2: Permission per Role ── -->
            <div
                class="flex flex-col gap-4 rounded-xl border bg-card p-6"
                data-tour="chat-ai-permissions"
            >
                <div class="flex items-center gap-3 border-b pb-2">
                    <div
                        class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10"
                    >
                        <ShieldCheck class="h-5 w-5 text-primary" />
                    </div>
                    <div>
                        <p class="text-sm font-semibold">
                            Akses & Izin per Role
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Atur siapa yang boleh menggunakan Chat AI dan apa
                            saja yang dapat dilakukan. Batasan ini berlaku di
                            atas izin Hak Akses yang sudah ada.
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b">
                                <th
                                    class="w-32 py-2 pr-4 text-left font-medium text-muted-foreground"
                                >
                                    Role
                                </th>
                                <th
                                    class="px-3 py-2 text-center font-medium text-muted-foreground"
                                >
                                    Aktif
                                </th>
                                <th
                                    v-for="cap in capabilities"
                                    :key="cap.key"
                                    class="px-3 py-2 text-center font-medium text-muted-foreground"
                                >
                                    {{ cap.label }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="role in roles"
                                :key="role.key"
                                class="border-b last:border-0"
                            >
                                <td class="py-3 pr-4">
                                    <span
                                        :class="[
                                            'rounded-full px-2 py-0.5 text-xs font-semibold',
                                            role.badge,
                                        ]"
                                    >
                                        {{ role.label }}
                                    </span>
                                </td>
                                <!-- Toggle Aktif -->
                                <td class="px-3 py-3 text-center">
                                    <div
                                        class="relative inline-flex h-5 w-9 items-center justify-center"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="
                                                form.chat_ai_role_permissions[
                                                    role.key
                                                ]?.enabled ?? false
                                            "
                                            class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                                            @change="
                                                (e) =>
                                                    toggleRoleEnabled(
                                                        role.key,
                                                        (
                                                            e.target as HTMLInputElement
                                                        ).checked,
                                                    )
                                            "
                                        />
                                        <span
                                            class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                                        ></span>
                                    </div>
                                </td>
                                <!-- Kapabilitas -->
                                <td
                                    v-for="cap in capabilities"
                                    :key="cap.key"
                                    class="px-3 py-3 text-center"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="
                                            form.chat_ai_role_permissions[
                                                role.key
                                            ]?.[cap.key] ?? false
                                        "
                                        :disabled="
                                            !form.chat_ai_role_permissions[
                                                role.key
                                            ]?.enabled
                                        "
                                        class="h-4 w-4 cursor-pointer accent-primary disabled:cursor-not-allowed disabled:opacity-40"
                                        @change="
                                            (e) =>
                                                updatePerm(
                                                    role.key,
                                                    cap.key,
                                                    (
                                                        e.target as HTMLInputElement
                                                    ).checked,
                                                )
                                        "
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p
                    class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-muted-foreground"
                >
                    <strong>Catatan:</strong> Meskipun izin di sini diaktifkan,
                    AI tetap tidak dapat mengakses data yang tidak diizinkan
                    oleh pengaturan Hak Akses untuk role tersebut.
                </p>
            </div>

            <!-- ── Tombol Simpan ── -->
            <div class="flex justify-end">
                <Button @click="submit" :disabled="form.processing">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                </Button>
            </div>

            <!-- ── Penilaian jawaban AI (👍/👎 dari admin) ── -->
            <div class="flex flex-col gap-4 rounded-xl border bg-card p-6">
                <div class="flex items-center gap-3 border-b pb-2">
                    <div
                        class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10"
                    >
                        <MessageSquareWarning class="h-5 w-5 text-primary" />
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-semibold">
                            Penilaian Jawaban AI
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Dari tombol suka/tidak suka di bawah jawaban chat.
                            Pertanyaan yang sering dinilai jelek menunjukkan
                            bagian AI yang perlu diperbaiki.
                        </p>
                    </div>
                    <div class="flex items-center gap-3 text-sm">
                        <span
                            class="flex items-center gap-1 text-emerald-600"
                            :title="`${feedback.up} jawaban dinilai membantu`"
                        >
                            <ThumbsUp class="h-4 w-4" />
                            {{ feedback.up }}
                        </span>
                        <span
                            class="flex items-center gap-1 text-red-600"
                            :title="`${feedback.down} jawaban dinilai kurang tepat`"
                        >
                            <ThumbsDown class="h-4 w-4" />
                            {{ feedback.down }}
                        </span>
                    </div>
                </div>

                <p
                    v-if="!feedback.recentDown.length"
                    class="text-sm text-muted-foreground"
                >
                    Belum ada jawaban yang dinilai kurang tepat.
                </p>

                <ul v-else class="flex flex-col divide-y">
                    <li
                        v-for="f in feedback.recentDown"
                        :key="f.id"
                        class="py-3 first:pt-0 last:pb-0"
                    >
                        <p class="text-xs text-muted-foreground">
                            {{ f.user }} · {{ f.at }}
                        </p>
                        <p class="mt-1 text-sm font-medium">
                            {{ f.question }}
                        </p>
                        <details class="mt-1 text-sm">
                            <summary
                                class="cursor-pointer text-xs text-muted-foreground hover:text-foreground"
                            >
                                Lihat jawaban AI
                            </summary>
                            <p
                                class="mt-2 rounded-lg bg-muted px-3 py-2 text-xs whitespace-pre-wrap"
                            >
                                {{ f.answer }}
                            </p>
                        </details>
                    </li>
                </ul>
            </div>
        </div>
    </AppLayout>
</template>
