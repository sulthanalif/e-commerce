<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import * as LucideIcons from 'lucide-vue-next';

const props = defineProps<{
    title: string;
    subtitle: string;
    categories: any[];
    buttonText: string;
    buttonLink: string;
}>();

// Helper untuk ambil icon secara dinamis
const getIcon = (name: string) => (LucideIcons as any)[name] || LucideIcons.Box;
</script>

<template>
    <section class="bg-[#0b0c10] py-24">
        <div class="container mx-auto px-6">
            <div
                class="mb-16 flex flex-col items-end justify-between gap-6 md:flex-row"
            >
                <div class="space-y-2">
                    <span
                        class="text-[10px] font-black tracking-[0.4em] text-blue-500 uppercase"
                        >—— {{ subtitle }}</span
                    >
                    <h2
                        class="text-4xl font-black tracking-tighter text-white uppercase italic lg:text-5xl"
                    >
                        {{ title }}
                    </h2>
                </div>
                <Link
                    :href="buttonLink"
                    class="group flex items-center gap-4 text-[10px] font-black tracking-[0.3em] text-slate-500 uppercase transition-all hover:text-white"
                >
                    {{ buttonText }}
                    <div
                        class="h-[2px] w-12 bg-slate-800 transition-all group-hover:w-20 group-hover:bg-blue-600"
                    ></div>
                </Link>
            </div>

            <div
                class="grid grid-cols-2 gap-4 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8"
            >
                <Link
                    v-for="cat in categories"
                    :key="cat.id"
                    :href="`/category/${cat.slug}`"
                    class="group relative flex flex-col items-center gap-5 rounded-2xl border border-white/5 bg-white/[0.03] p-8 text-center transition-all duration-500 hover:border-blue-600/50"
                >
                    <div
                        class="flex h-14 w-14 items-center justify-center rounded-2xl border border-white/10 bg-slate-900 text-slate-500 shadow-xl transition-all duration-500 group-hover:scale-110 group-hover:rotate-6 group-hover:text-blue-500"
                    >
                        <component :is="getIcon(cat.icon)" class="h-7 w-7" />
                    </div>
                    <span
                        class="text-[9px] font-black tracking-[0.2em] text-slate-400 uppercase transition-colors group-hover:text-white"
                        >{{ cat.name }}</span
                    >

                    <div
                        class="absolute inset-0 bg-blue-600/5 opacity-0 blur-2xl transition-opacity group-hover:opacity-100"
                    ></div>
                </Link>
            </div>
        </div>
    </section>
</template>
