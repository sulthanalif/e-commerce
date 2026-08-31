<script setup lang="ts" generic="TData, TValue">
import type {
  ColumnDef,
  ColumnFiltersState,
  SortingState,
  VisibilityState,
} from '@tanstack/vue-table'
import {
  FlexRender,
  getCoreRowModel,
  getSortedRowModel,
  useVueTable,
} from '@tanstack/vue-table'
import { ref, computed, h, watch, type Component } from 'vue'

import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import {
  DropdownMenu,
  DropdownMenuCheckboxItem,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuTrigger,
  DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import {
  Pagination,
  PaginationContent,
  PaginationEllipsis,
  PaginationItem,
  PaginationNext,
  PaginationPrevious,
} from '@/components/ui/pagination'
import { ChevronDown, MoreHorizontal, Search } from 'lucide-vue-next'
import { valueUpdater } from '@/lib/utils'

export interface ActionItem<T> {
  label: string
  icon?: Component
  class?: string
  onClick: (row: T) => void
  hidden?: (row: T) => boolean
}

const props = withDefaults(defineProps<{
  columns: ColumnDef<TData, TValue>[]
  data: TData[]
  total: number
  perPage: number
  currentPage: number
  actions?: boolean
  actionList?: ActionItem<TData>[]
  rowSelection?: boolean
  searchPlaceholder?: string
}>(), {
  searchPlaceholder: 'Cari...',
  actions: false,
})

const emit = defineEmits<{
  pageChange: [page: number]
  perPageChange: [perPage: number]
  searchChange: [search: string]
}>()

const sorting = ref<SortingState>([])
const columnFilters = ref<ColumnFiltersState>([])
const columnVisibility = ref<VisibilityState>({})
const searchInput = ref(
  typeof window !== 'undefined'
    ? (new URLSearchParams(window.location.search).get('search') ?? '')
    : ''
)

watch(searchInput, (val) => {
  emit('searchChange', val)
})

const tableColumns = computed(() => {
  const cols = [...props.columns]
  if (props.actions && props.actionList?.length) {
    cols.push({
      id: 'actions',
      enableHiding: false,
      cell: ({ row }) =>
        h(DropdownMenu, {}, {
          default: () => [
            h(DropdownMenuTrigger, { asChild: true }, () =>
              h(Button, { variant: 'ghost', class: 'h-8 w-8 p-0' }, () => [
                h('span', { class: 'sr-only' }, 'Buka menu'),
                h(MoreHorizontal, { class: 'h-4 w-4' }),
              ])
            ),
            h(DropdownMenuContent, { align: 'end' }, () => [
              h(DropdownMenuLabel, () => 'Aksi'),
              h(DropdownMenuSeparator),
              ...props.actionList!
                .filter(action => !action.hidden?.(row.original))
                .map(action =>
                  h(DropdownMenuItem, {
                    class: action.class,
                    onClick: () => action.onClick(row.original),
                  }, () => [
                    action.icon ? h(action.icon, { class: 'mr-2 h-4 w-4' }) : null,
                    action.label,
                  ])
                ),
            ]),
          ],
        }),
    })
  }
  return cols
})

const table = useVueTable({
  get data() { return props.data },
  get columns() { return tableColumns.value },
  getCoreRowModel: getCoreRowModel(),
  getSortedRowModel: getSortedRowModel(),
  manualPagination: true,
  rowCount: props.total,
  state: {
    get sorting() { return sorting.value },
    get columnFilters() { return columnFilters.value },
    get columnVisibility() { return columnVisibility.value },
    pagination: {
      pageIndex: props.currentPage - 1,
      pageSize: props.perPage,
    },
  },
  onSortingChange: u => valueUpdater(u, sorting),
  onColumnFiltersChange: u => valueUpdater(u, columnFilters),
  onColumnVisibilityChange: u => valueUpdater(u, columnVisibility),
})

const from = computed(() => props.total === 0 ? 0 : (props.currentPage - 1) * props.perPage + 1)
const to   = computed(() => Math.min(props.currentPage * props.perPage, props.total))
const totalPages = computed(() => Math.ceil(props.total / props.perPage))
</script>

<template>
  <div class="w-full">

    <!-- Toolbar: Search + Column Toggle -->
    <div class="flex items-center gap-2 px-4 py-3 border-b">
      <slot name="toolbar" :table="table">
        <div class="relative flex-1 max-w-xs">
          <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground pointer-events-none" />
          <Input
            v-model="searchInput"
            :placeholder="searchPlaceholder"
            class="pl-9 h-9"
          />
        </div>
      </slot>

      <slot name="filters" />

      <div class="ml-auto">
        <DropdownMenu>
          <DropdownMenuTrigger as-child>
            <Button variant="outline" size="sm" class="gap-1.5 h-9">
              Kolom <ChevronDown class="h-3.5 w-3.5" />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" class="w-48">
            <DropdownMenuCheckboxItem
              v-for="column in table.getAllColumns().filter(col => col.getCanHide())"
              :key="column.id"
              :model-value="column.getIsVisible()"
              @update:model-value="val => column.toggleVisibility(!!val)"
            >
              {{ typeof column.columnDef.header === 'string' ? column.columnDef.header : column.id }}
            </DropdownMenuCheckboxItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </div>
    </div>

    <!-- Table (edge-to-edge, no extra border) -->
    <Table>
      <TableHeader>
        <TableRow v-for="headerGroup in table.getHeaderGroups()" :key="headerGroup.id">
          <TableHead v-for="header in headerGroup.headers" :key="header.id">
            <FlexRender
              v-if="!header.isPlaceholder"
              :render="header.column.columnDef.header"
              :props="header.getContext()"
            />
          </TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <template v-if="data.length">
          <TableRow
            v-for="row in table.getRowModel().rows"
            :key="row.id"
            class="hover:bg-muted/40 transition-colors"
          >
            <TableCell v-for="cell in row.getVisibleCells()" :key="cell.id">
              <FlexRender :render="cell.column.columnDef.cell" :props="cell.getContext()" />
            </TableCell>
          </TableRow>
        </template>
        <TableRow v-else>
          <TableCell :colspan="tableColumns.length" class="h-32 text-center text-muted-foreground text-sm">
            Tidak ada data yang ditemukan.
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>

    <!-- Footer: Per Page + Info + Pagination -->
    <div class="flex items-center justify-between gap-4 px-4 py-3 border-t">
      <!-- Per-page selector -->
      <div class="flex items-center gap-2 text-sm text-muted-foreground">
        <span class="hidden sm:inline">Baris per halaman</span>
        <Select
          :model-value="`${perPage}`"
          @update:model-value="val => emit('perPageChange', parseInt(val as string))"
        >
          <SelectTrigger class="h-8 w-[70px]">
            <SelectValue :placeholder="`${perPage}`" />
          </SelectTrigger>
          <SelectContent side="top">
            <SelectItem v-for="size in [10, 25, 50, 100]" :key="size" :value="`${size}`">
              {{ size }}
            </SelectItem>
          </SelectContent>
        </Select>
      </div>

      <!-- Info -->
      <span class="text-sm text-muted-foreground">
        <template v-if="total > 0">{{ from }}–{{ to }} dari {{ total }}</template>
        <template v-else>Tidak ada data</template>
      </span>

      <!-- Pagination -->
      <Pagination
        v-if="totalPages > 1"
        v-slot="{ page }"
        :total="total"
        :items-per-page="perPage"
        :page="currentPage"
        :sibling-count="1"
        show-edges
        @update:page="val => emit('pageChange', val)"
      >
        <PaginationContent v-slot="{ items }">
          <PaginationPrevious
            :disabled="currentPage === 1"
            @click="emit('pageChange', currentPage - 1)"
          />
          <template v-for="(item, index) in items">
            <PaginationItem v-if="item.type === 'page'" :key="index" :value="item.value" as-child>
              <Button
                size="sm"
                :variant="item.value === page ? 'default' : 'outline'"
                @click="emit('pageChange', item.value)"
              >
                {{ item.value }}
              </Button>
            </PaginationItem>
            <PaginationEllipsis v-else :key="item.type" :index="index" />
          </template>
          <PaginationNext
            :disabled="currentPage >= totalPages"
            @click="emit('pageChange', currentPage + 1)"
          />
        </PaginationContent>
      </Pagination>
      <div v-else />
    </div>

  </div>
</template>
