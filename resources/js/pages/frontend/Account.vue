<script setup lang="ts">
import WilayahSelector, {
    type WilayahSelection,
} from '@/components/forms/WilayahSelector.vue';
import { normalizePhone, validatePhone } from '@/composables/usePhoneInput';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface Address {
    id: string;
    label: string;
    receiver_name: string;
    phone_number: string;
    province: string;
    city: string;
    district: string;
    village: string | null;
    postal_code: string;
    full_address: string;
    is_default: boolean;
    shipper_area_id: string | null;
}

interface Order {
    id: string;
    order_number: string;
    status: string;
    status_label: string;
    grand_total: number;
    item_count: number;
    created_at: string;
}

interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

const props = defineProps<{
    user: { name: string; email: string; email_verified_at: string | null };
    addresses: Address[];
    orders: Paginated<Order>;
}>();

const page = usePage();
const flash = computed(
    () =>
        (page.props as any).flash as {
            success?: string;
            error?: string;
        } | null,
);

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

const STATUS_COLORS: Record<string, string> = {
    pending: 'background:#fef9c3;color:#854d0e;',
    paid: 'background:#dbeafe;color:#1e40af;',
    processing: 'background:#f3e8ff;color:#6b21a8;',
    shipping: 'background:#cffafe;color:#155e75;',
    completed: 'background:#dcfce7;color:#166534;',
    cancelled: 'background:#fee2e2;color:#b91c1c;',
};

