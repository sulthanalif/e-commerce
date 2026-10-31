<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface Reward {
    id: string;
    name: string;
    description: string | null;
    image: string | null;
    points_cost: number;
    stock: number | null;
    product_id: string | null;
}

interface Redemption {
    id: string;
    reward_name: string;
    points: number;
    status: 'pending' | 'processing' | 'completed' | 'rejected';
    status_label: string;
    admin_note: string | null;
    created_at: string;
}

const props = defineProps<{
    balance: number;
    rewards: Reward[];
    redemptions: Redemption[];
    nextReset: string | null;
}>();

const page = usePage();
const error = computed(() => (page.props.errors as Record<string, string>)?.reward);

const fmt = (n: number) => new Intl.NumberFormat('id-ID').format(n);
const soldOut = (r: Reward) => r.stock !== null && r.stock < 1;
const short = (r: Reward) => Math.max(0, r.points_cost - props.balance);

const busyId = ref<string | null>(null);
const redeem = (r: Reward) => {
    // Konfirmasi bawaan browser: bisa dipakai keyboard dan pembaca layar tanpa komponen tambahan.
    if (!window.confirm(`Tukar ${fmt(r.points_cost)} poin dengan ${r.name}?`)) return;
    busyId.value = r.id;
    router.post(`/my-points/rewards/${r.id}`, {}, {
        preserveScroll: true,
        onFinish: () => (busyId.value = null),
    });
};
</script>

<template>
    <LandingLayout>
        <Head title="Tukar Poin" />

        <main id="jp-main-content" class="jp-page-main">
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item"><Link href="/">Home</Link></li>
                        <li class="jp-breadcrumb-item"><Link href="/my-points">Poin Saya</Link></li>
                        <li class="jp-breadcrumb-item active">Tukar Poin</li>
                    </ol>
                </div>
            </div>

            <section class="jp-section jp-section-sm">
                <div class="jp-container rw">
                    <div class="rw-head">
                        <h1 class="rw-title">Tukar Poin</h1>
                        <p class="rw-balance">
                            Saldo kamu <strong>{{ fmt(balance) }} poin</strong>
                        </p>
                    </div>
                    <p v-if="nextReset" class="rw-reset">
                        Saldo poin direset pada {{ nextReset }}. Tukar sebelum tanggal itu supaya poinmu tidak hangus.
                    </p>

                    <p v-if="error" role="alert" class="rw-error">{{ error }}</p>

                    <div v-if="rewards.length === 0" class="rw-empty">
                        <p class="rw-empty-title">Belum ada hadiah yang bisa ditukar</p>
                        <p>Hadiah baru akan muncul di sini. Sementara itu, poinmu tetap tersimpan.</p>
                    </div>

                    <ul v-else class="rw-grid">
                        <li v-for="r in rewards" :key="r.id" class="rw-card">
                            <div class="rw-img">
                                <img v-if="r.image" :src="`/storage/${r.image}`" :alt="r.name" loading="lazy" />
                            </div>
                            <div class="rw-body">
                                <h2 class="rw-name">{{ r.name }}</h2>
                                <p v-if="r.description" class="rw-desc">{{ r.description }}</p>
                                <Link v-if="r.product_id" :href="`/product/${r.product_id}`" class="rw-product">
                                    Lihat detail produk
                                </Link>
                                <div class="rw-price">
                                    <p class="rw-cost">{{ fmt(r.points_cost) }} poin</p>
                                    <p v-if="r.stock !== null && r.stock > 0 && r.stock <= 5" class="rw-stock">Sisa {{ r.stock }}</p>
                                </div>

                                <button
                                    type="button"
                                    class="rw-btn"
                                    :disabled="soldOut(r) || short(r) > 0 || busyId !== null"
                                    @click="redeem(r)"
                                >
                                    <template v-if="busyId === r.id">Menukar...</template>
                                    <template v-else-if="soldOut(r)">Stok habis</template>
                                    <template v-else-if="short(r) > 0">Kurang {{ fmt(short(r)) }} poin</template>
                                    <template v-else>Tukar</template>
                                </button>
                            </div>
                        </li>
                    </ul>

                    <h2 class="rw-h2">Penukaran saya</h2>
                    <p v-if="redemptions.length === 0" class="rw-muted">Kamu belum pernah menukar poin.</p>
                    <ul v-else class="rw-list">
                        <li v-for="x in redemptions" :key="x.id" class="rw-row">
                            <div class="rw-row-main">
                                <p class="rw-row-name">{{ x.reward_name }}</p>
                                <p class="rw-row-meta">{{ x.created_at }} · {{ fmt(x.points) }} poin</p>
                                <p v-if="x.admin_note" class="rw-row-note">Catatan admin: {{ x.admin_note }}</p>
                            </div>
                            <span :class="['rw-status', `is-${x.status}`]">{{ x.status_label }}</span>
                        </li>
                    </ul>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>

