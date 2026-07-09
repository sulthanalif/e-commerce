<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const activeTopic = ref('konsultasi-produk');
const topics = [
    {
        key: 'konsultasi-produk',
        icon: 'fa-solid fa-microchip',
        label: 'Konsultasi Produk',
    },
    {
        key: 'rakit-pc',
        icon: 'fa-solid fa-screwdriver-wrench',
        label: 'Rakit PC',
    },
    {
        key: 'garansi',
        icon: 'fa-solid fa-shield-halved',
        label: 'Garansi & Retur',
    },
    { key: 'pesanan', icon: 'fa-solid fa-truck', label: 'Lacak Pesanan' },
    { key: 'lainnya', icon: 'fa-solid fa-ellipsis', label: 'Lainnya' },
];

const form = ref({
    name: '',
    phone: '',
    email: '',
    subject: '',
    message: '',
    consent: false,
});
const formMsg = ref<'success' | 'error' | null>(null);
const submitting = ref(false);

const submitForm = (e: Event) => {
    e.preventDefault();
    if (
        !form.value.name ||
        !form.value.phone ||
        !form.value.email ||
        !form.value.message ||
        !form.value.consent
    ) {
        formMsg.value = 'error';
        return;
    }
    submitting.value = true;
    setTimeout(() => {
        formMsg.value = 'success';
        submitting.value = false;
        form.value = {
            name: '',
            phone: '',
            email: '',
            subject: '',
            message: '',
            consent: false,
        };
    }, 1000);
};

const socialLinks = [
    {
        href: 'https://wa.me/6281280097479',
        icon: 'fa-brands fa-whatsapp',
        label: 'WhatsApp',
    },
    {
        href: 'https://instagram.com/jayapc',
        icon: 'fa-brands fa-instagram',
        label: 'Instagram',
    },
    {
        href: 'https://youtube.com/@jayapc',
        icon: 'fa-brands fa-youtube',
        label: 'YouTube',
    },
    {
        href: 'https://tiktok.com/@jayapc',
        icon: 'fa-brands fa-tiktok',
        label: 'TikTok',
    },
];
</script>

