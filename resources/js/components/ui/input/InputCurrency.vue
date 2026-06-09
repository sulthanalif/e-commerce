<script setup lang="ts">
import { ref, watch, computed } from 'vue'
import { cn } from '@/lib/utils'

const props = defineProps<{
    modelValue?: number | string | null
    placeholder?: string
    min?: number | string
    disabled?: boolean
    class?: string
}>()

const emit = defineEmits<{
    (e: 'update:modelValue', value: number | null): void
}>()

// Format number to Indonesian style: 22.500.000
const format = (n: number | string | null | undefined): string => {
    if (n === null || n === undefined || n === '' || isNaN(Number(n))) return ''
    return new Intl.NumberFormat('id-ID').format(Number(n))
}

const displayValue = ref(format(props.modelValue))

watch(() => props.modelValue, (val) => {
    // Only update display if not focused (avoid disrupting user input)
    if (document.activeElement !== inputRef.value) {
        displayValue.value = format(val)
    }
})

const inputRef = ref<HTMLInputElement | null>(null)

const onFocus = () => {
    // Remove formatting when focused — show plain number
    if (props.modelValue !== null && props.modelValue !== undefined && props.modelValue !== '') {
        displayValue.value = String(Number(props.modelValue))
    } else {
        displayValue.value = ''
    }
}

const onBlur = () => {
    // Parse and reformat on blur
    const raw = displayValue.value.replace(/\./g, '').replace(',', '.')
    const num = parseFloat(raw)
    if (!isNaN(num) && num >= 0) {
        emit('update:modelValue', num)
        displayValue.value = format(num)
    } else if (displayValue.value === '') {
        emit('update:modelValue', null)
        displayValue.value = ''
    } else {
        displayValue.value = format(props.modelValue)
    }
}

const onInput = (e: Event) => {
    displayValue.value = (e.target as HTMLInputElement).value
}
</script>

<template>
    <div class="relative">
        <input
            ref="inputRef"
            type="text"
            inputmode="numeric"
            :value="displayValue"
            :placeholder="placeholder ?? '0'"
            :disabled="disabled"
            :data-slot="'input'"
            :class="cn(
                'border-input h-9 w-full min-w-0 rounded-md border bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 md:text-sm',
                'focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]',
                'text-right pr-10',
                $props.class,
            )"
            @focus="onFocus"
            @blur="onBlur"
            @input="onInput"
        />
        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-muted-foreground pointer-events-none">Rp</span>
    </div>
</template>
