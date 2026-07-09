<script setup lang="ts">
import { ArrowRight, Gamepad2, Monitor, Palette } from 'lucide-vue-next';

defineProps<{ data: any }>();
</script>

<template>
    <section
        class="relative overflow-hidden border-b border-white/5 bg-[#0b0c10] py-24"
    >
        <div class="container mx-auto px-6">
            <div class="grid items-center gap-16 lg:grid-cols-2">
                <div class="order-2 space-y-8 lg:order-1">
                    <div class="space-y-4">
                        <span
                            class="text-[10px] font-black tracking-[0.4em] text-blue-500 uppercase"
                            >—— {{ data.configurator_title }}</span
                        >
                        <h2
                            class="text-5xl leading-[0.85] font-black tracking-tighter text-white uppercase italic lg:text-7xl"
                        >
                            {{ data.hero_title }}
                        </h2>
                        <p
                            class="mt-4 max-w-lg text-sm leading-relaxed text-slate-400"
                        >
                            {{ data.hero_description }}
                        </p>
                    </div>

                    <div class="grid grid-cols-3 gap-4">
                        <div
                            v-for="usage in data.usages"
                            :key="usage.name"
                            class="group rounded-2xl border border-white/5 bg-white/5 p-6 text-center transition-all hover:border-blue-500/50"
                        >
                            <div
                                class="mb-3 flex justify-center text-slate-500 transition-colors group-hover:text-blue-500"
                            >
                                <component
                                    :is="
                                        usage.icon === 'Gamepad2'
                                            ? Gamepad2
                                            : usage.icon === 'Palette'
                                              ? Palette
                                              : Monitor
                                    "
                                    class="h-8 w-8"
                                />
                            </div>
                            <span
                                class="text-[9px] font-black tracking-widest text-slate-400 uppercase group-hover:text-white"
                                >{{ usage.name }}</span
                            >
                        </div>
                    </div>

                    <button
                        class="flex w-full items-center justify-center gap-4 rounded-2xl bg-white py-6 text-xs font-black tracking-[0.3em] text-dark-bg uppercase shadow-2xl transition-all hover:bg-blue-600 hover:text-white"
                    >
                        Mulai Rakit Sekarang
                        <ArrowRight class="h-4 w-4" />
                    </button>
                </div>

                <div class="relative order-1 lg:order-2">
                    <div
                        class="absolute inset-0 rounded-full bg-blue-600/10 blur-[150px]"
                    ></div>
                    <img
                        :src="'/storage/' + data.pc_image"
                        class="relative z-10 h-auto w-full scale-110 drop-shadow-[0_35px_35px_rgba(37,99,235,0.2)]"
                        alt="PC Gaming"
                    />
                </div>
            </div>
        </div>
    </section>
</template>
