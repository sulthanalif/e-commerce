<script setup lang="ts">
import { Gamepad2, Monitor, Palette, ArrowRight } from 'lucide-vue-next';

defineProps<{ data: any }>();
</script>

<template>
    <section class="py-24 bg-[#0b0c10] relative overflow-hidden border-b border-white/5">
        <div class="container mx-auto px-6">
            <div class="grid lg:grid-cols-2 gap-16 items-center">
                <div class="space-y-8 order-2 lg:order-1">
                    <div class="space-y-4">
                        <span class="text-blue-500 font-black tracking-[0.4em] uppercase text-[10px]">—— {{ data.configurator_title }}</span>
                        <h2 class="text-5xl lg:text-7xl font-black tracking-tighter text-white uppercase italic leading-[0.85]">{{ data.hero_title }}</h2>
                        <p class="text-slate-400 text-sm max-w-lg leading-relaxed mt-4">{{ data.hero_description }}</p>
                    </div>

                    <div class="grid grid-cols-3 gap-4">
                        <div v-for="usage in data.usages" :key="usage.name" class="p-6 rounded-2xl bg-white/5 border border-white/5 text-center group hover:border-blue-500/50 transition-all">
                            <div class="text-slate-500 group-hover:text-blue-500 transition-colors mb-3 flex justify-center">
                                <component :is="usage.icon === 'Gamepad2' ? Gamepad2 : usage.icon === 'Palette' ? Palette : Monitor" class="w-8 h-8" />
                            </div>
                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest group-hover:text-white">{{ usage.name }}</span>
                        </div>
                    </div>

                    <button class="w-full py-6 bg-white text-dark-bg rounded-2xl font-black uppercase tracking-[0.3em] text-xs hover:bg-blue-600 hover:text-white transition-all shadow-2xl flex items-center justify-center gap-4">
                        Mulai Rakit Sekarang
                        <ArrowRight class="w-4 h-4" />
                    </button>
                </div>

                <div class="order-1 lg:order-2 relative">
                    <div class="absolute inset-0 bg-blue-600/10 blur-[150px] rounded-full"></div>
                    <img :src="'/storage/' + data.pc_image" class="w-full h-auto relative z-10 scale-110 drop-shadow-[0_35px_35px_rgba(37,99,235,0.2)]" alt="PC Gaming" />
                </div>
            </div>
        </div>
    </section>
</template>
