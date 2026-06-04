<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/Components/ui/dialog'
import { useCart, type ProductSkuData } from '@/composables/useCart'

export interface ModalProduct {
    id: string
    name: string
    brand: string
    image: string
    skus: ProductSkuData[]
}

const props = defineProps<{ product: ModalProduct | null }>()
const emit = defineEmits<{ close: [] }>()

const { addItem, saveProductSkus } = useCart()

const selectedAttrs = ref<Record<string, string>>({})

const open = computed(() => props.product !== null)

const attributeGroups = computed((): Record<string, string[]> => {
    const groups: Record<string, string[]> = {}
    for (const sku of props.product?.skus ?? []) {
        for (const attr of sku.attributes) {
            if (!groups[attr.name]) groups[attr.name] = []
            if (!groups[attr.name].includes(attr.value)) groups[attr.name].push(attr.value)
        }
    }
    return groups
})

const hasVariants = computed(() => Object.keys(attributeGroups.value).length > 0)

const selectedSku = computed((): ProductSkuData | null => {
    const skus = props.product?.skus ?? []
    if (!skus.length) return null
    if (!hasVariants.value) return skus[0]
    const match = skus.find(sku =>
        sku.attributes.every(attr => selectedAttrs.value[attr.name] === attr.value)
    )
    return match ?? skus[0]
})

const displayImage = computed(() =>
    selectedSku.value?.image ?? props.product?.image ?? '/images/default.jpg'
)

const displayPrice = computed(() => selectedSku.value?.price ?? 0)
const displayOriginalPrice = computed(() => selectedSku.value?.original_price ?? null)
const discountLabel = computed(() => selectedSku.value?.discount_label ?? null)
const displayStock = computed(() => selectedSku.value?.stock ?? 0)
const isOutOfStock = computed(() => displayStock.value <= 0)

const discountPct = computed(() => {
    if (!displayOriginalPrice.value || !displayPrice.value) return 0
    return Math.round((1 - displayPrice.value / displayOriginalPrice.value) * 100)
})

const fmt = (p: number) => 'Rp ' + p.toLocaleString('id-ID')

const initSelection = () => {
    const skus = props.product?.skus ?? []
    if (!skus.length) return
    const target = skus.find(s => s.original_price !== null) ?? skus[0]
    if (!target.attributes.length) return
    const attrs: Record<string, string> = {}
    for (const attr of target.attributes) attrs[attr.name] = attr.value
    selectedAttrs.value = attrs
}

watch(() => props.product, (p) => {
    if (p) initSelection()
    else selectedAttrs.value = {}
}, { immediate: true })

const handleAddToCart = () => {
    const p = props.product
    const sku = selectedSku.value
    if (!p || !sku || isOutOfStock.value) return

    addItem({
        id: p.id,
        sku_id: sku.id,
        name: p.name,
        price: sku.price,
        image: sku.image ?? p.image,
        brand: p.brand,
    })
    if (p.skus?.length) saveProductSkus(p.id, p.skus)
    emit('close')
}
</script>

<template>
    <Dialog :open="open" @update:open="(v) => { if (!v) emit('close') }">
        <DialogContent class="sm:max-w-[520px] p-0 overflow-hidden gap-0">
            <div class="flex flex-col sm:flex-row gap-0">
                <!-- Product image -->
                <div class="sm:w-52 sm:flex-shrink-0 bg-gray-50 flex items-center justify-center p-4">
                    <img
                        :src="displayImage"
                        :alt="product?.name"
                        class="w-full max-h-48 sm:max-h-56 object-contain rounded"
                        @error="($event.target as HTMLImageElement).src = '/images/default.jpg'"
                    >
                </div>

                <!-- Info + selector -->
                <div class="flex-1 p-5 flex flex-col gap-3 min-w-0">
                    <DialogHeader class="p-0">
                        <p class="text-xs text-muted-foreground uppercase tracking-wide">{{ product?.brand }}</p>
                        <DialogTitle class="text-base font-bold leading-snug">{{ product?.name }}</DialogTitle>
                    </DialogHeader>

                    <!-- Price -->
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-lg font-bold text-primary">{{ fmt(displayPrice) }}</span>
                            <span v-if="discountLabel" class="text-xs px-2 py-0.5 rounded-full font-semibold"
                                style="background:var(--jp-accent, #f97316);color:#fff;">
                                {{ discountLabel }}
                            </span>
                        </div>
                        <div v-if="displayOriginalPrice" class="flex items-center gap-2 mt-0.5">
                            <span class="text-sm text-muted-foreground line-through">{{ fmt(displayOriginalPrice) }}</span>
                            <span class="text-xs font-semibold text-red-500">Hemat {{ discountPct }}%</span>
                        </div>
                    </div>

                    <!-- Variant selector -->
                    <div v-if="hasVariants" class="space-y-2">
                        <div v-for="(values, attrName) in attributeGroups" :key="attrName">
                            <p class="text-xs font-medium text-gray-600 mb-1">
                                {{ attrName }}: <strong>{{ selectedAttrs[attrName] }}</strong>
                            </p>
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="val in values"
                                    :key="val"
                                    type="button"
                                    :class="[
                                        'jp-variant-btn text-xs px-2.5 py-1 rounded border transition-colors',
                                        selectedAttrs[attrName] === val
                                            ? 'jp-variant-btn--active border-primary bg-primary/5 font-semibold text-primary'
                                            : 'border-gray-200 hover:border-primary/50'
                                    ]"
                                    @click="selectedAttrs[attrName] = val"
                                >
                                    {{ val }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Stock info -->
                    <p v-if="isOutOfStock" class="text-xs text-red-500 flex items-center gap-1">
                        <i class="fa-solid fa-circle-xmark"></i> Stok habis untuk varian ini
                    </p>
                    <p v-else class="text-xs text-green-600 flex items-center gap-1">
                        <i class="fa-solid fa-circle-check"></i> Stok tersedia: {{ displayStock }} unit
                    </p>

                    <!-- Action -->
                    <button
                        type="button"
                        class="jp-btn jp-btn-primary w-full mt-auto"
                        :disabled="!selectedSku || isOutOfStock"
                        @click="handleAddToCart"
                    >
                        <i class="fa-solid fa-bag-shopping"></i>
                        Tambah ke Keranjang
                    </button>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
