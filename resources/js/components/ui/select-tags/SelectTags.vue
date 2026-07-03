<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Check, ChevronDown, X } from 'lucide-vue-next'
import {
  ListboxContent,
  ListboxFilter,
  ListboxItem,
  ListboxItemIndicator,
  ListboxRoot,
  useFilter
} from 'reka-ui'
import { Button } from '@/components/ui/button'
import { Popover, PopoverAnchor, PopoverContent, PopoverTrigger } from '@/components/ui/popover'
import {
  TagsInput,
  TagsInputInput,
  TagsInputItem,
  TagsInputItemDelete,
  TagsInputItemText
} from '@/components/ui/tags-input'

// --- DEFINISI TIPE & PROPS ---
interface Option {
  value: string
  label: string
  image?: string | null   // optional path relatif (di-prefix /storage/ di sini)
}

const props = withDefaults(defineProps<{
  options: Option[]            // Data Array [{value: '1', label: 'Admin'}, ...]
  modelValue?: string[]        // Data yang terpilih (v-model)
  placeholder?: string
  emptyText?: string
}>(), {
  modelValue: () => [],
  placeholder: 'Select items...',
  emptyText: 'No results found.'
})

const emit = defineEmits(['update:modelValue'])

// --- STATE & LOGIC ---
const open = ref(false)
const searchTerm = ref('')

// Proxy v-model agar sinkron dengan Parent
const selectedValues = computed({
  get: () => props.modelValue,
  set: (val) => emit('update:modelValue', val)
})

const { contains } = useFilter({ sensitivity: 'base' })

const labelFor = (value: unknown) => props.options.find(opt => opt.value === value)?.label ?? String(value)
const imageFor = (value: unknown) => props.options.find(opt => opt.value === value)?.image
const imgSrc = (image?: string | null) => image ? `/storage/${image}` : '/images/default.jpg'
const onImgError = (e: Event) => { (e.target as HTMLImageElement).src = '/images/default.jpg' }

// Filter opsi berdasarkan pencarian
const filteredOptions = computed(() =>
  searchTerm.value === ''
    ? props.options
    : props.options.filter(option => contains(option.label, searchTerm.value))
)

// Render bertahap 10 per scroll, biar list panjang (ratusan produk) gak sekaligus di-render semua
const PAGE_SIZE = 10
const visibleCount = ref(PAGE_SIZE)
const visibleOptions = computed(() => filteredOptions.value.slice(0, visibleCount.value))

const onListScroll = (e: Event) => {
  const el = e.target as HTMLElement
  if (el.scrollTop + el.clientHeight >= el.scrollHeight - 32) {
    visibleCount.value = Math.min(visibleCount.value + PAGE_SIZE, filteredOptions.value.length)
  }
}

// Reset window tiap kali pencarian berubah atau dropdown dibuka ulang
watch(searchTerm, (val) => {
  visibleCount.value = PAGE_SIZE
  if (val) open.value = true
})
watch(open, (val) => {
  if (val) visibleCount.value = PAGE_SIZE
})
</script>

<template>
  <Popover v-model:open="open">
    <ListboxRoot
      v-model="selectedValues"
      class="w-full"
      multiple
    >
      <PopoverAnchor class="block w-full">
        <TagsInput v-slot="{ modelValue: tags }" v-model="selectedValues" :display-value="labelFor" class="flex flex-wrap gap-1 w-full border rounded-md px-3 py-2 bg-background min-h-[40px]">

          <TagsInputItem
            v-for="itemValue in tags"
            :key="itemValue.toString()"
            :value="itemValue"
            class="flex items-center gap-1.5 bg-secondary text-secondary-foreground pl-1 pr-1.5 py-0.5 rounded text-sm"
          >
            <img v-if="imageFor(itemValue) !== undefined" :src="imgSrc(imageFor(itemValue))" @error="onImgError"
                 class="h-5 w-5 rounded object-cover bg-white border shrink-0" />
            <TagsInputItemText>
                {{ labelFor(itemValue) }}
            </TagsInputItemText>
            <TagsInputItemDelete class="cursor-pointer p-0.5 hover:bg-destructive/20 rounded">
                <X class="w-3 h-3" />
            </TagsInputItemDelete>
          </TagsInputItem>

          <ListboxFilter v-model="searchTerm" as-child>
            <TagsInputInput 
              :placeholder="tags.length === 0 ? placeholder : ''" 
              class="flex-1 bg-transparent outline-none text-sm min-w-[100px]"
              @keydown.enter.prevent
              @keydown.down="open = true"
            />
          </ListboxFilter>

          <PopoverTrigger as-child>
            <Button variant="ghost" size="sm" class="ml-auto h-6 w-6 p-0 opacity-50 hover:opacity-100">
              <ChevronDown class="h-4 w-4" />
            </Button>
          </PopoverTrigger>
        </TagsInput>
      </PopoverAnchor>

      <PopoverContent 
        class="w-[--reka-popper-anchor-width] p-0" 
        align="start"
        @open-auto-focus.prevent
      >
        <ListboxContent class="max-h-[200px] overflow-y-auto p-1" @scroll="onListScroll">

          <div v-if="filteredOptions.length === 0" class="py-6 text-center text-sm text-muted-foreground">
            {{ emptyText }}
          </div>

          <ListboxItem
            v-for="option in visibleOptions"
            :key="option.value"
            :value="option.value"
            class="relative flex cursor-default select-none items-center rounded-sm px-2 py-1.5 text-sm outline-none data-[highlighted]:bg-accent data-[highlighted]:text-accent-foreground data-[disabled]:pointer-events-none data-[disabled]:opacity-50"
            @select="searchTerm = ''"
          >
            <div class="flex items-center gap-2 w-full">
                <img v-if="option.image !== undefined" :src="imgSrc(option.image)" @error="onImgError"
                     class="h-6 w-6 rounded object-cover bg-white border shrink-0" />
                <span>{{ option.label }}</span>
                <ListboxItemIndicator class="ml-auto">
                    <Check class="h-4 w-4" />
                </ListboxItemIndicator>
            </div>
          </ListboxItem>

          <p v-if="visibleOptions.length < filteredOptions.length" class="py-1.5 text-center text-xs text-muted-foreground">
            Scroll untuk memuat lebih banyak... ({{ visibleOptions.length }}/{{ filteredOptions.length }})
          </p>
        </ListboxContent>
      </PopoverContent>
    </ListboxRoot>
  </Popover>
</template>