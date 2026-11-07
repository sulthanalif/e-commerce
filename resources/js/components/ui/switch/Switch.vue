<script setup lang="ts">
import type { SwitchRootProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import { computed } from "vue"
import { reactiveOmit } from "@vueuse/core"
import { SwitchRoot, SwitchThumb } from "reka-ui"
import { cn } from "@/lib/utils"

// Default undefined wajib: tanpa ini Vue mengubah prop boolean yang tidak dikirim jadi false,
// sehingga `modelValue ?? checked` selalu false dan switch yang memakai `:checked` terkunci mati.
const props = withDefaults(defineProps<SwitchRootProps & {
    class?: HTMLAttributes["class"]
    modelValue?: boolean
    /** Nama lama (reka-ui v1). Halaman lama masih memakai `v-model:checked`. */
    checked?: boolean
}>(), { modelValue: undefined, checked: undefined })

const emits = defineEmits<{
    "update:modelValue": [value: boolean]
    "update:checked": [value: boolean]
}>()

// reka-ui v2 hanya mengenal modelValue/update:modelValue. Prop `checked` dan event
// `update:checked` sudah tidak ada, jadi keduanya diterjemahkan di sini.
const onUpdate = (val: boolean) => {
    emits("update:modelValue", val)
    emits("update:checked", val)
}

const delegatedProps = reactiveOmit(props, "class", "modelValue", "checked")
</script>

<template>
  <SwitchRoot
    v-slot="slotProps"
    data-slot="switch"
    v-bind="delegatedProps"
    :model-value="props.modelValue ?? props.checked ?? false"
    @update:model-value="onUpdate"
    :class="cn(
      'peer data-[state=checked]:bg-primary data-[state=unchecked]:bg-input focus-visible:border-ring focus-visible:ring-ring/50 dark:data-[state=unchecked]:bg-input/80 inline-flex h-[1.15rem] w-8 shrink-0 items-center rounded-full border border-transparent shadow-xs transition-all outline-none focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50',
      props.class,
    )"
  >
    <SwitchThumb
      data-slot="switch-thumb"
      :class="cn('bg-background dark:data-[state=unchecked]:bg-foreground dark:data-[state=checked]:bg-primary-foreground pointer-events-none block size-4 rounded-full ring-0 transition-transform data-[state=checked]:translate-x-[calc(100%-2px)] data-[state=unchecked]:translate-x-0')"
    >
      <slot name="thumb" v-bind="slotProps" />
    </SwitchThumb>
  </SwitchRoot>
</template>
