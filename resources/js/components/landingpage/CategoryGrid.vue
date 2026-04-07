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
    <section class="py-24 bg-[#0b0c10]">
        <div class="container mx-auto px-6">

            <div class="flex flex-col md:flex-row justify-between items-end mb-16 gap-6">
                <div class="space-y-2">
                    <span class="text-blue-500 font-black tracking-[0.4em] uppercase text-[10px]">—— {{ subtitle }}</span>
                    <h2 class="text-4xl lg:text-5xl font-black tracking-tighter text-white uppercase italic">{{ title }}</h2>
                </div>
                <Link :href="buttonLink" class="group flex items-center gap-4 text-[10px] font-black uppercase tracking-[0.3em] text-slate-500 hover:text-white transition-all">
                    {{ buttonText }}
                    <div class="w-12 h-[2px] bg-slate-800 group-hover:w-20 group-hover:bg-blue-600 transition-all"></div>
                </Link>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8 gap-4">
                <Link v-for="cat in categories" :key="cat.id" :href="`/category/${cat.slug}`"
                    class="group relative p-8 rounded-2xl bg-white/[0.03] border border-white/5 hover:border-blue-600/50 transition-all duration-500 text-center flex flex-col items-center gap-5"
                >
                    <div class="w-14 h-14 rounded-2xl bg-slate-900 border border-white/10 flex items-center justify-center text-slate-500 group-hover:text-blue-500 group-hover:scale-110 group-hover:rotate-6 transition-all duration-500 shadow-xl">
                        <component :is="getIcon(cat.icon)" class="w-7 h-7" />
                    </div>
                    <span class="text-[9px] font-black uppercase tracking-[0.2em] text-slate-400 group-hover:text-white transition-colors">{{ cat.name }}</span>

                    <div class="absolute inset-0 bg-blue-600/5 opacity-0 group-hover:opacity-100 transition-opacity blur-2xl"></div>
                </Link>
            </div>
        </div>
    </section>
</template>