<template>
    <LandingLayout>
        <Head>
            <title>
                Kontak & Help Support — Jaya PC Jakarta | 0812-8009-7479
            </title>
        </Head>

        <main id="jp-main-content" class="jp-page-main">
            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Home</Link>
                        </li>
                        <li
                            class="jp-breadcrumb-item active"
                            aria-current="page"
                        >
                            Kontak &amp; Support
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Page Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <h1 class="jp-shop-page-title">
                        <i
                            class="fa-solid fa-headset"
                            aria-hidden="true"
                            style="
                                color: var(--jp-primary);
                                margin-right: 0.5rem;
                            "
                        ></i>
                        Kontak &amp; Help Support
                    </h1>
                    <p class="jp-shop-page-desc">
                        Tim kami siap membantu — konsultasi produk, info
                        garansi, atau bantuan teknis. Gratis!
                    </p>
                </div>
            </div>

            <!-- Contact Content -->
            <section
                class="jp-section jp-section-sm"
                aria-label="Informasi kontak dan form"
            >
                <div class="jp-container">
                    <div class="jp-contact-layout">
                        <!-- Info Card -->
                        <div
                            class="jp-contact-info-card"
                            aria-label="Informasi kontak Jaya PC"
                        >
                            <h2 class="jp-contact-info-title">Hubungi Kami</h2>
                            <p class="jp-contact-info-desc">
                                Pilih cara yang paling nyaman buatmu. Tim kami
                                siap membalas dalam waktu kurang dari 1 jam pada
                                jam kerja.
                            </p>

                            <div class="jp-contact-info-list">
                                <div class="jp-contact-info-item">
                                    <div
                                        class="jp-contact-info-icon"
                                        style="
                                            background: rgba(37, 211, 102, 0.2);
                                        "
                                    >
                                        <i
                                            class="fa-brands fa-whatsapp"
                                            style="
                                                color: #25d366;
                                                font-size: 1.25rem;
                                            "
                                            aria-hidden="true"
                                        ></i>
                                    </div>
                                    <div>
                                        <div class="jp-contact-info-label">
                                            WhatsApp (Paling Cepat)
                                        </div>
                                        <div class="jp-contact-info-value">
                                            <a
                                                href="https://wa.me/6281280097479"
                                                target="_blank"
                                                rel="noopener"
                                                >0812-8009-7479</a
                                            ><br />
                                            <small
                                                style="
                                                    color: rgba(
                                                        255,
                                                        255,
                                                        255,
                                                        0.5
                                                    );
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                "
                                                >Respons &lt; 1 jam pada jam
                                                kerja</small
                                            >
                                        </div>
                                    </div>
                                </div>
                                <div class="jp-contact-info-item">
                                    <div class="jp-contact-info-icon">
                                        <i
                                            class="fa-solid fa-phone"
                                            aria-hidden="true"
                                        ></i>
                                    </div>
                                    <div>
                                        <div class="jp-contact-info-label">
                                            Telepon
                                        </div>
                                        <div class="jp-contact-info-value">
                                            <a href="tel:+6281280097479"
                                                >0812-8009-7479</a
                                            >
                                        </div>
                                    </div>
                                </div>
                                <div class="jp-contact-info-item">
                                    <div class="jp-contact-info-icon">
                                        <i
                                            class="fa-solid fa-envelope"
                                            aria-hidden="true"
                                        ></i>
                                    </div>
                                    <div>
                                        <div class="jp-contact-info-label">
                                            Email
                                        </div>
                                        <div class="jp-contact-info-value">
                                            <a href="mailto:info@jayapc.com"
                                                >info@jayapc.com</a
                                            ><br />
                                            <small
                                                style="
                                                    color: rgba(
                                                        255,
                                                        255,
                                                        255,
                                                        0.5
                                                    );
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                "
                                                >Dibalas dalam 1×24 jam
                                                kerja</small
                                            >
                                        </div>
                                    </div>
                                </div>
                                <div class="jp-contact-info-item">
                                    <div class="jp-contact-info-icon">
                                        <i
                                            class="fa-solid fa-location-dot"
                                            aria-hidden="true"
                                        ></i>
                                    </div>
                                    <div>
                                        <div class="jp-contact-info-label">
                                            Lokasi Toko
                                        </div>
                                        <div class="jp-contact-info-value">
                                            Jakarta, Indonesia<br />
                                            <small
                                                style="
                                                    color: rgba(
                                                        255,
                                                        255,
                                                        255,
                                                        0.5
                                                    );
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                "
                                                >Hubungi kami untuk alamat
                                                lengkap</small
                                            >
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Jam Operasional -->
                            <div
                                class="jp-contact-hours"
                                aria-label="Jam operasional"
                            >
                                <div class="jp-contact-hours-title">
                                    Jam Operasional
                                </div>
                                <div class="jp-contact-hours-row">
                                    <span>Senin – Jumat</span>
                                    <span class="jp-contact-hours-status"
                                        >09.00 – 18.00 WIB</span
                                    >
                                </div>
                                <div class="jp-contact-hours-row">
                                    <span>Sabtu</span>
                                    <span class="jp-contact-hours-status"
                                        >09.00 – 16.00 WIB</span
                                    >
                                </div>
                                <div class="jp-contact-hours-row">
                                    <span>Minggu &amp; Hari Libur</span>
                                    <span
                                        style="
                                            color: rgba(255, 255, 255, 0.4);
                                            font-size: var(--jp-text-xs);
                                        "
                                        >Tutup</span
                                    >
                                </div>
                            </div>

                            <!-- Social -->
                            <div
                                style="
                                    margin-top: var(--jp-space-6);
                                    position: relative;
                                    z-index: 1;
                                "
                            >
                                <div class="jp-contact-hours-title">
                                    Ikuti Kami
                                </div>
                                <div
                                    style="
                                        display: flex;
                                        gap: var(--jp-space-3);
                                        margin-top: var(--jp-space-3);
                                    "
                                >
                                    <a
                                        v-for="link in socialLinks"
                                        :key="link.label"
                                        :href="link.href"
                                        target="_blank"
                                        rel="noopener"
                                        :aria-label="link.label"
                                        style="
                                            width: 40px;
                                            height: 40px;
                                            border-radius: var(--jp-radius-md);
                                            background: rgba(
                                                255,
                                                255,
                                                255,
                                                0.1
                                            );
                                            display: flex;
                                            align-items: center;
                                            justify-content: center;
                                            color: #fff;
                                            text-decoration: none;
                                            font-size: var(--jp-text-base);
                                        "
                                    >
                                        <i :class="link.icon"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Contact Form -->
                        <div class="jp-contact-form-card">
                            <h2 class="jp-contact-form-title">Kirim Pesan</h2>
                            <p class="jp-contact-form-desc">
                                Pilih topik dan isi form di bawah. Kami akan
                                merespons dalam 1×24 jam kerja.
                            </p>

                            <!-- Topic Selection -->
                            <div
                                class="jp-contact-topic"
                                role="group"
                                aria-label="Pilih topik pesan"
                            >
                                <button
                                    v-for="topic in topics"
                                    :key="topic.key"
                                    :class="[
                                        'jp-contact-topic-btn',
                                        { active: activeTopic === topic.key },
                                    ]"
                                    type="button"
                                    @click="activeTopic = topic.key"
                                >
                                    <i
                                        :class="topic.icon"
                                        aria-hidden="true"
                                    ></i>
                                    {{ topic.label }}
                                </button>
                            </div>

                            <!-- Success Message -->
                            <div
                                v-if="formMsg === 'success'"
                                style="
                                    background: var(--jp-success-subtle);
                                    border: 1px solid var(--jp-success);
                                    border-radius: var(--jp-radius-lg);
                                    padding: var(--jp-space-4);
                                    margin-bottom: var(--jp-space-5);
                                    color: var(--jp-success);
                                "
                            >
                                <i class="fa-solid fa-circle-check"></i>
                                Pesan berhasil dikirim! Tim kami akan
                                menghubungi kamu segera. Atau chat langsung via
                                <a
                                    href="https://wa.me/6281280097479"
                                    target="_blank"
                                    rel="noopener"
                                    style="
                                        color: var(--jp-success);
                                        font-weight: var(--jp-fw-semibold);
                                    "
                                    >WhatsApp</a
                                >
                                untuk respons lebih cepat.
                            </div>

                            <!-- Error Message -->
                            <div
                                v-if="formMsg === 'error'"
                                style="
                                    background: #fef2f2;
                                    border: 1px solid var(--jp-danger);
                                    border-radius: var(--jp-radius-lg);
                                    padding: var(--jp-space-4);
                                    margin-bottom: var(--jp-space-5);
                                    color: var(--jp-danger);
                                "
                            >
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                Mohon lengkapi semua field yang wajib diisi dan
                                centang persetujuan privasi.
                            </div>

                            <form
                                novalidate
                                aria-label="Form kirim pesan"
                                @submit="submitForm"
                            >
                                <div class="jp-form-grid-2">
                                    <div class="jp-form-group">
                                        <label
                                            class="jp-form-label"
                                            for="contactName"
                                            >Nama Lengkap
                                            <span class="required"
                                                >*</span
                                            ></label
                                        >
                                        <input
                                            type="text"
                                            id="contactName"
                                            class="jp-form-control"
                                            placeholder="Budi Santoso"
                                            v-model="form.name"
                                            required
                                            autocomplete="name"
                                        />
                                    </div>
                                    <div class="jp-form-group">
                                        <label
                                            class="jp-form-label"
                                            for="contactPhone"
                                            >No. WhatsApp
                                            <span class="required"
                                                >*</span
                                            ></label
                                        >
                                        <input
                                            type="tel"
                                            id="contactPhone"
                                            class="jp-form-control"
                                            placeholder="08123456789"
                                            v-model="form.phone"
                                            required
                                            autocomplete="tel"
                                        />
                                    </div>
                                    <div
                                        class="jp-form-group jp-form-grid-full"
                                    >
                                        <label
                                            class="jp-form-label"
                                            for="contactEmail"
                                            >Email
                                            <span class="required"
                                                >*</span
                                            ></label
                                        >
                                        <input
                                            type="email"
                                            id="contactEmail"
                                            class="jp-form-control"
                                            placeholder="budi@email.com"
                                            v-model="form.email"
                                            required
                                            autocomplete="email"
                                        />
                                    </div>
                                    <div
                                        class="jp-form-group jp-form-grid-full"
                                    >
                                        <label
                                            class="jp-form-label"
                                            for="contactSubject"
                                            >Subjek</label
                                        >
                                        <input
                                            type="text"
                                            id="contactSubject"
                                            class="jp-form-control"
                                            placeholder="Konsultasi GPU RTX 4090 — Budget 25 juta"
                                            v-model="form.subject"
                                        />
                                    </div>
                                    <div
                                        class="jp-form-group jp-form-grid-full"
                                    >
                                        <label
                                            class="jp-form-label"
                                            for="contactMessage"
                                            >Pesan
                                            <span class="required"
                                                >*</span
                                            ></label
                                        >
                                        <textarea
                                            id="contactMessage"
                                            class="jp-form-control"
                                            rows="5"
                                            v-model="form.message"
                                            required
                                            placeholder="Ceritakan kebutuhanmu — budget, kegunaan PC, game yang dimainkan, dll. Semakin detail semakin baik rekomendasinya!"
                                        ></textarea>
                                    </div>
                                </div>

                                <div
                                    style="
                                        display: flex;
                                        align-items: flex-start;
                                        gap: var(--jp-space-3);
                                        margin-bottom: var(--jp-space-5);
                                        padding: var(--jp-space-4);
                                        background: var(--jp-bg-surface);
                                        border-radius: var(--jp-radius-lg);
                                    "
                                >
                                    <input
                                        type="checkbox"
                                        id="contactConsent"
                                        v-model="form.consent"
                                        required
                                        style="
                                            width: 16px;
                                            height: 16px;
                                            margin-top: 2px;
                                            flex-shrink: 0;
                                            cursor: pointer;
                                        "
                                    />
                                    <label
                                        for="contactConsent"
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-600);
                                            cursor: pointer;
                                            line-height: var(--jp-lh-relaxed);
                                        "
                                    >
                                        Saya setuju bahwa Jaya PC dapat
                                        menghubungi saya kembali melalui nomor
                                        WhatsApp atau email yang saya berikan
                                        untuk keperluan konsultasi dan informasi
                                        produk.
                                    </label>
                                </div>

                                <div
                                    style="
                                        display: flex;
                                        gap: var(--jp-space-3);
                                        flex-wrap: wrap;
                                    "
                                >
                                    <button
                                        type="submit"
                                        class="jp-btn jp-btn-primary jp-btn-lg"
                                        :disabled="submitting"
                                        style="flex: 1; min-width: 160px"
                                    >
                                        <i
                                            class="fa-solid fa-paper-plane"
                                            aria-hidden="true"
                                        ></i>
                                        {{
                                            submitting
                                                ? 'Mengirim...'
                                                : 'Kirim Pesan'
                                        }}
                                    </button>
                                    <a
                                        href="https://wa.me/6281280097479?text=Halo%20Jaya%20PC%2C%20saya%20ingin%20konsultasi"
                                        class="jp-btn jp-btn-wa jp-btn-lg"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <i
                                            class="fa-brands fa-whatsapp"
                                            aria-hidden="true"
                                        ></i>
                                        Chat via WA
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>
