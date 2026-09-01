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

const props = withDefaults(
  defineProps<{
    options: Option[]
    modelValue: AcceptableValue | AcceptableValue[] | null | undefined
    placeholder?: string
    searchPlaceholder?: string
    emptyText?: string
    multiple?: boolean
  }>(),
  {
    multiple: false,
  }
)

const emit = defineEmits<{
  (e: 'update:modelValue', value: any): void
}>()

const open = ref(false)

// --- 2. Computed untuk Status Kosong & Label ---
const isSelectedEmpty = computed((): boolean => {
  if (props.multiple) {
    const vals = Array.isArray(props.modelValue) ? props.modelValue : []
    return vals.length === 0
  }
  return props.modelValue === undefined || props.modelValue === null || props.modelValue === ''
})

const selectedLabel = computed((): string => {
  if (props.multiple) {
    const vals = Array.isArray(props.modelValue) ? props.modelValue : []
    if (vals.length === 0) {
      return props.placeholder || 'Select item...'
    }
    const selectedOptions = props.options.filter((opt: Option) => vals.includes(opt.value))
    if (selectedOptions.length === 0) {
      return props.placeholder || 'Select item...'
    }
    if (selectedOptions.length === 1) {
      return selectedOptions[0].label
    }
    return selectedOptions.map((o) => o.label).join(' × ')
  }

  if (props.modelValue === undefined || props.modelValue === null || props.modelValue === '') {
    return props.placeholder || 'Select item...'
  }
  return (
    props.options.find((opt: Option) => opt.value === props.modelValue)?.label ||
    props.placeholder ||
    'Select item...'
  )
})

const isSelected = (val: AcceptableValue): boolean => {
  if (props.multiple) {
    const vals = Array.isArray(props.modelValue) ? props.modelValue : []
    return vals.includes(val)
  }
  return props.modelValue === val
}

// --- 3. Handler Seleksi ---
function handleSelect(currentValue: AcceptableValue): void {
  if (props.multiple) {
    const currentArray = Array.isArray(props.modelValue) ? [...props.modelValue] : []
    const idx = currentArray.indexOf(currentValue)
    if (idx > -1) {
      currentArray.splice(idx, 1)
    } else {
      currentArray.push(currentValue)
    }
    emit('update:modelValue', currentArray)
    return
  }

  const newValue: AcceptableValue | null =
    currentValue === props.modelValue ? null : currentValue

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
        <span
          class="truncate min-w-0 font-normal"
          :class="isSelectedEmpty ? 'text-muted-foreground' : 'text-foreground'"
        >
          {{ selectedLabel }}
        </span>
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
                  'mr-2 h-4 w-4 text-primary shrink-0',
                  isSelected(option.value) ? 'opacity-100' : 'opacity-0'
                )"
              />
              <span class="truncate">{{ option.label }}</span>
            </CommandItem>
          </CommandGroup>
        </CommandList>
      </Command>
    </PopoverContent>
  </Popover>
</template>