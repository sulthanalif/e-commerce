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
import { ref, computed, h, type Component } from 'vue'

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
  DropdownMenuSeparator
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
import { ChevronDown, MoreHorizontal } from 'lucide-vue-next'
import { valueUpdater } from '@/lib/utils'

export interface ActionItem<T> {
  label: string
  icon?: Component
  class?: string
  onClick: (row: T) => void
}

// --- PROPS DIPERBAHARUI ---
const props = defineProps<{
  columns: ColumnDef<TData, TValue>[]
  data: TData[]
  // Props untuk Server-side
  total: number          // Total data dari BE (total)
  perPage: number       // Data per halaman (per_page)
  currentPage: number    // Halaman saat ini (current_page)
  
  actions?: boolean
  actionList?: ActionItem<TData>[]
  rowSelection?: boolean
}>()

// --- EMITS UNTUK NAVIGASI ---
const emit = defineEmits(['pageChange', 'perPageChange', 'searchChange'])

const sorting = ref<SortingState>([])
const columnFilters = ref<ColumnFiltersState>([])
const columnVisibility = ref<VisibilityState>({})

const tableColumns = computed(() => {
  const cols = [...props.columns]
  if (props.actions && props.actionList) {
    cols.push({
      id: 'actions',
      enableHiding: false,
      cell: ({ row }) => {
        return h(DropdownMenu, {}, {
          default: () => [
            h(DropdownMenuTrigger, { asChild: true }, () =>
              h(Button, { variant: 'ghost', class: 'h-8 w-8 p-0' }, () =>
                [h('span', { class: 'sr-only' }, 'Open menu'), h(MoreHorizontal, { class: 'h-4 w-4' })]
              )
            ),
            h(DropdownMenuContent, { align: 'end' }, () => [
              h(DropdownMenuLabel, () => 'Actions'),
              h(DropdownMenuSeparator),
              ...props.actionList!.map((action) =>
                h(DropdownMenuItem, {
                  class: action.class,
                  onClick: () => action.onClick(row.original)
                }, () => [
                  action.icon ? h(action.icon, { class: 'mr-2 h-4 w-4' }) : null,
                  action.label
                ])
              )
            ])
          ]
        })
      }
    })
  }
  return cols
})

const table = useVueTable({
  get data() { return props.data },
  get columns() { return tableColumns.value },
  getCoreRowModel: getCoreRowModel(),
  getSortedRowModel: getSortedRowModel(),
  
  // --- KONFIGURASI MANUAL (SERVER SIDE) ---
  manualPagination: true, 
  rowCount: props.total, // Beritahu TanStack total data keseluruhan
  
  state: {
    get sorting() { return sorting.value },
    get columnFilters() { return columnFilters.value },
    get columnVisibility() { return columnVisibility.value },
    pagination: {
      pageIndex: props.currentPage - 1, // TanStack pakai 0-based index
      pageSize: props.perPage,
    },
  },
  onSortingChange: updaterOrValue => valueUpdater(updaterOrValue, sorting),
  onColumnFiltersChange: updaterOrValue => valueUpdater(updaterOrValue, columnFilters),
  onColumnVisibilityChange: updaterOrValue => valueUpdater(updaterOrValue, columnVisibility),
})

// Fungsi Helper untuk Emit
const handlePageChange = (val: number) => emit('pageChange', val)
const handlePerPageChange = (val: string) => emit('perPageChange', parseInt(val))
</script>

<template>
  <div class="w-full">
    <div class="flex items-center py-4 gap-2">
      <slot name="toolbar" :table="table">
        <Input
          class="max-w-sm"
          placeholder="Search..."
          @input="(e : any) => emit('searchChange', (e.target as HTMLInputElement).value)"
        />
      </slot>

      

      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <Button variant="outline" class="ml-auto">
            Columns <ChevronDown class="ml-2 h-4 w-4" />
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
          <DropdownMenuCheckboxItem
            v-for="column in table.getAllColumns().filter((column) => column.getCanHide())"
            :key="column.id"
            class="capitalize"
            :model-value="column.getIsVisible()"
            @update:model-value="(value) => column.toggleVisibility(!!value)"
          >
            {{ column.id }}
          </DropdownMenuCheckboxItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </div>

    <div class="rounded-md border">
      <Table>
        <TableHeader>
          <TableRow v-for="headerGroup in table.getHeaderGroups()" :key="headerGroup.id">
            <TableHead v-for="header in headerGroup.headers" :key="header.id">
              <FlexRender v-if="!header.isPlaceholder" :render="header.column.columnDef.header" :props="header.getContext()" />
            </TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          <template v-if="props.data.length">
            <TableRow v-for="row in table.getRowModel().rows" :key="row.id">
              <TableCell v-for="cell in row.getVisibleCells()" :key="cell.id">
                <FlexRender :render="cell.column.columnDef.cell" :props="cell.getContext()" />
              </TableCell>
            </TableRow>
          </template>
          <TableRow v-else>
            <TableCell :colspan="tableColumns.length" class="h-24 text-center text-muted-foreground">
              No results.
            </TableCell>
          </TableRow>
        </TableBody>
      </Table>
    </div>

    <div class="flex items-center justify-between py-4">
      <div class="flex items-center gap-2">
        <Select :model-value="`${props.perPage}`" @update:model-value="(val) => handlePerPageChange(val as string)">
          <SelectTrigger class="h-8 w-[70px]">
            <SelectValue :placeholder="`${props.perPage}`" />
          </SelectTrigger>
          <SelectContent side="top">
            <SelectItem v-for="size in [10, 20, 30, 40, 50]" :key="size" :value="`${size}`">
              {{ size }}
            </SelectItem>
          </SelectContent>
        </Select>
      </div>
      <div class="text-sm text-muted-foreground">
        Showing 
        {{ (currentPage - 1) * perPage + 1 }} to 
        {{ Math.min(currentPage * perPage, total) }} of 
        {{ total }} entries
      </div>

      <div class="flex items-center space-x-2">
        <Pagination
          v-slot="{ page }"
          :total="total"
          :items-per-page="perPage"
          :page="currentPage"
          :sibling-count="1"
          show-edges
          @update:page="handlePageChange"
        >
          <PaginationContent v-slot="{ items }">
            <PaginationPrevious :disabled="currentPage === 1" @click="handlePageChange(currentPage - 1)" />

            <template v-for="(item, index) in items">
              <PaginationItem v-if="item.type === 'page'" :key="index" :value="item.value" as-child>
                <Button size="sm" :variant="item.value === page ? 'default' : 'outline'" @click="handlePageChange(item.value)">
                  {{ item.value }}
                </Button>
              </PaginationItem>
              <PaginationEllipsis v-else :key="item.type" :index="index" />
            </template>

            <PaginationNext :disabled="currentPage >= Math.ceil(total / perPage)" @click="handlePageChange(currentPage + 1)" />
          </PaginationContent>
        </Pagination>
      </div>
    </div>
  </div>
</template>