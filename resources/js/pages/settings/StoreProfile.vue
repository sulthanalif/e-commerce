<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    CheckCircle,
    Clock,
    Image as ImageIcon,
    MessageCircle,
    Monitor,
    Phone,
    Plus,
    ShoppingCart,
    Store,
    Trash2,
    Users,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface WhatsappContactItem {
    id: string;
    name: string;
    number: string;
    role_desc?: string;
    hours?: string;
    is_active?: boolean;
}

interface Settings {
    store_name: string;
    store_address: string;
    store_phone: string;
    store_email: string;
    whatsapp_number: string;
    whatsapp_widget_title?: string;
    whatsapp_widget_subtitle?: string;
    whatsapp_contacts?: WhatsappContactItem[];
    checkout_enabled: boolean;
    gtm_container_id: string;
    app_name: string;
    app_icon: string | null;
    app_logo: string | null;
    [key: string]: unknown;
}

interface WaField {
    key: string;
    label: string;
    hint: string;
    rows: number;
    vars: Record<string, string>;
}

const props = defineProps<{
    settings: Settings;
    waFields: WaField[];
    updated_at?: string;
    edited_by?: string;
}>();

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);

const form = useForm({
    // PHP tidak mem-parse body multipart di request PUT — harus POST + method spoofing.
    _method: 'put',
    store_name: props.settings.store_name ?? '',
    store_address: props.settings.store_address ?? '',
    store_phone: props.settings.store_phone ?? '',
    store_email: props.settings.store_email ?? '',
    whatsapp_number: props.settings.whatsapp_number ?? '',
    whatsapp_widget_title:
        props.settings.whatsapp_widget_title ?? 'Ada yang bisa kami bantu?',
    whatsapp_widget_subtitle:
        props.settings.whatsapp_widget_subtitle ??
        'Pilih customer support atau divisi yang ingin Anda hubungi:',
    whatsapp_contacts: Array.isArray(props.settings.whatsapp_contacts)
        ? JSON.parse(JSON.stringify(props.settings.whatsapp_contacts))
        : [],
    checkout_enabled: Boolean(props.settings.checkout_enabled),
    gtm_container_id: props.settings.gtm_container_id ?? '',
    app_name: props.settings.app_name ?? '',
    app_icon: null as File | null,
    app_logo: null as File | null,
    // Template pesan WhatsApp — kuncinya mengikuti config/whatsapp.php
    ...Object.fromEntries(
        props.waFields.map((f) => [f.key, (props.settings[f.key] as string) ?? '']),
    ),
});

const addContact = () => {
    form.whatsapp_contacts.push({
        id: `wa-${Date.now()}`,
        name: '',
        number: '',
        role_desc: '',
        hours: '',
        is_active: true,
    });
};

const removeContact = (index: number) => {
    form.whatsapp_contacts.splice(index, 1);
};

/** Sisipkan {variabel} di posisi kursor kolom yang sedang diedit. */
const insertVar = (fieldKey: string, varName: string) => {
    const el = document.getElementById(
        `wa-${fieldKey}`,
    ) as HTMLTextAreaElement | null;
    const token = `{${varName}}`;
    const current = String((form as any)[fieldKey] ?? '');

    if (!el) {
        (form as any)[fieldKey] = current + token;
        return;
    }
    const start = el.selectionStart ?? current.length;
    const end = el.selectionEnd ?? start;
    (form as any)[fieldKey] =
        current.slice(0, start) + token + current.slice(end);

    requestAnimationFrame(() => {
        el.focus();
        el.setSelectionRange(start + token.length, start + token.length);
    });
};

const iconPreview = ref<string | null>(props.settings.app_icon);
const logoPreview = ref<string | null>(props.settings.app_logo);

const handleIconChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files[0]) {
        const file = input.files[0];
        form.app_icon = file;
        iconPreview.value = URL.createObjectURL(file);
    }
};

const handleLogoChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files[0]) {
        const file = input.files[0];
        form.app_logo = file;
        logoPreview.value = URL.createObjectURL(file);
    }
};

