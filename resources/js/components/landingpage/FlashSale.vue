<script setup lang="ts">
import { ChevronRight, Zap } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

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
    <section
        class="group relative cursor-pointer overflow-hidden bg-red-600 py-12"
    >
        <div
            class="absolute inset-0 bg-[url('/images/pattern-noise.png')] opacity-20"
        ></div>

        <div class="relative z-10 container mx-auto px-6">
            <div
                class="flex flex-col items-center justify-between gap-8 lg:flex-row"
            >
                <div class="flex items-center gap-6">
                    <div
                        class="flex h-16 w-16 animate-pulse items-center justify-center rounded-2xl bg-white text-red-600 shadow-xl"
                    >
                        <Zap class="h-8 w-8 fill-current" />
                    </div>
                    <div>
                        <h2
                            class="text-3xl leading-none font-black tracking-tighter text-white italic lg:text-4xl"
                        >
                            FLASH SALE 4.4
                        </h2>
                        <p
                            class="mt-1 text-xs font-bold tracking-widest text-red-100 uppercase"
                        >
                            Diskon Sadis Hanya Hari Ini!
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <div
                        class="hidden text-[10px] font-black tracking-widest text-white uppercase opacity-80 md:block"
                    >
                        Berakhir Dalam:
                    </div>
                    <div class="flex gap-2">
                        <div
                            v-for="t in [hours, minutes, seconds]"
                            :key="t"
                            class="flex h-12 w-12 items-center justify-center rounded-xl border border-white/10 bg-black/20 text-xl font-black text-white backdrop-blur"
                        >
                            {{ t }}
                        </div>
                    </div>
                </div>

                <button
                    class="flex items-center gap-3 rounded-full bg-white px-10 py-4 text-xs font-black tracking-widest text-red-600 uppercase shadow-2xl transition-transform hover:scale-105"
                >
                    Serbu Sekarang
                    <ChevronRight class="h-4 w-4" />
                </button>
            </div>
        </div>
    </section>
</template>
