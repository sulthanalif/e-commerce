<script setup lang="ts">
import { Swiper, SwiperSlide } from 'swiper/vue';
import { Autoplay, Pagination, EffectFade } from 'swiper/modules';
import { ChevronRight } from 'lucide-vue-next';
import 'swiper/css';
import 'swiper/css/pagination';
import 'swiper/css/effect-fade';

defineProps<{ slides: any[] }>();
</script>

<template>
    <section class="relative w-full h-[500px] lg:h-[750px] bg-slate-950 overflow-hidden">
        <swiper
            :modules="[Autoplay, Pagination, EffectFade]"
            :effect="'fade'"
            :loop="true"
            :autoplay="{ delay: 6000 }"
            :pagination="{ clickable: true }"
            class="h-full w-full"
        >
            <swiper-slide v-for="(slide, index) in slides" :key="index">
                <div
                    class="relative w-full h-full bg-cover bg-center flex items-center"
                    :style="{ backgroundImage: `url(/storage/${slide.image})` }"
                >
                    <div class="absolute inset-0 bg-gradient-to-r from-[#0b0c10] via-[#0b0c10]/40 to-transparent"></div>

                    <div class="container mx-auto px-6 relative z-10">
                        <div class="max-w-3xl space-y-4 lg:space-y-6">
                            <span class="inline-block text-blue-500 font-black tracking-[0.4em] uppercase text-[10px] lg:text-xs">
                                —— {{ slide.sub_title }}
                            </span>
                            <h1 class="text-4xl lg:text-7xl font-black tracking-tighter leading-[0.9] text-white uppercase italic">
                                {{ slide.title }}
                            </h1>
                            <p class="text-slate-300 text-xs lg:text-base max-w-md leading-relaxed opacity-80">
                                {{ slide.description }}
                            </p>
                            <div class="pt-4 lg:pt-8">
                                <a :href="slide.button.link"
                                    class="group inline-flex items-center gap-4 bg-blue-600 hover:bg-blue-500 text-white px-8 py-4 rounded-full font-bold uppercase tracking-widest text-[10px] transition-all shadow-2xl shadow-blue-600/40"
                                >
                                    {{ slide.button.text }}
                                    <ChevronRight class="w-4 h-4 group-hover:translate-x-1 transition-transform" />
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </swiper-slide>
        </swiper>
    </section>
</template>

<style>
.swiper-pagination-bullet { background: white !important; opacity: 0.2; height: 4px; width: 20px; border-radius: 2px; transition: all 0.3s; }
.swiper-pagination-bullet-active { background: #2563eb !important; opacity: 1; width: 40px; }
</style>
