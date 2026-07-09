<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    modelValue: string[];
    suggestions?: string[];
    placeholder?: string;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string[]];
}>();

const inputRef = ref<HTMLInputElement | null>(null);
const inputText = ref('');
const showDropdown = ref(false);

const filtered = computed(() => {
    const q = inputText.value.trim().toLowerCase();
    if (!q || !props.suggestions?.length) return [];
    return props.suggestions
        .filter(
            (s) => s.toLowerCase().includes(q) && !props.modelValue.includes(s),
        )
        .slice(0, 8);
});

const addTag = (tag: string) => {
    const t = tag.trim().toLowerCase();
    if (!t || props.modelValue.includes(t)) {
        inputText.value = '';
        showDropdown.value = false;
        return;
    }
    emit('update:modelValue', [...props.modelValue, t]);
    inputText.value = '';
    showDropdown.value = false;
};

const removeTag = (index: number) => {
    const tags = [...props.modelValue];
    tags.splice(index, 1);
    emit('update:modelValue', tags);
};

const onKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Enter' || e.key === ',') {
        e.preventDefault();
        if (filtered.value.length > 0) {
            addTag(filtered.value[0]);
        } else if (inputText.value.trim()) {
            addTag(inputText.value);
        }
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
    }
    if (e.key === 'ArrowDown' && filtered.value.length > 0) {
        e.preventDefault();
        (document.querySelector('[data-tag-option]') as HTMLElement)?.focus();
    }
};

const onInput = () => {
    showDropdown.value = filtered.value.length > 0;
};

const onBlur = () => {
    setTimeout(() => {
        if (inputText.value.trim()) addTag(inputText.value);
        showDropdown.value = false;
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
                        ? (placeholder ?? 'Tambah tag...')
                        : ''
                "
                class="min-w-24 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                @keydown="onKeydown"
                @input="onInput"
                @focus="showDropdown = filtered.length > 0"
                @blur="onBlur"
            />
        </div>

        <!-- Dropdown suggestions -->
        <div
            v-if="showDropdown && filtered.length > 0"
            class="absolute top-full z-50 mt-1 w-full overflow-hidden rounded-md border bg-popover shadow-md"
        >
            <button
                v-for="tag in filtered"
                :key="tag"
                data-tag-option
                type="button"
                class="w-full px-3 py-1.5 text-left text-sm transition-colors hover:bg-accent"
                @mousedown.prevent="addTag(tag)"
            >
                {{ tag }}
            </button>
        </div>
    </div>
    <p class="mt-1 text-[10px] text-muted-foreground">
        Tekan <kbd class="rounded bg-muted px-1 font-mono">Enter</kbd> atau
        <kbd class="rounded bg-muted px-1 font-mono">,</kbd> untuk tambah tag.
        Ketik untuk cari tag yang sudah ada.
    </p>
</template>
