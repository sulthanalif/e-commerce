<script setup lang="ts">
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
    };
}>();

const getIcon = (name: string) =>
    (LucideIcons as any)[name] || LucideIcons.CheckCircle;
</script>

<template>
    <section class="overflow-hidden bg-[#0b0c10] py-24">
        <div class="container mx-auto px-6">
            <div class="grid items-center gap-16 lg:grid-cols-2">
                <div class="space-y-12">
                    <div class="space-y-4">
                        <span
                            class="text-[10px] font-black tracking-[0.4em] text-blue-500 uppercase"
                            >—— {{ data.subtitle }}</span
                        >
                        <h2
                            class="text-4xl leading-[0.9] font-black tracking-tighter text-white uppercase italic lg:text-5xl"
                        >
                            {{ data.title }}
                        </h2>
                        <p
                            class="max-w-lg text-sm leading-relaxed text-slate-400"
                        >
                            {{ data.description }}
                        </p>
                    </div>

                    <div class="grid gap-8">
                        <div
                            v-for="(feature, index) in data.features"
                            :key="index"
                            class="group flex gap-6"
                        >
                            <div
                                class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-white/10 bg-white/5 text-blue-500 shadow-xl transition-all duration-500 group-hover:bg-blue-600 group-hover:text-white"
                            >
                                <component
                                    :is="getIcon(feature.icon)"
                                    class="h-6 w-6"
                                />
                            </div>
                            <div class="space-y-1">
                                <h4
                                    class="text-xs font-black tracking-widest text-white uppercase"
                                >
                                    {{ feature.title }}
                                </h4>
                                <p
                                    class="text-xs leading-relaxed text-slate-500"
                                >
                                    {{ feature.description }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div
                        class="flex flex-col items-center justify-between gap-6 rounded-3xl bg-blue-600 p-8 shadow-2xl shadow-blue-600/20 md:flex-row"
                    >
                        <div class="text-center md:text-left">
                            <h5
                                class="text-lg font-black tracking-tighter text-white uppercase italic"
                            >
                                {{ data.consultation_title }}
                            </h5>
                            <p class="text-xs text-blue-100">
                                {{ data.consultation_description }}
                            </p>
                        </div>
                        <a
                            :href="data.consultation_button_link"
                            target="_blank"
                            class="rounded-full bg-white px-8 py-3 text-[10px] font-black tracking-widest text-blue-600 uppercase transition-transform hover:scale-105"
                        >
                            {{ data.consultation_button_text }}
                        </a>
                    </div>
                </div>

                <div class="relative">
                    <div
                        class="absolute -inset-4 rounded-full bg-blue-600/20 blur-[100px]"
                    ></div>
                    <div
                        class="relative animate-float overflow-hidden rounded-[40px] border border-white/10 bg-slate-900 shadow-2xl"
                    >
                        <img
                            :src="'/storage/' + data.image"
                            class="h-auto w-full"
                            alt="Why Choose Us"
                        />
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