const submit = () => {
    form.post(route('admin-settings.profile.update'), {
        forceFormData: true,
        onSuccess: () => {
            form.app_icon = null;
            form.app_logo = null;
        },
    });
};
</script>

<template>
    <AppLayout>
        <Head title="Profil Toko" />

        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center gap-3">
                <div>
                    <h1
                        class="flex items-center gap-2 text-2xl font-bold text-gray-900"
                    >
                        <Store class="h-6 w-6 text-primary" /> Profil & Tampilan
                        Toko
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Konfigurasi identitas dan branding aplikasi Anda
                    </p>
                </div>
            </div>

            <!-- Flash -->
            <div
                v-if="flash?.success"
                class="mb-4 flex max-w-2xl items-center gap-2 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700"
            >
                <CheckCircle class="h-4 w-4 flex-shrink-0" />
                {{ flash.success }}
            </div>

            <form @submit.prevent="submit" class="max-w-2xl space-y-8">
                <!-- Identitas Toko (StoreSetting) -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                    data-tour="setelan-profil-form"
                >
                    <h2
                        class="mb-2 flex items-center gap-2 font-bold text-gray-800"
                    >
                        <Store class="h-4 w-4" /> Informasi Dasar Toko
                    </h2>

                    <div class="space-y-1.5">
                        <Label for="store_name"
                            >Nama Toko (untuk Invoice/Label)</Label
                        >
                        <Input
                            id="store_name"
                            v-model="form.store_name"
                            placeholder="Jaya PC Jakarta"
                        />
                        <p
                            v-if="form.errors.store_name"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.store_name }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="store_address"
                            >Alamat Toko (Origin Pickup)</Label
                        >
                        <Textarea
                            id="store_address"
                            v-model="form.store_address"
                            placeholder="Jl. Raya Jakarta..."
                            rows="2"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <Label for="store_phone">Nomor Telepon Toko</Label>
                            <Input
                                id="store_phone"
                                v-model="form.store_phone"
                                placeholder="021-XXXXXXXX"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="store_email">Email Toko</Label>
                            <Input
                                id="store_email"
                                v-model="form.store_email"
                                type="email"
                                placeholder="toko@example.com"
                            />
                        </div>
                    </div>

                </div>

                <!-- Fitur Checkout Online -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                    data-tour="setelan-checkout-online"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="space-y-1">
                            <h2
                                class="flex items-center gap-2 font-bold text-gray-800"
                            >
                                <ShoppingCart class="h-4 w-4" /> Fitur Checkout Online
                            </h2>
                            <p class="text-xs text-gray-500 leading-relaxed">
                                Tentukan alur pembelian pelanggan di keranjang belanja.
                            </p>
                        </div>

                        <!-- Native Switch Toggle -->
                        <label
                            for="checkout_enabled"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center"
                        >
                            <input
                                id="checkout_enabled"
                                type="checkbox"
                                v-model="form.checkout_enabled"
                                aria-label="Fitur Checkout Online"
                                class="peer sr-only"
                            />
                            <div
                                class="h-6 w-11 rounded-full bg-gray-200 transition-colors duration-200 ease-in-out peer-checked:bg-primary peer-focus-visible:ring-2 peer-focus-visible:ring-ring peer-focus-visible:ring-offset-2"
                            ></div>
                            <div
                                class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200 ease-in-out peer-checked:translate-x-5"
                            ></div>
                        </label>
                    </div>

                    <div
                        class="flex items-center gap-3 rounded-lg border p-3.5 transition-colors"
                        :class="
                            form.checkout_enabled
                                ? 'border-emerald-200 bg-emerald-50/60'
                                : 'border-amber-200 bg-amber-50/60'
                        "
                    >
                        <div
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                            :class="
                                form.checkout_enabled
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : 'bg-amber-100 text-amber-700'
                            "
                        >
                            <ShoppingCart
                                v-if="form.checkout_enabled"
                                class="h-4 w-4"
                            />
                            <MessageCircle v-else class="h-4 w-4" />
                        </div>
                        <div>
                            <p
                                class="text-xs font-semibold"
                                :class="
                                    form.checkout_enabled
                                        ? 'text-emerald-900'
                                        : 'text-amber-900'
                                "
                            >
                                {{
                                    form.checkout_enabled
                                        ? 'Mode Checkout Online'
                                        : 'Mode Order via WhatsApp'
                                }}
                            </p>
                            <p
                                class="mt-0.5 text-[11px]"
                                :class="
                                    form.checkout_enabled
                                        ? 'text-emerald-700'
                                        : 'text-amber-700'
                                "
                            >
                                {{
                                    form.checkout_enabled
                                        ? 'Tombol Lanjut ke Checkout tampil di keranjang. Pelanggan dapat menyelesaikan transaksi langsung.'
                                        : 'Tombol checkout di keranjang disembunyikan. Pelanggan diarahkan melakukan order via WhatsApp.'
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                >
                    <h2 class="font-bold text-gray-800">
                        Google Tag Manager
                    </h2>
                    <div class="space-y-1.5">
                        <Label for="gtm_container_id">ID Container GTM</Label>
                        <Input
                            id="gtm_container_id"
                            v-model="form.gtm_container_id"
                            placeholder="GTM-XXXXXXX"
                            aria-describedby="gtm_container_id_hint"
                        />
                        <p
                            id="gtm_container_id_hint"
                            class="text-xs text-gray-500"
                        >
                            Kosongkan untuk mematikan pelacakan dan banner
                            cookie. ID GA4 diisi di dalam GTM, bukan di sini.
                        </p>
                        <p
                            v-if="form.errors.gtm_container_id"
                            class="text-xs text-red-600"
                        >
                            {{ form.errors.gtm_container_id }}
                        </p>
                    </div>
                </div>

                <!-- WhatsApp: nomor tujuan + multi-kontak + template pesan tiap tombol -->
                <div
                    class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                    data-tour="setelan-whatsapp"
                >
                    <div>
                        <h2
                            class="mb-1 flex items-center gap-2 font-bold text-gray-800"
                        >
                            <MessageCircle class="h-4 w-4 text-emerald-600" /> Pengaturan WhatsApp & CS
                        </h2>
                        <p class="text-xs text-gray-500">
                            Kelola nomor WhatsApp utama, popup widget multi-kontak CS/divisi, dan template pesan otomatis website.
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="whatsapp_number">Nomor WhatsApp Utama (Default / Fallback)</Label>
                        <Input
                            id="whatsapp_number"
                            v-model="form.whatsapp_number"
                            placeholder="628xxxxxxxxxx"
                        />
                        <p class="text-xs text-gray-400">
                            Digunakan untuk tombol langsung (keranjang/checkout) atau jika kontak aktif kurang dari 2. Boleh ditulis <code>08…</code> atau <code>628…</code>, keduanya otomatis dirapikan.
                        </p>
                        <p
                            v-if="form.errors.whatsapp_number"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.whatsapp_number }}
                        </p>
                    </div>

                    <!-- Multi-WhatsApp Popup Widget Settings -->
                    <div class="border-t border-gray-100 pt-5 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900 flex items-center gap-1.5">
                                    <Users class="h-4 w-4 text-emerald-600" /> Kontak CS / Divisi (Multi-WhatsApp)
                                </h3>
                                <p class="text-xs text-gray-500">
                                    Jika ada 2 atau lebih kontak aktif, tombol floating WA di website akan membuka popup pilihan kontak.
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="gap-1.5 text-xs text-emerald-700 hover:text-emerald-800 hover:bg-emerald-50 border-emerald-300 self-start sm:self-auto"
                                @click="addContact"
                            >
                                <Plus class="h-3.5 w-3.5" /> Tambah Kontak CS
                            </Button>
                        </div>

                        <!-- Pengaturan Judul & Subjudul Popup -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 bg-gray-50/70 p-3.5 rounded-lg border border-gray-200/80">
                            <div class="space-y-1.5">
                                <Label for="wa_widget_title" class="text-xs font-medium text-gray-700">Judul Popup Widget</Label>
                                <Input
                                    id="wa_widget_title"
                                    v-model="form.whatsapp_widget_title"
                                    placeholder="Ada yang bisa kami bantu?"
                                    class="text-xs bg-white"
                                />
                            </div>
                            <div class="space-y-1.5">
                                <Label for="wa_widget_subtitle" class="text-xs font-medium text-gray-700">Subjudul Popup Widget</Label>
                                <Input
                                    id="wa_widget_subtitle"
                                    v-model="form.whatsapp_widget_subtitle"
                                    placeholder="Pilih customer support atau divisi yang ingin Anda hubungi:"
                                    class="text-xs bg-white"
                                />
                            </div>
                        </div>

                        <!-- Repeater Kontak -->
                        <div class="space-y-3 pt-1">
                            <div
                                v-for="(contact, index) in form.whatsapp_contacts"
                                :key="contact.id || index"
                                class="p-4 rounded-xl border transition-colors bg-white shadow-xs"
                                :class="contact.is_active ? 'border-gray-200 hover:border-emerald-300' : 'border-gray-200 bg-gray-50/70 opacity-75'"
                            >
                                <div class="flex items-center justify-between pb-3 mb-3 border-b border-gray-100">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-800">
                                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-[11px] font-bold">
                                            {{ index + 1 }}
                                        </span>
                                        {{ contact.name || 'Kontak Baru' }}
                                    </span>
                                    <div class="flex items-center gap-3">
                                        <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-600 select-none">
                                            <input
                                                type="checkbox"
                                                v-model="contact.is_active"
                                                class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                                            />
                                            {{ contact.is_active ? 'Aktif' : 'Nonaktif' }}
                                        </label>
                                        <button
                                            type="button"
                                            class="text-gray-400 hover:text-red-600 p-1 rounded transition-colors"
                                            title="Hapus Kontak"
                                            @click="removeContact(index)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                    <div class="space-y-1">
                                        <Label class="text-[11px] font-medium text-gray-600">Nama Divisi / Layanan *</Label>
                                        <Input
                                            v-model="contact.name"
                                            placeholder="Contoh: Customer Care & Layanan Garansi"
                                            class="text-xs"
                                        />
                                    </div>
                                    <div class="space-y-1">
                                        <Label class="text-[11px] font-medium text-gray-600">Nomor WhatsApp *</Label>
                                        <Input
                                            v-model="contact.number"
                                            placeholder="Contoh: 081280097479"
                                            class="text-xs"
                                        />
                                    </div>
                                    <div class="space-y-1">
                                        <Label class="text-[11px] font-medium text-gray-600">Keterangan / Peran</Label>
                                        <Input
                                            v-model="contact.role_desc"
                                            placeholder="Contoh: Bantuan klaim, retur barang, status pesanan"
                                            class="text-xs"
                                        />
                                    </div>
                                    <div class="space-y-1">
                                        <Label class="text-[11px] font-medium text-gray-600">Jam Operasional</Label>
                                        <Input
                                            v-model="contact.hours"
                                            placeholder="Contoh: Senin – Sabtu: 09.00 – 18.00 WIB"
                                            class="text-xs"
                                        />
                                    </div>
                                </div>
                            </div>

                            <p
                                v-if="form.whatsapp_contacts.length === 0"
                                class="text-xs text-amber-700 bg-amber-50 p-3 rounded-lg border border-amber-200"
                            >
                                Belum ada kontak CS tambahan. Tombol WhatsApp di website akan langsung mengarah ke Nomor WhatsApp Utama di atas.
                            </p>
                        </div>
                    </div>

                    <div
                        v-for="field in waFields"
                        :key="field.key"
                        class="space-y-1.5 border-t border-gray-100 pt-5"
                    >
                        <Label :for="`wa-${field.key}`">{{ field.label }}</Label>
                        <p class="text-xs text-gray-500">{{ field.hint }}</p>

                        <Textarea
                            :id="`wa-${field.key}`"
                            v-model="(form as any)[field.key]"
                            :rows="field.rows"
                            class="font-mono text-xs"
                        />

                        <div
                            v-if="Object.keys(field.vars).length"
                            class="flex flex-wrap items-center gap-1.5 pt-0.5"
                        >
                            <span class="text-xs text-gray-400">Sisipkan:</span>
                            <button
                                v-for="(desc, name) in field.vars"
                                :key="name"
                                type="button"
                                :title="desc"
                                class="rounded border border-gray-200 bg-gray-50 px-1.5 py-0.5 font-mono text-[11px] text-gray-600 transition-colors hover:border-gray-300 hover:bg-gray-100"
                                @click="insertVar(field.key, String(name))"
                            >
                                {{ '{' + name + '}' }}
                            </button>
                        </div>

                        <p
                            v-if="(form.errors as any)[field.key]"
                            class="text-xs text-red-500"
                        >
                            {{ (form.errors as any)[field.key] }}
                        </p>
                    </div>
                </div>

                <!-- Branding Aplikasi (Appearance) -->
                <div
                    class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                    data-tour="setelan-branding"
                >
                    <h2
                        class="mb-2 flex items-center gap-2 font-bold text-gray-800"
                    >
                        <Monitor class="h-4 w-4" /> Tampilan & Branding Aplikasi
                    </h2>

                    <div class="space-y-1.5">
                        <Label for="app_name"
                            >Nama Aplikasi (Browser Title)</Label
                        >
                        <Input
                            id="app_name"
                            v-model="form.app_name"
                            placeholder="Jaya PC App"
                        />
                        <p
                            v-if="form.errors.app_name"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.app_name }}
                        </p>
                    </div>

                    <!-- App Icon -->
                    <div class="space-y-3">
                        <div>
                            <Label class="text-sm font-semibold"
                                >Icon Aplikasi (Favicon)</Label
                            >
                            <p class="text-xs text-gray-500">
                                Muncul di tab browser. Format PNG/ICO,
                                disarankan 512x512.
                            </p>
                        </div>
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-lg border-2 border-dashed border-gray-200 bg-gray-50"
                            >
                                <img
                                    v-if="iconPreview"
                                    :src="iconPreview"
                                    alt="Icon"
                                    class="h-full w-full object-contain"
                                />
                                <ImageIcon
                                    v-else
                                    class="h-6 w-6 text-gray-300"
                                />
                            </div>
                            <div class="flex-1">
                                <Input
                                    type="file"
                                    accept="image/*"
                                    @change="handleIconChange"
                                    class="text-xs"
                                />
                                <p
                                    v-if="form.errors.app_icon"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.app_icon }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- App Logo -->
                    <div class="space-y-3">
                        <div>
                            <Label class="text-sm font-semibold"
                                >Logo Aplikasi</Label
                            >
                            <p class="text-xs text-gray-500">
                                Muncul di sidebar panel admin dan halaman login.
                            </p>
                        </div>
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-16 w-32 items-center justify-center overflow-hidden rounded-lg border-2 border-dashed border-gray-200 bg-gray-50 px-2"
                            >
                                <img
                                    v-if="logoPreview"
                                    :src="logoPreview"
                                    alt="Logo"
                                    class="h-full w-full object-contain"
                                />
                                <ImageIcon
                                    v-else
                                    class="h-6 w-6 text-gray-300"
                                />
                            </div>
                            <div class="flex-1">
                                <Input
                                    type="file"
                                    accept="image/*"
                                    @change="handleLogoChange"
                                    class="text-xs"
                                />
                                <p
                                    v-if="form.errors.app_logo"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.app_logo }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="updated_at"
                        class="flex items-center justify-between border-t border-gray-100 pt-4 text-[10px] tracking-wider text-gray-400 uppercase"
                    >
                        <span>Terakhir diperbarui: {{ updated_at }}</span>
                        <span>Oleh: {{ edited_by }}</span>
                    </div>
                </div>

                <!-- Save -->
                <div class="flex items-center gap-4">
                    <Button type="submit" :disabled="form.processing" size="lg">
                        {{
                            form.processing
                                ? 'Menyimpan...'
                                : 'Simpan Perubahan'
                        }}
                    </Button>
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm font-medium text-green-600"
                    >
                        Berhasil disimpan!
                    </p>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
