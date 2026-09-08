<script setup lang="ts">
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { Check, ChevronDown, Search, X } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

export interface SelectOption {
    label: string;
    value: string;
    count?: number;
}

const props = withDefaults(
    defineProps<{
        modelValue: string;
        options: SelectOption[];
        labelPrefix?: string;
        placeholder?: string;
        searchPlaceholder?: string;
    }>(),
    {
        labelPrefix: '',
        placeholder: 'Semua',
        searchPlaceholder: 'Cari opsi...',
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const isOpen = ref(false);
const searchQuery = ref('');
const searchInputRef = ref<HTMLInputElement | null>(null);

watch(isOpen, (val) => {
    if (val) {
        searchQuery.value = '';
        nextTick(() => {
            searchInputRef.value?.focus();
        });
    }
});

const filteredOptions = computed(() => {
    const q = searchQuery.value.toLowerCase().trim();
    if (!q) return props.options;
    return props.options.filter((opt) => opt.label.toLowerCase().includes(q));
});

const selectedOption = computed(() =>
    props.options.find((opt) => opt.value === props.modelValue),
);

const selectOption = (val: string) => {
    emit('update:modelValue', val);
    isOpen.value = false;
};

const clearSelection = (e: MouseEvent) => {
    e.stopPropagation();
    emit('update:modelValue', '');
};
</script>

<template>
    <Popover v-model:open="isOpen">
        <PopoverTrigger as-child>
            <button
                type="button"
                role="combobox"
                :aria-expanded="isOpen"
                class="group relative inline-flex h-9 min-w-[140px] max-w-[220px] items-center justify-between gap-1.5 rounded-lg border bg-background px-2.5 text-xs font-medium shadow-2xs transition-colors hover:bg-muted/30 hover:border-primary/60 focus:outline-hidden focus:ring-2 focus:ring-primary/20"
                :class="[
                    modelValue
                        ? 'border-primary/50 bg-primary/5 text-primary font-semibold'
                        : 'border-input text-foreground',
                ]"
            >
                <div class="flex items-center gap-1 min-w-0 truncate">
                    <span v-if="labelPrefix" class="text-xs text-muted-foreground font-normal shrink-0">
                        {{ labelPrefix }}:
                    </span>
                    <span class="truncate font-medium">
                        {{ selectedOption ? selectedOption.label : placeholder }}
                    </span>
                </div>

                <div class="flex items-center gap-0.5 shrink-0 ml-1">
                    <span
                        v-if="modelValue"
                        class="rounded p-0.5 text-muted-foreground hover:bg-destructive/10 hover:text-destructive transition-colors cursor-pointer"
                        @click.stop="clearSelection"
                        title="Reset filter"
                    >
                        <X class="h-3 w-3" />
                    </span>
                    <ChevronDown
                        class="h-3.5 w-3.5 text-muted-foreground transition-transform duration-200"
                        :class="{ 'rotate-180 text-primary': isOpen }"
                    />
                </div>
            </button>
        </PopoverTrigger>

        <PopoverContent
            align="start"
            side="bottom"
            :side-offset="4"
            class="z-[10020] w-64 p-0 shadow-xl border bg-popover text-popover-foreground rounded-xl overflow-hidden"
        >
            <!-- Search Header -->
            <div class="p-2 border-b bg-muted/30">
                <div class="relative flex items-center">
                    <Search class="absolute left-2.5 h-3.5 w-3.5 text-muted-foreground pointer-events-none" />
                    <input
                        ref="searchInputRef"
                        v-model="searchQuery"
                        type="text"
                        :placeholder="searchPlaceholder"
                        class="w-full pl-8 pr-7 py-1.5 text-xs bg-background border rounded-md outline-hidden focus:border-primary focus:ring-1 focus:ring-primary text-foreground placeholder:text-muted-foreground"
                    />
                    <button
                        v-if="searchQuery"
                        type="button"
                        class="absolute right-2 text-muted-foreground hover:text-foreground p-0.5"
                        @click="searchQuery = ''"
                    >
                        <X class="h-3 w-3" />
                    </button>
                </div>
            </div>

            <!-- Options List -->
            <div class="max-h-56 overflow-y-auto p-1 space-y-0.5 custom-dropdown-scroll">
                <!-- "Semua" Option -->
                <button
                    type="button"
                    class="flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-xs transition-colors cursor-pointer text-left"
                    :class="[
                        !modelValue
                            ? 'bg-primary/10 text-primary font-semibold'
                            : 'hover:bg-muted text-foreground',
                    ]"
                    @click="selectOption('')"
                >
                    <div class="flex items-center gap-2 truncate min-w-0">
                        <span class="truncate">{{ placeholder }}</span>
                    </div>
                    <Check v-if="!modelValue" class="h-3.5 w-3.5 text-primary shrink-0 stroke-[3]" />
                </button>

                <!-- List of options -->
                <button
                    v-for="opt in filteredOptions"
                    :key="opt.value"
                    type="button"
                    class="flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-xs transition-colors cursor-pointer text-left"
                    :class="[
                        modelValue === opt.value
                            ? 'bg-primary/10 text-primary font-semibold'
                            : 'hover:bg-muted text-foreground',
                    ]"
                    @click="selectOption(opt.value)"
                >
                    <div class="flex items-center gap-2 truncate min-w-0 flex-1">
                        <span class="truncate">{{ opt.label }}</span>
                        <span
                            v-if="opt.count !== undefined"
                            class="ml-auto text-[10px] text-muted-foreground bg-muted/80 px-1.5 py-0.5 rounded-full shrink-0"
                        >
                            {{ opt.count }}
                        </span>
                    </div>
                    <Check v-if="modelValue === opt.value" class="h-3.5 w-3.5 text-primary shrink-0 ml-1.5 stroke-[3]" />
                </button>

                <!-- Empty State -->
                <div
                    v-if="filteredOptions.length === 0"
                    class="py-4 px-2 text-center text-xs text-muted-foreground"
                >
                    Tidak ada opsi yang cocok
                </div>
            </div>
        </PopoverContent>
    </Popover>
</template>

<style scoped>
.custom-dropdown-scroll::-webkit-scrollbar {
    width: 4px;
}
.custom-dropdown-scroll::-webkit-scrollbar-thumb {
    background: hsl(var(--muted-foreground) / 0.25);
    border-radius: 4px;
}
.custom-dropdown-scroll::-webkit-scrollbar-track {
    background: transparent;
}
</style>
