<script setup lang="ts">
import { SLOTS } from '@/composables/usePcSlots';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Package, Trash2, Wrench } from 'lucide-vue-next';

interface BuildComponent {
    item_id: string;
    slot: string;
    product_id: string;
    name: string;
    brand: string;
    price: number;
    orig_price: number | null;
    qty: number;
    image: string;
}

interface Build {
    id: string;
    name: string;
    /** Satu slot bisa berisi beberapa komponen (mis. Storage = SSD + HDD). */
    components: Record<string, BuildComponent[]>;
    total_price: number;
}

defineProps<{ builds: Build[] }>();

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

/** Komponen build diratakan jadi satu daftar, urut sesuai urutan slot baku. */
const flatComponents = (build: Build) =>
    SLOTS.flatMap((s) => build.components[s.key] ?? []);

const deleteBuild = (id: string) => {
    if (!confirm('Hapus build ini?')) return;
    router.delete(route('pc-builds.destroy', id), { preserveScroll: true });
};
</script>

<template>
    <LandingLayout>
        <Head title="Build Saya" />

        <main id="jp-main-content" class="jp-page-main">
            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Home</Link>
                        </li>
                        <li class="jp-breadcrumb-item">
                            <Link href="/account">Akun</Link>
                        </li>
                        <li class="jp-breadcrumb-item active">Build Saya</li>
                    </ol>
                </div>
            </div>

            <!-- Page Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <h1 class="jp-shop-page-title">
                        <Wrench
                            style="
                                display: inline;
                                width: 28px;
                                height: 28px;
                                color: var(--jp-primary);
                                margin-right: 0.5rem;
                                vertical-align: middle;
                            "
                            aria-hidden="true"
                        />
                        Build Saya
                    </h1>
                    <p class="jp-shop-page-desc">
                        Rakitan PC yang pernah kamu simpan sendiri
                    </p>
                </div>
            </div>

            <section class="jp-section jp-section-sm">
                <div class="jp-container" style="max-width: 800px">
                    <!-- Empty State -->
                    <div
                        v-if="builds.length === 0"
                        style="
                            text-align: center;
                            padding: var(--jp-space-16) var(--jp-space-4);
                            background: #fff;
                            border: 1px solid var(--jp-gray-100);
                            border-radius: var(--jp-radius-xl);
                        "
                    >
                        <div
                            style="
                                width: 80px;
                                height: 80px;
                                border-radius: 50%;
                                background: var(--jp-gray-50);
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                margin: 0 auto var(--jp-space-5);
                            "
                        >
                            <Package
                                style="
                                    width: 36px;
                                    height: 36px;
                                    color: var(--jp-gray-300);
                                "
                            />
                        </div>
                        <h2
                            style="
                                font-size: var(--jp-text-lg);
                                font-weight: var(--jp-fw-bold);
                                color: var(--jp-gray-700);
                                margin-bottom: var(--jp-space-2);
                            "
                        >
                            Belum ada build tersimpan
                        </h2>
                        <p
                            style="
                                font-size: var(--jp-text-sm);
                                color: var(--jp-gray-400);
                                margin-bottom: var(--jp-space-6);
                            "
                        >
                            Rakit PC sendiri di halaman PC Configurator dan
                            simpan builtmu.
                        </p>
                        <Link href="/pc-builder" class="jp-btn jp-btn-primary"
                            >Rakit PC Sekarang</Link
                        >
                    </div>

                    <!-- Build List -->
                    <div
                        v-else
                        style="
                            display: flex;
                            flex-direction: column;
                            gap: var(--jp-space-5);
                        "
                    >
                        <div
                            v-for="build in builds"
                            :key="build.id"
                            class="jp-pkg-card"
                        >
                            <div class="jp-pkg-card-header">
                                <div class="jp-pkg-title">{{ build.name }}</div>
                                <button
                                    class="jp-btn jp-btn-ghost jp-btn-sm"
                                    type="button"
                                    @click="deleteBuild(build.id)"
                                    aria-label="Hapus build"
                                >
                                    <Trash2
                                        style="width: 14px; height: 14px"
                                        aria-hidden="true"
                                    />
                                    Hapus
                                </button>
                            </div>
                            <div>
                                <div
                                    v-for="comp in flatComponents(build)"
                                    :key="comp.item_id"
                                    class="jp-builder-comp-row"
                                >
                                    <div class="jp-builder-comp-slot">
                                        {{ comp.slot.toUpperCase() }}
                                    </div>
                                    <div
                                        class="jp-builder-comp-info"
                                        style="
                                            display: flex;
                                            align-items: center;
                                            gap: 10px;
                                            flex: 1;
                                        "
                                    >
                                        <img
                                            v-if="comp.image"
                                            :src="comp.image"
                                            :alt="comp.name"
                                            style="
                                                width: 36px;
                                                height: 36px;
                                                object-fit: contain;
                                                border-radius: 6px;
                                                border: 1px solid
                                                    var(--jp-border-color);
                                                flex-shrink: 0;
                                            "
                                        />
                                        <div>
                                            <div class="jp-builder-comp-brand">
                                                {{ comp.brand }}
                                            </div>
                                            <Link
                                                :href="`/product/${comp.product_id}`"
                                                class="jp-builder-comp-name"
                                                style="
                                                    color: inherit;
                                                    text-decoration: none;
                                                "
                                            >
                                                {{ comp.name }}
                                                <span
                                                    v-if="comp.qty > 1"
                                                    style="
                                                        font-weight: 700;
                                                        color: var(--jp-primary);
                                                    "
                                                    >× {{ comp.qty }}</span
                                                >
                                            </Link>
                                        </div>
                                    </div>
                                    <div
                                        style="
                                            text-align: right;
                                            flex-shrink: 0;
                                        "
                                    >
                                        <div class="jp-builder-comp-price">
                                            {{ fmt(comp.price * comp.qty) }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="jp-builder-total-row">
                                <span class="jp-builder-total-label"
                                    >Estimasi Total</span
                                >
                                <span
                                    class="jp-builder-total-price jp-price jp-price-sale"
                                    >{{ fmt(build.total_price) }}</span
                                >
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>
