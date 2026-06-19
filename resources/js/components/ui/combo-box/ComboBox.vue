<script setup lang="ts">
import { ref, computed } from 'vue'
import { CheckIcon, ChevronsUpDownIcon } from 'lucide-vue-next'
import { cn } from '@/lib/utils'
import { Button } from '@/components/ui/button'
import {
  Command,
  CommandEmpty,
  CommandGroup,
  CommandInput,
  CommandItem,
  CommandList,
} from '@/components/ui/command'
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover'

// --- 1. Tipe Data Terpusat ---
type AcceptableValue = string | number

interface Option {
  value: AcceptableValue
  label: string
}

const props = defineProps<{
  options: Option[]
  modelValue: AcceptableValue | null | undefined
  placeholder?: string
  searchPlaceholder?: string
  emptyText?: string
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', value: AcceptableValue | null): void
}>()

const open = ref(false)

// --- 2. Computed untuk Label ---
const selectedLabel = computed((): string => {
  if (props.modelValue === undefined || props.modelValue === null || props.modelValue === '') {
    return props.placeholder || 'Select item...'
  }
  return props.options.find((opt: Option) => opt.value === props.modelValue)?.label || props.placeholder || 'Select item...'
})

// --- 3. Handler Seleksi ---
function handleSelect(currentValue: AcceptableValue): void {
  const newValue: AcceptableValue | null = currentValue === props.modelValue ? null : currentValue
  
  emit('update:modelValue', newValue) 
  open.value = false
}
</script>

<template>
  <Popover v-model:open="open">
    <PopoverTrigger as-child>
      <Button
        variant="outline"
        role="combobox"
        :aria-expanded="open"
        class="w-full justify-between bg-white overflow-hidden"
      >
        <span class="truncate min-w-0">{{ selectedLabel }}</span>
        <ChevronsUpDownIcon class="ml-2 h-4 w-4 shrink-0 opacity-50" />
      </Button>
    </PopoverTrigger>
    <PopoverContent align="start" class="p-0" style="width: var(--reka-popper-anchor-width)">
      <Command 
        :filter-function="(list: Option[], search: string) => 
          list.filter((i: Option) => i.label.toLowerCase().includes(search.toLowerCase()))"
      >
        <CommandInput :placeholder="searchPlaceholder || 'Search...'" />
        <CommandList>
          <CommandEmpty>{{ emptyText || 'No item found.' }}</CommandEmpty>
          <CommandGroup>
            <CommandItem
              v-for="option in options"
              :key="String(option.value)"
              :value="option.label" 
              @select="handleSelect(option.value)"
            >
              <CheckIcon
                :class="cn(
                  'mr-2 h-4 w-4 text-primary',
                  modelValue === option.value ? 'opacity-100' : 'opacity-0'
                )"
              />
              {{ option.label }}
            </CommandItem>
          </CommandGroup>
        </CommandList>
      </Command>
    </PopoverContent>
  </Popover>
</template>