const profileForm = useForm({
    name: props.user.name,
    email: props.user.email,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const activeTab = ref<'profil' | 'password' | 'alamat' | 'pesanan'>('profil');

const isVerified = computed(() => !!props.user.email_verified_at);
const resendForm = useForm({});
const resendEmail = () =>
    resendForm.post('/email/verification-notification', {
        preserveScroll: true,
    });

const userInitials = computed(() =>
    props.user.name
        .split(' ')
        .slice(0, 2)
        .map((w) => w[0])
        .join('')
        .toUpperCase(),
);

const submitProfile = () => {
    profileForm.patch(route('account.profile.update'), {
        preserveScroll: true,
    });
};

const submitPassword = () => {
    passwordForm.put(route('account.profile.password'), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
};

// ── Address Management ──────────────────────────────────────────────────
const emptyAddressForm = () => ({
    label: '',
    receiver_name: '',
    phone_number: '',
    province: '',
    city: '',
    district: '',
    village: '',
    postal_code: '',
    full_address: '',
    is_default: false,
    shipper_area_id: '',
});

const showAddressForm = ref(false);
const editingAddress = ref<Address | null>(null);

const addressForm = useForm(emptyAddressForm());

const openAddressForm = (addr?: Address) => {
    if (addr) {
        editingAddress.value = addr;
        addressForm.label = addr.label;
        addressForm.receiver_name = addr.receiver_name;
        addressForm.phone_number = addr.phone_number;
        addressForm.province = addr.province;
        addressForm.city = addr.city;
        addressForm.district = addr.district;
        addressForm.village = addr.village ?? '';
        addressForm.postal_code = addr.postal_code;
        addressForm.full_address = addr.full_address;
        addressForm.is_default = addr.is_default;
        addressForm.shipper_area_id = addr.shipper_area_id ?? '';
    } else {
        editingAddress.value = null;
        Object.assign(addressForm, emptyAddressForm());
        addressForm.reset();
    }
    showAddressForm.value = true;
};

const cancelAddressForm = () => {
    showAddressForm.value = false;
    editingAddress.value = null;
    phoneError.value = '';
    addressForm.reset();
};

const phoneError = ref('');

const onPhoneInput = (raw: string) => {
    addressForm.phone_number = normalizePhone(raw);
    if (phoneError.value)
        phoneError.value = validatePhone(addressForm.phone_number);
};

const onPhoneBlur = () => {
    phoneError.value = validatePhone(addressForm.phone_number);
};

const submitAddress = () => {
    phoneError.value = validatePhone(addressForm.phone_number);
    if (phoneError.value) return;

    addressForm.phone_number = normalizePhone(addressForm.phone_number);

    if (editingAddress.value) {
        addressForm.put(
            route('account.addresses.update', editingAddress.value.id),
            {
                preserveScroll: true,
                onSuccess: () => cancelAddressForm(),
            },
        );
    } else {
        addressForm.post(route('account.addresses.store'), {
            preserveScroll: true,
            onSuccess: () => cancelAddressForm(),
        });
    }
};

const deleteAddress = (id: string) => {
    if (!confirm('Hapus alamat ini?')) return;
    router.delete(route('account.addresses.destroy', id), {
        preserveScroll: true,
    });
};

const setDefault = (id: string) => {
    router.patch(
        route('account.addresses.set-default', id),
        {},
        { preserveScroll: true },
    );
};

const onAddressWilayahChange = (sel: WilayahSelection) => {
    addressForm.province = sel.province;
    addressForm.city = sel.city;
    addressForm.district = sel.district;
    addressForm.village = sel.village;
    addressForm.postal_code = sel.postalCode;
    addressForm.shipper_area_id = sel.shipperAreaId;
};

// Inline style helpers
const s = {
    card: 'background:#fff;border:1px solid #e5e7eb;border-radius:.875rem;padding:1.75rem;margin-bottom:1.25rem;',
    label: 'display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.375rem;',
    input: 'width:100%;border:1.5px solid #d1d5db;border-radius:.5rem;padding:.625rem .875rem;font-size:.875rem;color:#111827;background:#fff;outline:none;box-sizing:border-box;',
    btn: 'display:inline-flex;align-items:center;gap:.5rem;background:#0ea5e9;color:#fff;border:none;border-radius:.5rem;padding:.65rem 1.25rem;font-size:.875rem;font-weight:700;cursor:pointer;',
    btnOutline:
        'display:inline-flex;align-items:center;gap:.5rem;background:transparent;color:#0ea5e9;border:1.5px solid #0ea5e9;border-radius:.5rem;padding:.6rem 1.1rem;font-size:.875rem;font-weight:600;cursor:pointer;',
    btnDanger:
        'display:inline-flex;align-items:center;gap:.5rem;background:transparent;color:#ef4444;border:1.5px solid #fca5a5;border-radius:.5rem;padding:.5rem .9rem;font-size:.8rem;font-weight:600;cursor:pointer;',
    btnGhost:
        'display:inline-flex;align-items:center;gap:.5rem;background:#f3f4f6;color:#374151;border:none;border-radius:.5rem;padding:.6rem 1.1rem;font-size:.875rem;font-weight:600;cursor:pointer;',
    err: 'margin-top:.375rem;font-size:.75rem;color:#ef4444;',
    tabActive:
        'flex:1;padding:.75rem;font-size:.8rem;font-weight:700;border:none;background:#0ea5e9;color:#fff;cursor:pointer;',
    tabInactive:
        'flex:1;padding:.75rem;font-size:.8rem;font-weight:500;border:none;background:transparent;color:#6b7280;cursor:pointer;',
};
</script>

<template>
    <Head title="Akun Saya" />
    <LandingLayout>
        <main
            id="jp-main-content"
            style="
                background: #f9fafb;
                min-height: 60vh;
                padding: 2.5rem 0 4rem;
            "
        >
            <div style="max-width: 720px; margin: 0 auto; padding: 0 1rem">
                <!-- Flash -->
                <div
                    v-if="flash?.success"
                    style="
                        background: #f0fdf4;
                        border: 1px solid #bbf7d0;
                        color: #166534;
                        border-radius: 0.625rem;
                        padding: 0.875rem 1.125rem;
                        margin-bottom: 1.25rem;
                        font-size: 0.875rem;
                        display: flex;
                        align-items: center;
                        gap: 0.625rem;
                    "
                >
                    <i
                        class="fa-solid fa-circle-check"
                        style="color: #22c55e; flex-shrink: 0"
                    ></i>
                    {{ flash.success }}
                </div>
                <div
                    v-if="flash?.error"
                    style="
                        background: #fef2f2;
                        border: 1px solid #fecaca;
                        color: #b91c1c;
                        border-radius: 0.625rem;
                        padding: 0.875rem 1.125rem;
                        margin-bottom: 1.25rem;
                        font-size: 0.875rem;
                        display: flex;
                        align-items: center;
                        gap: 0.625rem;
                    "
                >
                    <i
                        class="fa-solid fa-circle-xmark"
                        style="color: #ef4444; flex-shrink: 0"
                    ></i>
                    {{ flash.error }}
                </div>

                <!-- Avatar & User Info -->
                <div
                    :style="
                        s.card +
                        'display:flex;align-items:center;gap:1.25rem;flex-wrap:wrap;'
                    "
                >
                    <div
                        style="
                            width: 64px;
                            height: 64px;
                            border-radius: 50%;
                            background: linear-gradient(
                                135deg,
                                #0ea5e9,
                                #0284c7
                            );
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            color: #fff;
                            font-size: 1.4rem;
                            font-weight: 700;
                            flex-shrink: 0;
                        "
                    >
                        {{ userInitials }}
                    </div>
                    <div style="flex: 1; min-width: 0">
                        <h1
                            style="
                                font-size: 1.2rem;
                                font-weight: 700;
                                color: #111827;
                                margin: 0 0 0.2rem;
                            "
                        >
                            {{ user.name }}
                        </h1>
                        <div
                            style="
                                display: flex;
                                align-items: center;
                                gap: 0.5rem;
                                flex-wrap: wrap;
                            "
                        >
                            <p
                                style="
                                    font-size: 0.875rem;
                                    color: #6b7280;
                                    margin: 0;
                                "
                            >
                                {{ user.email }}
                            </p>
                            <!-- Verified badge -->
                            <span
                                v-if="isVerified"
                                style="
                                    display: inline-flex;
                                    align-items: center;
                                    gap: 0.3rem;
                                    background: #dcfce7;
                                    color: #166534;
                                    border-radius: 999px;
                                    padding: 0.15rem 0.625rem;
                                    font-size: 0.7rem;
                                    font-weight: 700;
                                    white-space: nowrap;
                                "
                            >
                                <i
                                    class="fa-solid fa-circle-check"
                                    style="font-size: 0.65rem"
                                ></i>
                                Terverifikasi
                            </span>
                        </div>

                        <!-- Unverified warning -->
                        <div
                            v-if="!isVerified"
                            style="
                                margin-top: 0.75rem;
                                display: flex;
                                align-items: center;
                                gap: 0.875rem;
                                background: #fffbeb;
                                border: 1px solid #fde68a;
                                border-radius: 0.625rem;
                                padding: 0.625rem 0.875rem;
                                flex-wrap: wrap;
                            "
                        >
                            <div
                                style="
                                    display: flex;
                                    align-items: center;
                                    gap: 0.5rem;
                                    flex: 1;
                                    min-width: 0;
                                "
                            >
                                <i
                                    class="fa-solid fa-triangle-exclamation"
                                    style="color: #d97706; flex-shrink: 0"
                                ></i>
                                <span style="font-size: 0.8rem; color: #92400e"
                                    >Email belum diverifikasi. Beberapa fitur
                                    akun terbatas.</span
                                >
                            </div>
                            <button
                                type="button"
                                :disabled="resendForm.processing"
                                @click="resendEmail"
                                style="
                                    display: inline-flex;
                                    align-items: center;
                                    gap: 0.375rem;
                                    background: #b45309;
                                    color: #fff;
                                    border: none;
                                    border-radius: 0.4rem;
                                    padding: 0.4rem 0.875rem;
                                    min-height: 44px;
                                    font-size: 0.75rem;
                                    font-weight: 700;
                                    cursor: pointer;
                                    white-space: nowrap;
                                    flex-shrink: 0;
                                "
                            >
                                <span
                                    v-if="resendForm.processing"
                                    class="spinner-border spinner-border-sm"
                                    style="
                                        width: 0.8rem;
                                        height: 0.8rem;
                                        border-width: 2px;
                                    "
                                    role="status"
                                ></span>
                                <i v-else class="fa-solid fa-envelope"></i>
                                {{
                                    resendForm.processing
                                        ? 'Mengirim...'
                                        : 'Kirim Verifikasi'
                                }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div
                    style="
                        display: flex;
                        background: #fff;
                        border: 1px solid #e5e7eb;
                        border-radius: 0.625rem;
                        overflow: hidden;
                        margin-bottom: 1.25rem;
                    "
                >
                    <button
                        type="button"
                        :style="
                            activeTab === 'profil' ? s.tabActive : s.tabInactive
                        "
                        @click="activeTab = 'profil'"
                    >
                        <i class="fa-regular fa-user"></i> Edit Profil
                    </button>
                    <button
                        type="button"
                        :style="
                            activeTab === 'password'
                                ? s.tabActive
                                : s.tabInactive
                        "
                        @click="activeTab = 'password'"
                    >
                        <i class="fa-solid fa-lock"></i> Password
                    </button>
                    <button
                        type="button"
                        :style="
                            activeTab === 'alamat' ? s.tabActive : s.tabInactive
                        "
                        @click="activeTab = 'alamat'"
                    >
                        <i class="fa-solid fa-location-dot"></i> Alamat
                    </button>
                    <button
                        type="button"
                        :style="
                            activeTab === 'pesanan'
                                ? s.tabActive
                                : s.tabInactive
                        "
                        @click="activeTab = 'pesanan'"
                    >
                        <i class="fa-solid fa-box"></i> Pesanan
                    </button>
                    <Link
                        v-if="(page.props as any).auth?.canUsePoints"
                        href="/my-points"
                        :style="s.tabInactive"
                        style="text-decoration: none"
                    >
                        <i class="fa-solid fa-star"></i> Poin
                    </Link>
                </div>

                <!-- ─── Tab: Edit Profil ─────────────────────────────────────────── -->
                <form
                    v-if="activeTab === 'profil'"
                    @submit.prevent="submitProfile"
                    :style="
                        s.card +
                        'display:flex;flex-direction:column;gap:1.25rem;'
                    "
                >
                    <div>
                        <h2
                            style="
                                font-size: 1rem;
                                font-weight: 700;
                                color: #111827;
                                margin: 0 0 0.2rem;
                            "
                        >
                            Informasi Profil
                        </h2>
                        <p style="font-size: 0.8rem; color: #6b7280; margin: 0">
                            Perbarui nama dan alamat email akun kamu.
                        </p>
                    </div>
                    <div>
                        <label :style="s.label">Nama Lengkap</label>
                        <input
                            v-model="profileForm.name"
                            type="text"
                            :style="s.input"
                            autocomplete="name"
                        />
                        <p v-if="profileForm.errors.name" :style="s.err">
                            {{ profileForm.errors.name }}
                        </p>
                    </div>
                    <div>
                        <label :style="s.label">Alamat Email</label>
                        <input
                            v-model="profileForm.email"
                            type="email"
                            :style="s.input"
                            autocomplete="email"
                        />
                        <p v-if="profileForm.errors.email" :style="s.err">
                            {{ profileForm.errors.email }}
                        </p>
                    </div>
                    <div style="display: flex; justify-content: flex-end">
                        <button
                            type="submit"
                            :style="s.btn"
                            :disabled="profileForm.processing"
                        >
                            <i class="fa-solid fa-floppy-disk"></i>
                            {{
                                profileForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Perubahan'
                            }}
                        </button>
                    </div>
                </form>

                <!-- ─── Tab: Ganti Password ─────────────────────────────────────── -->
                <form
                    v-if="activeTab === 'password'"
                    @submit.prevent="submitPassword"
                    :style="
                        s.card +
                        'display:flex;flex-direction:column;gap:1.25rem;'
                    "
                >
                    <div>
                        <h2
                            style="
                                font-size: 1rem;
                                font-weight: 700;
                                color: #111827;
                                margin: 0 0 0.2rem;
                            "
                        >
                            Ganti Password
                        </h2>
                        <p style="font-size: 0.8rem; color: #6b7280; margin: 0">
                            Pastikan password baru kamu kuat dan mudah diingat.
                        </p>
                    </div>
                    <div>
                        <label :style="s.label">Password Saat Ini</label>
                        <input
                            v-model="passwordForm.current_password"
                            type="password"
                            :style="s.input"
                            placeholder="••••••••"
                            autocomplete="current-password"
                        />
                        <p
                            v-if="passwordForm.errors.current_password"
                            :style="s.err"
                        >
                            {{ passwordForm.errors.current_password }}
                        </p>
                    </div>
                    <div>
                        <label :style="s.label">Password Baru</label>
                        <input
                            v-model="passwordForm.password"
                            type="password"
                            :style="s.input"
                            placeholder="Min. 8 karakter"
                            autocomplete="new-password"
                        />
                        <p v-if="passwordForm.errors.password" :style="s.err">
                            {{ passwordForm.errors.password }}
                        </p>
                    </div>
                    <div>
                        <label :style="s.label">Konfirmasi Password Baru</label>
                        <input
                            v-model="passwordForm.password_confirmation"
                            type="password"
                            :style="s.input"
                            placeholder="Ulangi password baru"
                            autocomplete="new-password"
                        />
                    </div>
                    <div style="display: flex; justify-content: flex-end">
                        <button
                            type="submit"
                            :style="s.btn"
                            :disabled="passwordForm.processing"
                        >
                            <i class="fa-solid fa-lock"></i>
                            {{
                                passwordForm.processing
                                    ? 'Memperbarui...'
                                    : 'Perbarui Password'
                            }}
                        </button>
                    </div>
                </form>

                <!-- 2FA: halaman frontend/TwoFactor (layout frontend). -->
                <div
                    v-if="activeTab === 'profil' && page.props.twoFactorFeature"
                    :style="
                        s.card +
                        'display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-top:1rem;'
                    "
                >
                    <div>
                        <h2
                            style="
                                font-size: 1rem;
                                font-weight: 700;
                                color: #111827;
                                margin: 0 0 0.2rem;
                            "
                        >
                            Autentikasi 2 Langkah (2FA)
                        </h2>
                        <p style="font-size: 0.8rem; color: #6b7280; margin: 0">
                            Lindungi akun dengan kode dari Google Authenticator
                            saat login.
                        </p>
                    </div>
                    <Link :href="route('two-factor.show')" :style="s.btnOutline">
                        <i class="fa-solid fa-shield-halved"></i> Atur 2FA
                    </Link>
                </div>

                <!-- ─── Tab: Alamat Pengiriman ──────────────────────────────────── -->
                <div v-if="activeTab === 'alamat'">
                    <!-- Address List -->
                    <div v-if="!showAddressForm">
                        <div
                            style="
                                display: flex;
                                align-items: center;
                                justify-content: space-between;
                                margin-bottom: 1rem;
                            "
                        >
                            <h2
                                style="
                                    font-size: 1rem;
                                    font-weight: 700;
                                    color: #111827;
                                    margin: 0;
                                "
                            >
                                Alamat Pengiriman
                            </h2>
                            <button
                                type="button"
                                :style="s.btn"
                                @click="openAddressForm()"
                            >
                                <i class="fa-solid fa-plus"></i> Tambah Alamat
                            </button>
                        </div>

                        <div
                            v-if="addresses.length === 0"
                            :style="
                                s.card +
                                'text-align:center;padding:2.5rem 1.75rem;color:#9ca3af;'
                            "
                        >
                            <i
                                class="fa-solid fa-location-dot"
                                style="
                                    font-size: 2rem;
                                    opacity: 0.3;
                                    margin-bottom: 0.75rem;
                                    display: block;
                                "
                            ></i>
                            <p style="margin: 0 0 0.5rem; font-weight: 500">
                                Belum ada alamat tersimpan
                            </p>
                            <p style="font-size: 0.8rem; margin: 0">
                                Tambahkan alamat pengiriman untuk mempercepat
                                checkout.
                            </p>
                        </div>

                        <div
                            v-for="addr in addresses"
                            :key="addr.id"
                            :style="s.card + 'padding:1.25rem 1.5rem;'"
                        >
                            <div
                                style="
                                    display: flex;
                                    align-items: flex-start;
                                    justify-content: space-between;
                                    gap: 1rem;
                                "
                            >
                                <div style="flex: 1">
                                    <div
                                        style="
                                            display: flex;
                                            align-items: center;
                                            gap: 0.5rem;
                                            margin-bottom: 0.375rem;
                                        "
                                    >
                                        <span
                                            style="
                                                font-weight: 700;
                                                color: #111827;
                                                font-size: 0.95rem;
                                            "
                                            >{{ addr.label }}</span
                                        >
                                        <span
                                            v-if="addr.is_default"
                                            style="
                                                font-size: 0.7rem;
                                                background: #dbeafe;
                                                color: #1d4ed8;
                                                padding: 2px 8px;
                                                border-radius: 999px;
                                                font-weight: 700;
                                            "
                                            >Utama</span
                                        >
                                    </div>
                                    <p
                                        style="
                                            font-size: 0.875rem;
                                            color: #374151;
                                            margin: 0 0 0.2rem;
                                        "
                                    >
                                        {{ addr.receiver_name }} ·
                                        {{ addr.phone_number }}
                                    </p>
                                    <p
                                        style="
                                            font-size: 0.8rem;
                                            color: #6b7280;
                                            margin: 0;
                                            line-height: 1.5;
                                        "
                                    >
                                        {{ addr.full_address }},
                                        {{
                                            addr.village
                                                ? addr.village + ', '
                                                : ''
                                        }}{{
                                            addr.district
                                                ? addr.district + ', '
                                                : ''
                                        }}{{ addr.city }}, {{ addr.province }}
                                        {{ addr.postal_code }}
                                    </p>
                                </div>
                            </div>
                            <div
                                style="
                                    display: flex;
                                    flex-wrap: wrap;
                                    gap: 0.5rem;
                                    margin-top: 1rem;
                                    border-top: 1px solid #f3f4f6;
                                    padding-top: 0.875rem;
                                "
                            >
                                <button
                                    v-if="!addr.is_default"
                                    type="button"
                                    :style="s.btnOutline"
                                    @click="setDefault(addr.id)"
                                >
                                    <i class="fa-regular fa-circle-check"></i>
                                    Jadikan Utama
                                </button>
                                <button
                                    type="button"
                                    :style="s.btnGhost"
                                    @click="openAddressForm(addr)"
                                >
                                    <i class="fa-regular fa-pen-to-square"></i>
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    :style="s.btnDanger"
                                    @click="deleteAddress(addr.id)"
                                >
                                    <i class="fa-regular fa-trash-can"></i>
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Address Form -->
                    <div v-else>
                        <div
                            style="
                                display: flex;
                                align-items: center;
                                gap: 0.75rem;
                                margin-bottom: 1rem;
                            "
                        >
                            <button
                                type="button"
                                :style="s.btnGhost"
                                @click="cancelAddressForm"
                            >
                                <i class="fa-solid fa-arrow-left"></i>
                            </button>
                            <h2
                                style="
                                    font-size: 1rem;
                                    font-weight: 700;
                                    color: #111827;
                                    margin: 0;
                                "
                            >
                                {{
                                    editingAddress
                                        ? 'Edit Alamat'
                                        : 'Tambah Alamat Baru'
                                }}
                            </h2>
                        </div>

                        <form
                            @submit.prevent="submitAddress"
                            :style="
                                s.card +
                                'display:flex;flex-direction:column;gap:1rem;'
                            "
                        >
                            <div>
                                <label :style="s.label"
                                    >Label
                                    <span style="color: #ef4444">*</span></label
                                >
                                <input
                                    v-model="addressForm.label"
                                    type="text"
                                    :style="s.input"
                                    placeholder="Contoh: Rumah, Kantor, Kos"
                                    maxlength="50"
                                />
                                <p
                                    v-if="addressForm.errors.label"
                                    :style="s.err"
                                >
                                    {{ addressForm.errors.label }}
                                </p>
                            </div>

                            <div class="jp-form-grid-2">
                                <div>
                                    <label :style="s.label"
                                        >Nama Penerima
                                        <span style="color: #ef4444"
                                            >*</span
                                        ></label
                                    >
                                    <input
                                        v-model="addressForm.receiver_name"
                                        type="text"
                                        :style="s.input"
                                        placeholder="Nama lengkap penerima"
                                    />
                                    <p
                                        v-if="addressForm.errors.receiver_name"
                                        :style="s.err"
                                    >
                                        {{ addressForm.errors.receiver_name }}
                                    </p>
                                </div>
                                <div>
                                    <label :style="s.label"
                                        >No. HP / WhatsApp
                                        <span style="color: #ef4444"
                                            >*</span
                                        ></label
                                    >
                                    <input
                                        type="tel"
                                        :style="
                                            s.input +
                                            (phoneError ||
                                            addressForm.errors.phone_number
                                                ? 'border-color:#ef4444;'
                                                : '')
                                        "
                                        placeholder="08123456789"
                                        :value="addressForm.phone_number"
                                        @input="
                                            onPhoneInput(
                                                (
                                                    $event.target as HTMLInputElement
                                                ).value,
                                            )
                                        "
                                        @blur="onPhoneBlur()"
                                    />
                                    <p v-if="phoneError" :style="s.err">
                                        {{ phoneError }}
                                    </p>
                                    <p
                                        v-else-if="
                                            addressForm.errors.phone_number
                                        "
                                        :style="s.err"
                                    >
                                        {{ addressForm.errors.phone_number }}
                                    </p>
                                </div>
                            </div>

                            <div>
                                <label :style="s.label"
                                    >Alamat Lengkap
                                    <span style="color: #ef4444">*</span></label
                                >
                                <textarea
                                    v-model="addressForm.full_address"
                                    :style="
                                        s.input +
                                        'resize:vertical;min-height:72px;'
                                    "
                                    placeholder="Jl. Merdeka No. 123, RT 01/RW 02, Nama Komplek/Gedung"
                                ></textarea>
                                <p
                                    v-if="addressForm.errors.full_address"
                                    :style="s.err"
                                >
                                    {{ addressForm.errors.full_address }}
                                </p>
                            </div>

                            <!-- Wilayah cascading -->
                            <WilayahSelector
                                :key="editingAddress?.id ?? 'new'"
                                :initial-values="
                                    editingAddress
                                        ? {
                                              province: editingAddress.province,
                                              city: editingAddress.city,
                                              district: editingAddress.district,
                                              village:
                                                  editingAddress.village ?? '',
                                              postalCode:
                                                  editingAddress.postal_code,
                                          }
                                        : undefined
                                "
                                @change="onAddressWilayahChange"
                            />
                            <div
                                v-if="
                                    addressForm.errors.province ||
                                    addressForm.errors.city ||
                                    addressForm.errors.postal_code
                                "
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    gap: 0.25rem;
                                "
                            >
                                <p
                                    v-if="addressForm.errors.province"
                                    :style="s.err"
                                >
                                    {{ addressForm.errors.province }}
                                </p>
                                <p
                                    v-if="addressForm.errors.city"
                                    :style="s.err"
                                >
                                    {{ addressForm.errors.city }}
                                </p>
                                <p
                                    v-if="addressForm.errors.postal_code"
                                    :style="s.err"
                                >
                                    {{ addressForm.errors.postal_code }}
                                </p>
                            </div>

                            <label
                                style="
                                    display: flex;
                                    align-items: center;
                                    gap: 0.75rem;
                                    cursor: pointer;
                                    font-size: 0.875rem;
                                    color: #374151;
                                "
                            >
                                <input
                                    type="checkbox"
                                    v-model="addressForm.is_default"
                                    style="
                                        width: 16px;
                                        height: 16px;
                                        cursor: pointer;
                                    "
                                />
                                Jadikan sebagai alamat utama
                            </label>

                            <div
                                style="
                                    display: flex;
                                    gap: 0.75rem;
                                    justify-content: flex-end;
                                    padding-top: 0.5rem;
                                "
                            >
                                <button
                                    type="button"
                                    :style="s.btnGhost"
                                    @click="cancelAddressForm"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    :style="s.btn"
                                    :disabled="addressForm.processing"
                                >
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    {{
                                        addressForm.processing
                                            ? 'Menyimpan...'
                                            : editingAddress
                                              ? 'Simpan Perubahan'
                                              : 'Tambah Alamat'
                                    }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- ─── Tab: Pesanan Saya ───────────────────────────────────────── -->
                <div v-if="activeTab === 'pesanan'">
                    <div
                        style="
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            margin-bottom: 1rem;
                        "
                    >
                        <h2
                            style="
                                font-size: 1rem;
                                font-weight: 700;
                                color: #111827;
                                margin: 0;
                            "
                        >
                            Pesanan Saya
                        </h2>
                        <Link
                            href="/my-orders"
                            style="
                                font-size: 0.8rem;
                                color: #0ea5e9;
                                text-decoration: none;
                                font-weight: 600;
                            "
                            >Lihat Semua →</Link
                        >
                    </div>

                    <div
                        v-if="orders.data.length === 0"
                        :style="
                            s.card +
                            'text-align:center;padding:2.5rem 1.75rem;color:#9ca3af;'
                        "
                    >
                        <i
                            class="fa-solid fa-box-open"
                            style="
                                font-size: 2rem;
                                opacity: 0.3;
                                margin-bottom: 0.75rem;
                                display: block;
                            "
                        ></i>
                        <p style="margin: 0 0 0.5rem; font-weight: 500">
                            Belum ada pesanan
                        </p>
                        <Link
                            href="/shop"
                            style="
                                font-size: 0.8rem;
                                color: #0ea5e9;
                                text-decoration: none;
                                font-weight: 600;
                            "
                            >Mulai belanja →</Link
                        >
                    </div>

                    <div
                        v-else
                        style="
                            display: flex;
                            flex-direction: column;
                            gap: 0.75rem;
                        "
                    >
                        <Link
                            v-for="order in orders.data"
                            :key="order.id"
                            :href="
                                route('orders.show-user', order.order_number)
                            "
                            style="display: block; text-decoration: none"
                        >
                            <div
                                :style="
                                    s.card +
                                    'padding:1rem 1.25rem;margin-bottom:0;transition:box-shadow .15s;'
                                "
                            >
                                <div
                                    style="
                                        display: flex;
                                        align-items: center;
                                        justify-content: space-between;
                                        gap: 1rem;
                                    "
                                >
                                    <div>
                                        <span
                                            style="
                                                font-family: monospace;
                                                font-weight: 700;
                                                color: #0ea5e9;
                                                font-size: 0.875rem;
                                            "
                                            >{{ order.order_number }}</span
                                        >
                                        <span
                                            :style="
                                                'margin-left:.5rem;font-size:.7rem;padding:2px 8px;border-radius:999px;font-weight:700;' +
                                                (STATUS_COLORS[order.status] ??
                                                    'background:#f3f4f6;color:#374151;')
                                            "
                                        >
                                            {{ order.status_label }}
                                        </span>
                                    </div>
                                    <span
                                        style="
                                            font-size: 0.75rem;
                                            color: #9ca3af;
                                        "
                                        >{{ order.created_at }}</span
                                    >
                                </div>
                                <div
                                    style="
                                        display: flex;
                                        align-items: center;
                                        justify-content: space-between;
                                        margin-top: 0.5rem;
                                    "
                                >
                                    <span
                                        style="
                                            font-size: 0.8rem;
                                            color: #6b7280;
                                        "
                                        >{{ order.item_count }} item</span
                                    >
                                    <span
                                        style="
                                            font-weight: 700;
                                            color: #111827;
                                            font-size: 0.95rem;
                                        "
                                        >{{ fmt(order.grand_total) }}</span
                                    >
                                </div>
                            </div>
                        </Link>
                    </div>
                </div>
            </div>
        </main>
    </LandingLayout>
</template>
