<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { Timer, Zap, ChevronRight } from 'lucide-vue-next';

// Simulasi Countdown (Bisa diganti dengan data dari DB)
const hours = ref('04');
const minutes = ref('44');
const seconds = ref('00');

onMounted(() => {
    setInterval(() => {
        // Logika hitung mundur sederhana untuk tampilan
        let s = parseInt(seconds.value);
        if (s > 0) seconds.value = (s - 1).toString().padStart(2, '0');
    }, 1000);
});
</script>

<template>
    <section class="py-12 bg-red-600 overflow-hidden relative group cursor-pointer">
        <div class="absolute inset-0 bg-[url('/images/pattern-noise.png')] opacity-20"></div>

        <div class="container mx-auto px-6 relative z-10">
            <div class="flex flex-col lg:flex-row items-center justify-between gap-8">
                <div class="flex items-center gap-6">
                    <div class="w-16 h-16 bg-white text-red-600 rounded-2xl flex items-center justify-center animate-pulse shadow-xl">
                        <Zap class="w-8 h-8 fill-current" />
                    </div>
                    <div>
                        <h2 class="text-3xl lg:text-4xl font-black text-white italic tracking-tighter leading-none">FLASH SALE 4.4</h2>
                        <p class="text-red-100 text-xs font-bold uppercase tracking-widest mt-1">Diskon Sadis Hanya Hari Ini!</p>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <div class="text-[10px] font-black text-white uppercase tracking-widest opacity-80 hidden md:block">Berakhir Dalam:</div>
                    <div class="flex gap-2">
                        <div v-for="t in [hours, minutes, seconds]" :key="t" class="w-12 h-12 bg-black/20 backdrop-blur rounded-xl flex items-center justify-center text-white font-black text-xl border border-white/10">
                            {{ t }}
                        </div>
                    </div>
                </div>

                <button class="px-10 py-4 bg-white text-red-600 rounded-full font-black uppercase tracking-widest text-xs shadow-2xl hover:scale-105 transition-transform flex items-center gap-3">
                    Serbu Sekarang
                    <ChevronRight class="w-4 h-4" />
                </button>
            </div>
        </div>
    </section>
</template>
