<script setup lang="ts">
import { ref, watch, onMounted, computed } from 'vue'
import { Calendar as CalendarIcon, X } from 'lucide-vue-next'
import { Calendar } from '@/components/ui/calendar'
import { Button } from '@/components/ui/button'
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover'
import { cn } from '@/lib/utils'
import { DateFormatter, type DateValue, getLocalTimeZone, parseDateTime, parseDate, CalendarDateTime, now } from '@internationalized/date'

const props = defineProps<{
  modelValue?: string | null
  placeholder?: string
  includeTime?: boolean
  minValue?: string | null
}>()

const emits = defineEmits(['update:modelValue'])

const dateValue = ref<DateValue | undefined>()
const isOpen = ref(false)

const df = new DateFormatter('id-ID', {
  dateStyle: 'medium',
  timeStyle: props.includeTime ? 'short' : undefined
})

// Convert string to DateValue for internationalized/date
const stringToDateValue = (val: string | null | undefined) => {
  if (!val || val === '') return undefined

  try {
    let cleanVal = val.toString().trim().replace(' ', 'T')
    if (props.includeTime && !cleanVal.includes('T')) {
        cleanVal += 'T00:00:00'
    }

    if (props.includeTime) {
        return parseDateTime(cleanVal.substring(0, 16))
    } else {
        return parseDate(cleanVal.substring(0, 10))
    }
  } catch (e) {
    return undefined
  }
}

const minDateValue = computed(() => stringToDateValue(props.minValue))

// Convert string from parent to DateValue
const syncFromModel = (val: string | null | undefined) => {
  const parsed = stringToDateValue(val)
  dateValue.value = parsed
}

// Watch parent changes
watch(() => props.modelValue, (newVal) => {
  const currentStr = dateValue.value?.toString().replace('T', ' ')
  if (newVal !== currentStr) {
    syncFromModel(newVal)
  }
}, { immediate: true })

// Watch internal changes and emit to parent
watch(dateValue, (newVal) => {
  const str = newVal ? newVal.toString().replace('T', ' ') : ''
  if (str !== (props.modelValue || '')) {
    emits('update:modelValue', str)
  }
})

// Also check if current value is less than new min value
watch(() => props.minValue, (newMin) => {
    if (!newMin || !dateValue.value) return
    const minVal = stringToDateValue(newMin)
    if (minVal && dateValue.value.compare(minVal) < 0) {
        // If current date is before min date, reset or adjust
        // Resetting is safer for validation
        dateValue.value = minVal
    }
})

onMounted(() => {
  syncFromModel(props.modelValue)
})

const handleClear = (e: MouseEvent) => {
    e.preventDefault()
    e.stopPropagation()
    dateValue.value = undefined
    isOpen.value = false
}

const setNow = () => {
    const today = now(getLocalTimeZone())
    let target: DateValue
    if (props.includeTime) {
        target = new CalendarDateTime(today.year, today.month, today.day, today.hour, today.minute)
    } else {
        target = parseDate(today.toString().substring(0, 10))
    }

    // Check min value before setting now
    if (minDateValue.value && target.compare(minDateValue.value) < 0) {
        target = minDateValue.value
    }
    
    dateValue.value = target
}
</script>

<template>
  <Popover v-model:open="isOpen">
    <PopoverTrigger as-child>
      <Button
        variant="outline"
        :class="cn(
          'w-full justify-start text-left font-normal h-9 px-3 relative',
          !dateValue && 'text-muted-foreground',
        )"
      >
        <CalendarIcon class="mr-2 h-4 w-4" />
        <span class="truncate">
            {{ (dateValue && typeof dateValue.toDate === 'function') ? df.format(dateValue.toDate(getLocalTimeZone())) : (placeholder || 'Pilih tanggal...') }}
        </span>
        
        <div v-if="dateValue" class="ml-auto flex items-center">
             <div @click="handleClear" class="p-1 hover:bg-muted rounded-full transition-colors z-10">
                <X class="h-3.5 w-3.5 text-muted-foreground" />
             </div>
        </div>
      </Button>
    </PopoverTrigger>
    <PopoverContent class="w-auto p-0" align="start" :side-offset="4">
        <Calendar 
            v-model="dateValue" 
            :min-value="minDateValue"
            initial-focus 
            :hour-cycle="24" 
        />
        
        <div v-if="includeTime" class="p-3 border-t flex items-center justify-between gap-4 bg-muted/20">
             <div class="flex items-center gap-2">
                 <span class="text-xs font-semibold text-muted-foreground">JAM:</span>
                 <input 
                      type="time" 
                      :value="dateValue && 'hour' in dateValue ? `${String(dateValue.hour).padStart(2, '0')}:${String(dateValue.minute).padStart(2, '0')}` : '00:00'"
                      @input="(e) => {
                          const target = e.target as HTMLInputElement
                          const [h, m] = target.value.split(':').map(Number)
                          if (dateValue) {
                              dateValue = new CalendarDateTime(dateValue.year, dateValue.month, dateValue.day, h, m)
                          } else {
                              const d = now(getLocalTimeZone())
                              dateValue = new CalendarDateTime(d.year, d.month, d.day, h, m)
                          }
                      }"
                      class="h-8 rounded-md border border-input bg-background px-2 text-sm focus-visible:ring-1 focus-visible:ring-ring outline-none"
                 />
             </div>
             <Button variant="secondary" size="sm" class="text-xs h-8 font-bold" @click="setNow">SEKARANG</Button>
        </div>
    </PopoverContent>
  </Popover>
</template>
