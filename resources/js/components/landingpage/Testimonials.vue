<script setup lang="ts">
import { Star } from 'lucide-vue-next';

defineProps<{
    data: {
        title: string;
        subtitle: string;
        rating_score: string;
        rating_count_text: string;
        list: any[];
        stats: any[];
    }
}>();
</script>

<template>
    <section class="py-24 bg-[#0b0c10] border-t border-white/5">
        <div class="container mx-auto px-6">
            <div class="flex flex-col lg:flex-row justify-between items-center mb-16 gap-8">
                <div class="text-center lg:text-left space-y-2">
                    <span class="text-blue-500 font-black tracking-[0.4em] uppercase text-[10px]">—— {{ data.subtitle }}</span>
                    <h2 class="text-4xl lg:text-5xl font-black tracking-tighter text-white uppercase italic">{{ data.title }}</h2>
                </div>

                <div class="flex items-center gap-6 p-6 rounded-3xl bg-white/5 border border-white/5 shadow-inner">
                    <div class="text-center">
                        <div class="text-3xl font-black text-white italic">{{ data.rating_score }}</div>
                        <div class="flex text-amber-500 gap-1 mt-1">
                            <Star v-for="i in 5" :key="i" class="w-3 h-3 fill-current" />
                        </div>
                    </div>
                    <div class="w-px h-12 bg-white/10"></div>
                    <div class="text-[10px] font-black uppercase tracking-[0.2em] text-slate-500 max-w-[80px]">
                        {{ data.rating_count_text }}
                    </div>
                </div>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6 mb-20">
                <div v-for="(testi, index) in data.list" :key="index" class="p-8 rounded-3xl bg-white/[0.02] border border-white/5 hover:bg-white/[0.04] transition-all flex flex-col justify-between gap-6">
                    <p class="text-slate-400 text-sm italic leading-relaxed">"{{ testi.content }}"</p>
                    <div class="flex items-center gap-4">
                        <div :class="testi.color" class="w-10 h-10 rounded-full flex items-center justify-center text-white font-black text-[10px] shadow-lg uppercase">
                            {{ testi.initials }}
                        </div>
                        <div>
                            <h4 class="text-white font-bold text-xs uppercase">{{ testi.name }}</h4>
                            <p class="text-slate-500 text-[9px] uppercase tracking-widest">{{ testi.role }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-8 p-12 rounded-[40px] bg-white/5 border border-white/5">
                <div v-for="(stat, index) in data.stats" :key="index" class="text-center space-y-1 border-r last:border-0 border-white/5">
                    <div class="text-3xl lg:text-4xl font-black text-blue-500 italic tracking-tighter">{{ stat.value }}</div>
                    <div class="text-[9px] font-black text-slate-500 uppercase tracking-[0.3em]">{{ stat.label }}</div>
                </div>
            </div>
        </div>
    </section>
</template>
