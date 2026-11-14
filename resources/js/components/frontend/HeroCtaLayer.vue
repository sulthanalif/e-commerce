<script setup lang="ts">
// Tombol banner yang posisinya diatur bebas oleh admin. Dipakai di dua tempat:
// slide hero di Home.vue dan preview di form Header admin. Karena komponennya
// satu dan semua ukuran memakai cqw (persen lebar banner), preview yang
// diperkecil adalah salinan yang sama persis dengan banner di halaman depan.
import type { HeroCtaKey, HeroCtaPos, PlacedHeroCta as PlacedItem } from '@/lib/heroCta';
import { ref } from 'vue';

const props = defineProps<{ items: PlacedItem[]; editable?: boolean }>();
const emit = defineEmits<{ move: [key: HeroCtaKey, pos: HeroCtaPos] }>();

const layer = ref<HTMLElement | null>(null);
const clamp = (v: number, max: number) => Math.round(Math.min(Math.max(v, 0), Math.max(max, 0)) * 10) / 10;

// Batas kanan/bawah = 100% dikurangi ukuran tombol, supaya tombol tidak keluar banner.
const place = (el: HTMLElement, key: HeroCtaKey, x: number, y: number) => {
    const box = layer.value!.getBoundingClientRect();
    const btn = el.getBoundingClientRect();
    emit('move', key, {
        x: clamp(x, 100 - (btn.width / box.width) * 100),
        y: clamp(y, 100 - (btn.height / box.height) * 100),
    });
};

let drag: { key: HeroCtaKey; el: HTMLElement; dx: number; dy: number } | null = null;

const onPointerDown = (e: PointerEvent, item: PlacedItem) => {
    if (!props.editable) return;
    const el = e.currentTarget as HTMLElement;
    const btn = el.getBoundingClientRect();
    drag = { key: item.key, el, dx: e.clientX - btn.left, dy: e.clientY - btn.top };
    el.setPointerCapture(e.pointerId);
    e.preventDefault();
};
const onPointerMove = (e: PointerEvent) => {
    if (!drag) return;
    const box = layer.value!.getBoundingClientRect();
    place(
        drag.el,
        drag.key,
        ((e.clientX - drag.dx - box.left) / box.width) * 100,
        ((e.clientY - drag.dy - box.top) / box.height) * 100,
    );
};
const onPointerUp = () => (drag = null);

const STEP: Record<string, [number, number]> = {
    ArrowLeft: [-1, 0],
    ArrowRight: [1, 0],
    ArrowUp: [0, -1],
    ArrowDown: [0, 1],
};
const onKeydown = (e: KeyboardEvent, item: PlacedItem) => {
    const step = STEP[e.key];
    if (!props.editable || !step) return;
    e.preventDefault();
    const size = e.shiftKey ? 5 : 0.5;
    place(e.currentTarget as HTMLElement, item.key, item.pos.x + step[0] * size, item.pos.y + step[1] * size);
};
</script>

<template>
    <div ref="layer" class="jp-hero-cta-layer" :class="{ 'is-editable': editable }">
        <component
            :is="editable ? 'button' : 'a'"
            v-for="item in items"
            :key="item.key"
            :type="editable ? 'button' : undefined"
            :href="editable ? undefined : item.href"
            :target="!editable && item.variant === 'wa' ? '_blank' : undefined"
            :rel="!editable && item.variant === 'wa' ? 'noopener' : undefined"
            :aria-label="
                editable
                    ? `${item.label}: ${item.text}. Posisi ${item.pos.x}% dari kiri, ${item.pos.y}% dari atas. Geser dengan tombol panah, tahan Shift untuk langkah besar.`
                    : undefined
            "
            :class="['jp-hero-cta', `is-${item.variant}`]"
            :style="{ left: `${item.pos.x}%`, top: `${item.pos.y}%` }"
            @pointerdown="onPointerDown($event, item)"
            @pointermove="onPointerMove"
            @pointerup="onPointerUp"
            @pointercancel="onPointerUp"
            @keydown="onKeydown($event, item)"
        >
            <i v-if="item.icon" :class="item.icon" aria-hidden="true"></i>
            {{ item.text }}
        </component>
    </div>
</template>

<style scoped>
/* Layer selebar slide, jadi 1cqw = 1% lebar banner. Ukuran tombol diambil
 * dari .jp-btn-lg (16px di banner 1280px) lalu diskalakan ikut banner. */
.jp-hero-cta-layer {
    position: absolute;
    inset: 0;
    z-index: 3;
    container-type: inline-size;
    pointer-events: none;
}
.jp-hero-cta {
    position: absolute;
    display: inline-flex;
    align-items: center;
    gap: 0.5em;
    padding: 0.9em 1.8em;
    font-family: 'Inter', sans-serif;
    font-size: 1.25cqw;
    font-weight: 600;
    line-height: 1;
    white-space: nowrap;
    text-decoration: none;
    border: 0.125em solid transparent;
    border-radius: 0.5em;
    cursor: pointer;
    pointer-events: auto;
    transition: background-color 0.15s, border-color 0.15s;
}
.jp-hero-cta:focus-visible {
    outline: 0.15em solid #fff;
    outline-offset: 0.2em;
    box-shadow: 0 0 0 0.3em #1e3a8a;
}
.jp-hero-cta.is-accent {
    background: #f97316;
    border-color: #f97316;
    color: #fff;
}
.jp-hero-cta.is-accent:hover {
    background: #ea6c0a;
    border-color: #ea6c0a;
}
.jp-hero-cta.is-wa {
    background: #25d366;
    border-color: #25d366;
    color: #fff;
}
.jp-hero-cta.is-wa:hover {
    background: #1da851;
    border-color: #1da851;
}
/* Sama dengan CTA kedua mode outline yang sudah ada di hero. */
.jp-hero-cta.is-outline {
    background: transparent;
    border-color: rgba(255, 255, 255, 0.5);
    color: #fff;
}
.jp-hero-cta.is-outline:hover {
    background: #1e3a8a;
    border-color: #1e3a8a;
}
.is-editable .jp-hero-cta {
    cursor: grab;
    touch-action: none;
    user-select: none;
}
.is-editable .jp-hero-cta:active {
    cursor: grabbing;
}
</style>
