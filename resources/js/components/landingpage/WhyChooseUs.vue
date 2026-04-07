<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import * as LucideIcons from 'lucide-vue-next';

const props = defineProps<{
    data: {
        title: string;
        subtitle: string;
        description: string;
        image: string;
        features: any[];
        consultation_title: string;
        consultation_description: string;
        consultation_button_text: string;
        consultation_button_link: string;
    }
}>();

const getIcon = (name: string) => (LucideIcons as any)[name] || LucideIcons.CheckCircle;
</script>

<template>
    <section class="py-24 bg-[#0b0c10] overflow-hidden">
        <div class="container mx-auto px-6">
            <div class="grid lg:grid-cols-2 gap-16 items-center">
                <div class="space-y-12">
                    <div class="space-y-4">
                        <span class="text-blue-500 font-black tracking-[0.4em] uppercase text-[10px]">—— {{ data.subtitle }}</span>
                        <h2 class="text-4xl lg:text-5xl font-black tracking-tighter text-white uppercase italic leading-[0.9]">{{ data.title }}</h2>
                        <p class="text-slate-400 text-sm max-w-lg leading-relaxed">{{ data.description }}</p>
                    </div>

                    <div class="grid gap-8">
                        <div v-for="(feature, index) in data.features" :key="index" class="flex gap-6 group">
                            <div class="shrink-0 w-14 h-14 rounded-2xl bg-white/5 border border-white/10 flex items-center justify-center text-blue-500 group-hover:bg-blue-600 group-hover:text-white transition-all duration-500 shadow-xl">
                                <component :is="getIcon(feature.icon)" class="w-6 h-6" />
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-white font-black uppercase tracking-widest text-xs">{{ feature.title }}</h4>
                                <p class="text-slate-500 text-xs leading-relaxed">{{ feature.description }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-8 rounded-3xl bg-blue-600 flex flex-col md:flex-row justify-between items-center gap-6 shadow-2xl shadow-blue-600/20">
                        <div class="text-center md:text-left">
                            <h5 class="text-white font-black uppercase tracking-tighter italic text-lg">{{ data.consultation_title }}</h5>
                            <p class="text-blue-100 text-xs">{{ data.consultation_description }}</p>
                        </div>
                        <a :href="data.consultation_button_link" target="_blank" class="px-8 py-3 bg-white text-blue-600 rounded-full font-black uppercase tracking-widest text-[10px] hover:scale-105 transition-transform">
                            {{ data.consultation_button_text }}
                        </a>
                    </div>
                </div>

                <div class="relative">
                    <div class="absolute -inset-4 bg-blue-600/20 blur-[100px] rounded-full"></div>
                    <div class="relative rounded-[40px] border border-white/10 overflow-hidden bg-slate-900 shadow-2xl animate-float">
                        <img :src="'/storage/' + data.image" class="w-full h-auto" alt="Why Choose Us" />
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