<style scoped>
.rw {
    max-width: 960px;
}
.rw-head {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    justify-content: space-between;
    gap: var(--jp-space-2) var(--jp-space-6);
    margin-bottom: var(--jp-space-2);
}
.rw-title {
    font-size: var(--jp-text-2xl);
    font-weight: 700;
    color: var(--jp-gray-900);
    margin: 0;
}
.rw-balance {
    margin: 0;
    font-size: var(--jp-text-base);
    color: var(--jp-gray-700);
}
.rw-balance strong {
    color: var(--jp-primary);
    font-variant-numeric: tabular-nums;
}
.rw-reset {
    margin: 0 0 var(--jp-space-6);
    font-size: var(--jp-text-sm);
    color: #92400e;
}
.rw-error {
    margin: 0 0 var(--jp-space-4);
    padding: var(--jp-space-3) var(--jp-space-4);
    border: 1px solid #fecaca;
    border-radius: var(--jp-radius-md);
    background: #fef2f2;
    color: #991b1b;
    font-size: var(--jp-text-sm);
}
.rw-empty {
    margin-top: var(--jp-space-6);
    padding: var(--jp-space-8) var(--jp-space-6);
    border: 1px dashed var(--jp-gray-300);
    border-radius: var(--jp-radius-lg);
    font-size: var(--jp-text-sm);
    color: var(--jp-gray-600);
}
.rw-empty p {
    margin: 0;
}
.rw-empty-title {
    font-size: var(--jp-text-base);
    font-weight: 600;
    color: var(--jp-gray-900);
    margin-bottom: var(--jp-space-1) !important;
}
.rw-grid {
    list-style: none;
    margin: var(--jp-space-6) 0 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: var(--jp-space-4);
}
.rw-card {
    display: flex;
    flex-direction: column;
    border: 1px solid var(--jp-gray-200);
    border-radius: var(--jp-radius-lg);
    background: #fff;
    overflow: hidden;
}
.rw-img {
    aspect-ratio: 1;
    background: var(--jp-gray-100);
}
.rw-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.rw-body {
    display: flex;
    flex: 1;
    flex-direction: column;
    padding: var(--jp-space-4);
}
.rw-name {
    margin: 0;
    font-size: var(--jp-text-base);
    font-weight: 600;
    color: var(--jp-gray-900);
}
.rw-desc {
    margin: var(--jp-space-1) 0 0;
    font-size: var(--jp-text-sm);
    color: var(--jp-gray-600);
}
.rw-product {
    display: inline-block;
    margin-top: var(--jp-space-1);
    padding: var(--jp-space-1) 0;
    font-size: var(--jp-text-sm);
    font-weight: 600;
    color: var(--jp-primary);
}
.rw-product:focus-visible {
    outline: 2px solid var(--jp-primary);
    outline-offset: 2px;
}
.rw-cost {
    margin: var(--jp-space-3) 0 0;
    font-size: var(--jp-text-md);
    font-weight: 700;
    color: var(--jp-primary);
    font-variant-numeric: tabular-nums;
}
.rw-stock {
    margin: 2px 0 0;
    font-size: var(--jp-text-xs);
    font-weight: 600;
    color: #c2410c;
}
.rw-btn {
    margin-top: auto;
    min-height: 44px;
    border: 0;
    border-radius: var(--jp-radius-md);
    background: var(--jp-primary);
    color: #fff;
    font-size: var(--jp-text-sm);
    font-weight: 600;
    cursor: pointer;
}
.rw-price {
    margin-bottom: var(--jp-space-4);
}
.rw-btn:hover:not(:disabled) {
    background: var(--jp-primary-dark);
}
.rw-btn:disabled {
    background: var(--jp-gray-100);
    color: var(--jp-gray-600);
    cursor: not-allowed;
}
.rw-btn:focus-visible {
    outline: 2px solid var(--jp-primary);
    outline-offset: 2px;
}
.rw-h2 {
    font-size: var(--jp-text-md);
    font-weight: 700;
    color: var(--jp-gray-900);
    margin: var(--jp-space-10) 0 var(--jp-space-3);
}
.rw-muted {
    margin: 0;
    font-size: var(--jp-text-sm);
    color: var(--jp-gray-600);
}
.rw-list {
    list-style: none;
    margin: 0;
    padding: 0;
    border-top: 1px solid var(--jp-gray-200);
}
.rw-row {
    display: flex;
    align-items: flex-start;
    gap: var(--jp-space-4);
    padding: var(--jp-space-4) 0;
    border-bottom: 1px solid var(--jp-gray-200);
}
.rw-row-main {
    flex: 1;
    min-width: 0;
}
.rw-row-name {
    margin: 0;
    font-size: var(--jp-text-sm);
    font-weight: 600;
    color: var(--jp-gray-900);
}
.rw-row-meta,
.rw-row-note {
    margin: 2px 0 0;
    font-size: var(--jp-text-xs);
    color: var(--jp-gray-600);
}
/* Status adalah label fungsional, warnanya mengikuti token semantik DESIGN.md versi gelap (AA). */
.rw-status {
    flex-shrink: 0;
    padding: 2px 10px;
    border-radius: var(--jp-radius-sm);
    font-size: var(--jp-text-xs);
    font-weight: 600;
}
.rw-status.is-pending {
    background: #fffbeb;
    color: #92400e;
}
.rw-status.is-processing {
    background: var(--jp-primary-subtle);
    color: var(--jp-primary);
}
.rw-status.is-completed {
    background: #f0fdf4;
    color: #15803d;
}
.rw-status.is-rejected {
    background: #fef2f2;
    color: #b91c1c;
}
@media (max-width: 480px) {
    .rw-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: var(--jp-space-3);
    }
    .rw-body {
        padding: var(--jp-space-3);
    }
}
</style>
