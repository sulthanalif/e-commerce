<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: string[];
        suggestions?: string[];
        placeholder?: string;
        preserveCase?: boolean;
    }>(),
    {
        preserveCase: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string[]];
}>();

const inputRef = ref<HTMLInputElement | null>(null);
const dropdownRef = ref<HTMLDivElement | null>(null);
const inputText = ref('');
const showDropdown = ref(false);
const highlightedIndex = ref(-1);

const filtered = computed(() => {
    if (!props.suggestions?.length) return [];
    const q = inputText.value.trim().toLowerCase();
    const available = props.suggestions.filter(
        (s) =>
            !props.modelValue.some(
                (v) => v.toLowerCase() === s.toLowerCase(),
            ),
    );
    if (!q) return available.slice(0, 8);
    return available
        .filter((s) => s.toLowerCase().includes(q))
        .slice(0, 8);
});

watch(filtered, (newList) => {
    if (newList.length > 0) {
        highlightedIndex.value = 0;
    } else {
        highlightedIndex.value = -1;
    }
});

const scrollToHighlighted = () => {
    nextTick(() => {
        if (!dropdownRef.value) return;
        const items = dropdownRef.value.querySelectorAll('[data-tag-option]');
        const target = items[highlightedIndex.value] as HTMLElement | undefined;
        if (target) {
            target.scrollIntoView({ block: 'nearest' });
        }
    });
};

const addTag = (tag: string) => {
    const raw = tag.trim();
    if (!raw) {
        inputText.value = '';
        showDropdown.value = false;
        highlightedIndex.value = -1;
        return;
    }

    const matchedSuggestion = props.suggestions?.find(
        (s) => s.toLowerCase() === raw.toLowerCase(),
    );
    const finalTag = props.preserveCase
        ? (matchedSuggestion ?? raw)
        : (matchedSuggestion ?? raw).toLowerCase();

    const exists = props.modelValue.some(
        (v) => v.toLowerCase() === finalTag.toLowerCase(),
    );
    if (exists) {
        inputText.value = '';
        showDropdown.value = false;
        highlightedIndex.value = -1;
        return;
    }

    emit('update:modelValue', [...props.modelValue, finalTag]);
    inputText.value = '';
    showDropdown.value = false;
    highlightedIndex.value = -1;
};

const removeTag = (index: number) => {
    const tags = [...props.modelValue];
    tags.splice(index, 1);
    emit('update:modelValue', tags);
};

const onKeydown = (e: KeyboardEvent) => {
    if (e.key === 'ArrowDown') {
        if (filtered.value.length > 0) {
            e.preventDefault();
            if (!showDropdown.value) {
                showDropdown.value = true;
                highlightedIndex.value = 0;
            } else {
                highlightedIndex.value =
                    (highlightedIndex.value + 1) % filtered.value.length;
            }
            scrollToHighlighted();
        }
        return;
    }

    if (e.key === 'ArrowUp') {
        if (showDropdown.value && filtered.value.length > 0) {
            e.preventDefault();
            highlightedIndex.value =
                highlightedIndex.value <= 0
                    ? filtered.value.length - 1
                    : highlightedIndex.value - 1;
            scrollToHighlighted();
        }
        return;
    }

    if (e.key === 'Enter' || e.key === ',') {
        e.preventDefault();
        if (
            showDropdown.value &&
            highlightedIndex.value >= 0 &&
            filtered.value[highlightedIndex.value]
        ) {
            addTag(filtered.value[highlightedIndex.value]);
        } else if (filtered.value.length > 0 && !inputText.value.trim()) {
            addTag(filtered.value[0]);
        } else if (inputText.value.trim()) {
            addTag(inputText.value);
        }
        return;
    }

    if (e.key === 'Tab' && showDropdown.value && highlightedIndex.value >= 0 && filtered.value[highlightedIndex.value]) {
        e.preventDefault();
        addTag(filtered.value[highlightedIndex.value]);
        return;
    }

    if (
        e.key === 'Backspace' &&
        !inputText.value &&
        props.modelValue.length > 0
    ) {
        removeTag(props.modelValue.length - 1);
    }

    if (e.key === 'Escape') {
        showDropdown.value = false;
        highlightedIndex.value = -1;
    }
};

const onInput = () => {
    showDropdown.value = filtered.value.length > 0;
};

const onBlur = () => {
    setTimeout(() => {
        if (!showDropdown.value && inputText.value.trim()) {
            addTag(inputText.value);
        }
        showDropdown.value = false;
        highlightedIndex.value = -1;
    }, 150);
};
</script>

<template>
    <div class="relative">
        <div
            class="flex min-h-[38px] w-full cursor-text flex-wrap gap-1.5 rounded-md border border-input bg-white px-2 py-1.5 transition focus-within:ring-2 focus-within:ring-ring/30"
            @click="inputRef?.focus()"
        >
            <span
                v-for="(tag, i) in modelValue"
                :key="i"
                class="inline-flex items-center gap-1 rounded-md bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary"
            >
                {{ tag }}
                <button
                    type="button"
                    @click.stop="removeTag(i)"
                    class="transition-colors hover:text-destructive"
                >
                    <X class="h-3 w-3" />
                </button>
            </span>
            <input
                ref="inputRef"
                v-model="inputText"
                :placeholder="
                    modelValue.length === 0
                        ? (placeholder ?? 'Tambah...')
                        : ''
                "
                class="min-w-24 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                @keydown="onKeydown"
                @input="onInput"
                @focus="showDropdown = filtered.length > 0 && inputText.length > 0"
                @blur="onBlur"
            />
        </div>

        <!-- Dropdown suggestions -->
        <div
            v-if="showDropdown && filtered.length > 0"
            ref="dropdownRef"
            class="absolute top-full z-50 mt-1 max-h-48 w-full overflow-y-auto rounded-md border bg-popover p-1 shadow-md"
        >
            <button
                v-for="(tag, index) in filtered"
                :key="tag"
                data-tag-option
                type="button"
                class="flex w-full items-center justify-between rounded px-2.5 py-1.5 text-left text-sm transition-colors"
                :class="
                    highlightedIndex === index
                        ? 'bg-accent font-medium text-accent-foreground'
                        : 'hover:bg-accent/50 text-foreground'
                "
                @mouseenter="highlightedIndex = index"
                @mousedown.prevent="addTag(tag)"
            >
                <span>{{ tag }}</span>
                <span
                    v-if="highlightedIndex === index"
                    class="text-[10px] text-muted-foreground"
                >
                    Tekan Enter ↵
                </span>
            </button>
        </div>
    </div>
    <p class="mt-1 text-[10px] text-muted-foreground">
        Tekan <kbd class="rounded bg-muted px-1 font-mono">Enter</kbd> atau
        <kbd class="rounded bg-muted px-1 font-mono">,</kbd> untuk tambah.
        Gunakan panah <kbd class="rounded bg-muted px-1 font-mono">↑</kbd> <kbd class="rounded bg-muted px-1 font-mono">↓</kbd> untuk memilih saran.
    </p>
</template>
