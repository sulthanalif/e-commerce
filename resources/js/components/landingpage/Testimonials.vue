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
    };
}>();
</script>

<template>
    <section class="border-t border-white/5 bg-[#0b0c10] py-24">
        <div class="container mx-auto px-6">
            <div
                class="mb-16 flex flex-col items-center justify-between gap-8 lg:flex-row"
            >
                <div class="space-y-2 text-center lg:text-left">
                    <span
                        class="text-[10px] font-black tracking-[0.4em] text-blue-500 uppercase"
                        >—— {{ data.subtitle }}</span
                    >
                    <h2
                        class="text-4xl font-black tracking-tighter text-white uppercase italic lg:text-5xl"
                    >
                        {{ data.title }}
                    </h2>
                </div>

                <div
                    class="flex items-center gap-6 rounded-3xl border border-white/5 bg-white/5 p-6 shadow-inner"
                >
                    <div class="text-center">
                        <div class="text-3xl font-black text-white italic">
                            {{ data.rating_score }}
                        </div>
                        <div class="mt-1 flex gap-1 text-amber-500">
                            <Star
                                v-for="i in 5"
                                :key="i"
                                class="h-3 w-3 fill-current"
                            />
                        </div>
                    </div>
                    <div class="h-12 w-px bg-white/10"></div>
                    <div
                        class="max-w-[80px] text-[10px] font-black tracking-[0.2em] text-slate-500 uppercase"
                    >
                        {{ data.rating_count_text }}
                    </div>
                </div>
            </div>

            <div class="mb-20 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="(testi, index) in data.list"
                    :key="index"
                    class="flex flex-col justify-between gap-6 rounded-3xl border border-white/5 bg-white/[0.02] p-8 transition-all hover:bg-white/[0.04]"
                >
                    <p class="text-sm leading-relaxed text-slate-400 italic">
                        "{{ testi.content }}"
                    </p>
                    <div class="flex items-center gap-4">
                        <div
                            :class="testi.color"
                            class="flex h-10 w-10 items-center justify-center rounded-full text-[10px] font-black text-white uppercase shadow-lg"
                        >
                            {{ testi.initials }}
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-white uppercase">
                                {{ testi.name }}
                            </h4>
                            <p
                                class="text-[9px] tracking-widest text-slate-500 uppercase"
                            >
                                {{ testi.role }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="grid grid-cols-2 gap-8 rounded-[40px] border border-white/5 bg-white/5 p-12 lg:grid-cols-4"
            >
                <div
                    v-for="(stat, index) in data.stats"
                    :key="index"
                    class="space-y-1 border-r border-white/5 text-center last:border-0"
                >
                    <div
                        class="text-3xl font-black tracking-tighter text-blue-500 italic lg:text-4xl"
                    >
                        {{ stat.value }}
                    </div>
                    <div
                        class="text-[9px] font-black tracking-[0.3em] text-slate-500 uppercase"
                    >
                        {{ stat.label }}
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
