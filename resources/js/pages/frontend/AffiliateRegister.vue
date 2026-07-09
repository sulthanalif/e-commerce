<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

defineProps<{ existing: { status: string } | null }>();

const BANKS = ['BCA', 'Mandiri', 'BNI', 'Dana', 'OVO', 'Lainnya'];

const bankChoice = ref('');

const form = useForm({
    nik: '',
    bio: '',
    bank_name: '',
    bank_account_number: '',
    bank_account_name: '',
});

watch(bankChoice, (val) => {
    if (val !== 'Lainnya') form.bank_name = val;
    else form.bank_name = '';
});

const submit = () => form.post(route('affiliate.register.store'));
</script>

<template>
    <Head title="Daftar Affiliate — Jaya PC" />
    <LandingLayout>
        <main id="jp-main-content" class="jp-page-main">
            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Home</Link>
                        </li>
                        <li class="jp-breadcrumb-item">
                            <Link :href="route('affiliate.landing')"
                                >Program Affiliate</Link
                            >
                        </li>
                        <li
                            class="jp-breadcrumb-item active"
                            aria-current="page"
                        >
                            Pendaftaran
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <div class="jp-section-label">Bergabung Sekarang</div>
                    <h1 class="jp-shop-page-title">
                        <i
                            class="fa-solid fa-user-plus"
                            aria-hidden="true"
                            style="
                                color: var(--jp-primary);
                                margin-right: 0.5rem;
                            "
                        ></i>
                        Daftar Affiliate
                    </h1>
                    <p class="jp-shop-page-desc">
                        Isi formulir di bawah untuk mengajukan permohonan
                        menjadi affiliate Jaya PC.
                    </p>
                </div>
            </div>

            <section class="jp-section jp-section-surface">
                <div class="jp-container" style="max-width: 560px">
                    <!-- Sudah terdaftar -->
                    <div
                        v-if="existing"
                        style="
                            background: var(--jp-bg-card);
                            border: 1px solid var(--jp-border-color);
                            border-radius: var(--jp-radius-xl);
                            padding: var(--jp-space-10);
                            text-align: center;
                        "
                    >
                        <i
                            class="fa-solid fa-clipboard-list"
                            style="
                                font-size: 3rem;
                                margin-bottom: var(--jp-space-4);
                                display: block;
                            "
                            :style="
                                existing.status === 'active'
                                    ? 'color:var(--jp-accent)'
                                    : 'color:var(--jp-primary)'
                            "
                            aria-hidden="true"
                        ></i>
                        <h2
                            style="
                                font-size: var(--jp-text-xl);
                                font-weight: 700;
                                color: var(--jp-text-primary);
                                margin-bottom: var(--jp-space-3);
                            "
                        >
                            Kamu Sudah Terdaftar
                        </h2>
                        <p
                            v-if="existing.status === 'pending'"
                            style="
                                font-size: var(--jp-text-sm);
                                color: var(--jp-text-secondary);
                                margin-bottom: var(--jp-space-6);
                            "
                        >
                            Permohonan affiliatemu sedang dalam proses review.
                            Kami akan menghubungimu dalam 1–3 hari kerja.
                        </p>
                        <p
                            v-else-if="existing.status === 'active'"
                            style="
                                font-size: var(--jp-text-sm);
                                color: var(--jp-text-secondary);
                                margin-bottom: var(--jp-space-6);
                            "
                        >
                            Selamat! Kamu sudah menjadi affiliate aktif Jaya PC.
                        </p>
                        <p
                            v-else
                            style="
                                font-size: var(--jp-text-sm);
                                color: var(--jp-text-secondary);
                                margin-bottom: var(--jp-space-6);
                            "
                        >
                            Status: <strong>{{ existing.status }}</strong>
                        </p>
                        <Link
                            v-if="existing.status === 'active'"
                            :href="route('affiliate-dashboard.index')"
                            class="jp-btn jp-btn-primary"
                            style="
                                display: inline-flex;
                                align-items: center;
                                gap: 8px;
                            "
                        >
                            <i
                                class="fa-solid fa-gauge-high"
                                aria-hidden="true"
                            ></i>
                            Buka Dashboard Affiliate
                        </Link>
                        <Link
                            v-else
                            :href="route('affiliate.landing')"
                            class="jp-btn jp-btn-outline"
                            style="
                                display: inline-flex;
                                align-items: center;
                                gap: 8px;
                            "
                        >
                            <i
                                class="fa-solid fa-arrow-left"
                                aria-hidden="true"
                            ></i>
                            Kembali ke Info Affiliate
                        </Link>
                    </div>

                    <!-- Form pendaftaran -->
                    <div
                        v-else
                        style="
                            background: var(--jp-bg-card);
                            border: 1px solid var(--jp-border-color);
                            border-radius: var(--jp-radius-xl);
                            padding: var(--jp-space-6);
                        "
                    >
                        <form
                            @submit.prevent="submit"
                            style="
                                display: flex;
                                flex-direction: column;
                                gap: var(--jp-space-5);
                            "
                        >
                            <!-- NIK -->
                            <div
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    gap: var(--jp-space-2);
                                "
                            >
                                <label
                                    style="
                                        font-size: var(--jp-text-sm);
                                        font-weight: 600;
                                        color: var(--jp-text-primary);
                                    "
                                >
                                    NIK (Nomor Induk Kependudukan)
                                    <span style="color: #dc2626">*</span>
                                </label>
                                <input
                                    v-model="form.nik"
                                    type="text"
                                    maxlength="16"
                                    placeholder="16 digit NIK sesuai KTP"
                                    style="
                                        width: 100%;
                                        padding: var(--jp-space-3);
                                        border: 1px solid var(--jp-border-color);
                                        border-radius: var(--jp-radius-lg);
                                        font-size: var(--jp-text-sm);
                                        color: var(--jp-text-primary);
                                        background: var(--jp-bg-surface);
                                        outline: none;
                                        transition: border-color 0.15s;
                                        box-sizing: border-box;
                                    "
                                    onfocus="
                                        this.style.borderColor =
                                            'var(--jp-primary)'
                                    "
                                    onblur="
                                        this.style.borderColor =
                                            'var(--jp-border-color)'
                                    "
                                />
                                <p
                                    v-if="form.errors.nik"
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: #dc2626;
                                        margin: 0;
                                    "
                                >
                                    {{ form.errors.nik }}
                                </p>
                            </div>

                            <!-- Bio -->
                            <div
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    gap: var(--jp-space-2);
                                "
                            >
                                <label
                                    style="
                                        font-size: var(--jp-text-sm);
                                        font-weight: 600;
                                        color: var(--jp-text-primary);
                                    "
                                >
                                    Bio / Cara Promosi
                                    <span
                                        style="
                                            color: var(--jp-gray-400);
                                            font-weight: 400;
                                        "
                                        >(opsional)</span
                                    >
                                </label>
                                <textarea
                                    v-model="form.bio"
                                    rows="3"
                                    placeholder="Ceritakan cara kamu akan mempromosikan toko kami — media sosial, blog, YouTube, dll."
                                    style="
                                        width: 100%;
                                        padding: var(--jp-space-3);
                                        border: 1px solid var(--jp-border-color);
                                        border-radius: var(--jp-radius-lg);
                                        font-size: var(--jp-text-sm);
                                        color: var(--jp-text-primary);
                                        background: var(--jp-bg-surface);
                                        resize: vertical;
                                        font-family: inherit;
                                        outline: none;
                                        transition: border-color 0.15s;
                                    "
                                    onfocus="
                                        this.style.borderColor =
                                            'var(--jp-primary)'
                                    "
                                    onblur="
                                        this.style.borderColor =
                                            'var(--jp-border-color)'
                                    "
                                ></textarea>
                                <p
                                    v-if="form.errors.bio"
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: #dc2626;
                                        margin: 0;
                                    "
                                >
                                    {{ form.errors.bio }}
                                </p>
                            </div>

                            <!-- Bank info -->
                            <div
                                style="
                                    border-top: 1px solid var(--jp-border-color);
                                    padding-top: var(--jp-space-5);
                                "
                            >
                                <p
                                    style="
                                        font-size: var(--jp-text-sm);
                                        font-weight: 700;
                                        color: var(--jp-text-primary);
                                        margin-bottom: var(--jp-space-4);
                                    "
                                >
                                    <i
                                        class="fa-solid fa-building-columns"
                                        style="
                                            color: var(--jp-primary);
                                            margin-right: 6px;
                                        "
                                        aria-hidden="true"
                                    ></i>
                                    Informasi Rekening Bank
                                    <span
                                        style="
                                            color: var(--jp-gray-400);
                                            font-weight: 400;
                                        "
                                    >
                                        (opsional, bisa diisi nanti)</span
                                    >
                                </p>
                                <div
                                    style="
                                        display: flex;
                                        flex-direction: column;
                                        gap: var(--jp-space-4);
                                    "
                                >
                                    <div
                                        style="
                                            display: flex;
                                            flex-direction: column;
                                            gap: var(--jp-space-2);
                                        "
                                    >
                                        <label
                                            style="
                                                font-size: var(--jp-text-sm);
                                                font-weight: 600;
                                                color: var(--jp-text-primary);
                                            "
                                            >Bank / Dompet</label
                                        >
                                        <select
                                            v-model="bankChoice"
                                            style="
                                                width: 100%;
                                                padding: var(--jp-space-3);
                                                border: 1px solid
                                                    var(--jp-border-color);
                                                border-radius: var(
                                                    --jp-radius-lg
                                                );
                                                font-size: var(--jp-text-sm);
                                                color: var(--jp-text-primary);
                                                background: var(
                                                    --jp-bg-surface
                                                );
                                                outline: none;
                                                transition: border-color 0.15s;
                                                box-sizing: border-box;
                                            "
                                            onfocus="
                                                this.style.borderColor =
                                                    'var(--jp-primary)'
                                            "
                                            onblur="
                                                this.style.borderColor =
                                                    'var(--jp-border-color)'
                                            "
                                        >
                                            <option value="" disabled>
                                                Pilih bank...
                                            </option>
                                            <option
                                                v-for="b in BANKS"
                                                :key="b"
                                                :value="b"
                                            >
                                                {{ b }}
                                            </option>
                                        </select>
                                        <p
                                            v-if="form.errors.bank_name"
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: #dc2626;
                                                margin: 0;
                                            "
                                        >
                                            {{ form.errors.bank_name }}
                                        </p>
                                    </div>
                                    <div
                                        v-if="bankChoice === 'Lainnya'"
                                        style="
                                            display: flex;
                                            flex-direction: column;
                                            gap: var(--jp-space-2);
                                        "
                                    >
                                        <label
                                            style="
                                                font-size: var(--jp-text-sm);
                                                font-weight: 600;
                                                color: var(--jp-text-primary);
                                            "
                                            >Nama Bank Lainnya</label
                                        >
                                        <input
                                            v-model="form.bank_name"
                                            type="text"
                                            placeholder="Contoh: SeaBank, Jenius, CIMB..."
                                            style="
                                                width: 100%;
                                                padding: var(--jp-space-3);
                                                border: 1px solid
                                                    var(--jp-border-color);
                                                border-radius: var(
                                                    --jp-radius-lg
                                                );
                                                font-size: var(--jp-text-sm);
                                                color: var(--jp-text-primary);
                                                background: var(
                                                    --jp-bg-surface
                                                );
                                                outline: none;
                                                transition: border-color 0.15s;
                                                box-sizing: border-box;
                                            "
                                            onfocus="
                                                this.style.borderColor =
                                                    'var(--jp-primary)'
                                            "
                                            onblur="
                                                this.style.borderColor =
                                                    'var(--jp-border-color)'
                                            "
                                        />
                                    </div>
                                    <div
                                        style="
                                            display: flex;
                                            flex-direction: column;
                                            gap: var(--jp-space-2);
                                        "
                                    >
                                        <label
                                            style="
                                                font-size: var(--jp-text-sm);
                                                font-weight: 600;
                                                color: var(--jp-text-primary);
                                            "
                                            >Nomor Rekening / Nomor HP</label
                                        >
                                        <input
                                            v-model="form.bank_account_number"
                                            type="text"
                                            placeholder="1234567890"
                                            style="
                                                width: 100%;
                                                padding: var(--jp-space-3);
                                                border: 1px solid
                                                    var(--jp-border-color);
                                                border-radius: var(
                                                    --jp-radius-lg
                                                );
                                                font-size: var(--jp-text-sm);
                                                color: var(--jp-text-primary);
                                                background: var(
                                                    --jp-bg-surface
                                                );
                                                outline: none;
                                                transition: border-color 0.15s;
                                                box-sizing: border-box;
                                            "
                                            onfocus="
                                                this.style.borderColor =
                                                    'var(--jp-primary)'
                                            "
                                            onblur="
                                                this.style.borderColor =
                                                    'var(--jp-border-color)'
                                            "
                                        />
                                        <p
                                            v-if="
                                                form.errors.bank_account_number
                                            "
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: #dc2626;
                                                margin: 0;
                                            "
                                        >
                                            {{
                                                form.errors.bank_account_number
                                            }}
                                        </p>
                                    </div>
                                    <div
                                        style="
                                            display: flex;
                                            flex-direction: column;
                                            gap: var(--jp-space-2);
                                        "
                                    >
                                        <label
                                            style="
                                                font-size: var(--jp-text-sm);
                                                font-weight: 600;
                                                color: var(--jp-text-primary);
                                            "
                                            >Nama Pemilik</label
                                        >
                                        <input
                                            v-model="form.bank_account_name"
                                            type="text"
                                            placeholder="Nama sesuai buku tabungan / akun e-wallet"
                                            style="
                                                width: 100%;
                                                padding: var(--jp-space-3);
                                                border: 1px solid
                                                    var(--jp-border-color);
                                                border-radius: var(
                                                    --jp-radius-lg
                                                );
                                                font-size: var(--jp-text-sm);
                                                color: var(--jp-text-primary);
                                                background: var(
                                                    --jp-bg-surface
                                                );
                                                outline: none;
                                                transition: border-color 0.15s;
                                                box-sizing: border-box;
                                            "
                                            onfocus="
                                                this.style.borderColor =
                                                    'var(--jp-primary)'
                                            "
                                            onblur="
                                                this.style.borderColor =
                                                    'var(--jp-border-color)'
                                            "
                                        />
                                        <p
                                            v-if="form.errors.bank_account_name"
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: #dc2626;
                                                margin: 0;
                                            "
                                        >
                                            {{ form.errors.bank_account_name }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <p
                                v-if="(form.errors as any).general"
                                style="
                                    font-size: var(--jp-text-sm);
                                    color: #dc2626;
                                "
                            >
                                {{ (form.errors as any).general }}
                            </p>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="jp-btn jp-btn-primary"
                                style="
                                    width: 100%;
                                    justify-content: center;
                                    gap: 8px;
                                    font-size: var(--jp-text-base);
                                    padding: var(--jp-space-3);
                                "
                            >
                                <i
                                    v-if="!form.processing"
                                    class="fa-solid fa-paper-plane"
                                    aria-hidden="true"
                                ></i>
                                <i
                                    v-else
                                    class="fa-solid fa-spinner fa-spin"
                                    aria-hidden="true"
                                ></i>
                                {{
                                    form.processing
                                        ? 'Mengirim...'
                                        : 'Daftar Sekarang'
                                }}
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>
