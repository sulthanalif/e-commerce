<script setup lang="ts">
import { ChevronRight } from 'lucide-vue-next';
import 'swiper/css';
import 'swiper/css/effect-fade';
import 'swiper/css/pagination';
import { Autoplay, EffectFade, Pagination } from 'swiper/modules';
import { Swiper, SwiperSlide } from 'swiper/vue';

defineProps<{ slides: any[] }>();
</script>

<template>
    <section
        class="relative h-[500px] w-full overflow-hidden bg-slate-950 lg:h-[750px]"
    >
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
                    class="relative flex h-full w-full items-center bg-cover bg-center"
                    :style="{ backgroundImage: `url(/storage/${slide.image})` }"
                >
                    <div
                        class="absolute inset-0 bg-gradient-to-r from-[#0b0c10] via-[#0b0c10]/40 to-transparent"
                    ></div>

                    <div class="relative z-10 container mx-auto px-6">
                        <div class="max-w-3xl space-y-4 lg:space-y-6">
                            <span
                                class="inline-block text-[10px] font-black tracking-[0.4em] text-blue-500 uppercase lg:text-xs"
                            >
                                —— {{ slide.sub_title }}
                            </span>
                            <h1
                                class="text-4xl leading-[0.9] font-black tracking-tighter text-white uppercase italic lg:text-7xl"
                            >
                                {{ slide.title }}
                            </h1>
                            <p
                                class="max-w-md text-xs leading-relaxed text-slate-300 opacity-80 lg:text-base"
                            >
                                {{ slide.description }}
                            </p>
                            <div class="pt-4 lg:pt-8">
                                <a
                                    :href="slide.button.link"
                                    class="group inline-flex items-center gap-4 rounded-full bg-blue-600 px-8 py-4 text-[10px] font-bold tracking-widest text-white uppercase shadow-2xl shadow-blue-600/40 transition-all hover:bg-blue-500"
                                >
                                    {{ slide.button.text }}
                                    <ChevronRight
                                        class="h-4 w-4 transition-transform group-hover:translate-x-1"
                                    />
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
.swiper-pagination-bullet {
    background: white !important;
    opacity: 0.2;
    height: 4px;
    width: 20px;
    border-radius: 2px;
    transition: all 0.3s;
}
.swiper-pagination-bullet-active {
    background: #2563eb !important;
    opacity: 1;
    width: 40px;
}
</style>
