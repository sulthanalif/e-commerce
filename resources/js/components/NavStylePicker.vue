<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { NAV_STYLE_DEFAULT, NAV_STYLE_VARIANTS, type NavStyle, navStyleVars } from '@/lib/navStyle';
import { computed } from 'vue';

const style = defineModel<NavStyle>({ required: true });
const props = defineProps<{ items: { title: string; is_highlight: boolean }[] }>();

const set = (patch: Partial<NavStyle>) => (style.value = { ...style.value, ...patch });

const vars = computed(() => navStyleVars(style.value));

/** Menu sungguhan dari form. Satu menu dicontohkan aktif, dan satu highlight kalau belum ada yang dipilih. */
const preview = computed(() => {
    const named = props.items.filter((m) => m.title.trim()).slice(0, 5);
    const list = named.length >= 3
        ? named.map((m) => ({ title: m.title, highlight: m.is_highlight }))
        : ['Menu 1', 'Menu 2', 'Menu 3'].map((title) => ({ title, highlight: false }));

    const sample = list.some((m) => m.highlight) ? null : list[1];
    if (sample) sample.highlight = true;

    const active = list.find((m) => !m.highlight) ?? list[0];

    return { list, active, sample };
});
</script>

<template>
    <section class="space-y-4 rounded-xl border p-4" aria-labelledby="nav-style-title">
        <div>
            <h3 id="nav-style-title" class="text-sm font-semibold">Gaya Menu Aktif dan Highlight</h3>
            <p class="text-xs text-muted-foreground">Preview berubah langsung. Klik Simpan Perubahan untuk menerapkannya ke toko.</p>
        </div>

        <div class="nav-preview" :data-nav-style="style.variant" :style="vars" aria-hidden="true">
            <span
                v-for="m in preview.list"
                :key="m.title"
                class="nav-preview-item jp-nav-link"
                :class="{ highlight: m.highlight, active: m === preview.active }"
                >{{ m.title }}</span
            >
            <span class="nav-preview-cta">Rakit PC</span>
        </div>
        <p class="text-xs text-muted-foreground">
            Contoh: "{{ preview.active.title }}" sebagai menu aktif<template v-if="preview.sample">, "{{ preview.sample.title }}" sebagai highlight</template>.
        </p>

        <fieldset class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-4">
            <legend class="mb-1.5 text-xs font-medium">Pilihan gaya</legend>
            <label
                v-for="v in NAV_STYLE_VARIANTS"
                :key="v.value"
                class="flex min-h-11 cursor-pointer items-start gap-2 rounded-lg border p-3 has-[:checked]:border-primary has-[:checked]:bg-primary/5"
            >
                <input
                    type="radio"
                    name="navbar-style-variant"
                    class="mt-0.5 accent-[var(--primary)]"
                    :checked="style.variant === v.value"
                    @change="set({ variant: v.value })"
                />
                <span>
                    <span class="block text-sm font-medium">{{ v.title }}</span>
                    <span class="block text-xs text-muted-foreground">{{ v.desc }}</span>
                </span>
            </label>
        </fieldset>

        <div class="flex flex-wrap items-end gap-4">
            <label class="text-xs font-medium">
                <span class="mb-1 block">Warna menu aktif</span>
                <input
                    type="color"
                    class="block h-11 w-20 cursor-pointer rounded-md border p-1"
                    :value="style.active_color"
                    @input="set({ active_color: ($event.target as HTMLInputElement).value })"
                />
            </label>
            <label class="text-xs font-medium">
                <span class="mb-1 block">Warna highlight</span>
                <input
                    type="color"
                    class="block h-11 w-20 cursor-pointer rounded-md border p-1"
                    :value="style.highlight_color"
                    @input="set({ highlight_color: ($event.target as HTMLInputElement).value })"
                />
            </label>
            <Button
                type="button"
                variant="outline"
                class="min-h-11"
                @click="set({ active_color: NAV_STYLE_DEFAULT.active_color, highlight_color: NAV_STYLE_DEFAULT.highlight_color })"
            >
                Kembalikan warna bawaan
            </Button>
        </div>
    </section>
</template>

<style scoped>
.nav-preview {
    display: flex;
    align-items: center;
    gap: 4px;
    height: 64px;
    padding: 0 16px;
    overflow-x: auto;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
}
.nav-preview-item {
    display: flex;
    align-items: center;
    height: 100%;
    padding: 8px 12px;
    font-size: 14px;
    font-weight: 500;
    color: #334155;
    white-space: nowrap;
    border-radius: 8px;
}
/* Tombol toko yang asli, supaya terlihat apakah highlight bersaing dengannya. */
.nav-preview-cta {
    margin-left: auto;
    padding: 8px 16px;
    font-size: 14px;
    font-weight: 600;
    color: #fff;
    white-space: nowrap;
    background: #f97316;
    border-radius: 8px;
}
</style>
