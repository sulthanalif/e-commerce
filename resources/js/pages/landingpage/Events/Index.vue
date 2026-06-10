<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import ConfirmDialog from '@/components/AlertDialog.vue'
import { Plus, Pencil, Trash2, Sparkles, Home, Calendar, ToggleLeft, ToggleRight } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

interface EventItem {
    id: string
    name: string
    slug: string
    type: string
    start_date: string | null
    end_date: string | null
    is_active: boolean
    is_homepage: boolean
    theme_color: string
    banner_image: string | null
}

const props = defineProps<{ events: EventItem[] }>()

const page = usePage()
const authPerms = page.props.auth.permissions as string[]
const canCreate = computed(() => authPerms.includes('landingpage-event-create'))
const canEdit   = computed(() => authPerms.includes('landingpage-event-edit'))
const canDelete  = computed(() => authPerms.includes('landingpage-event-delete'))

const breadcrumbs = [
    { title: 'Halaman Depan', href: '#' },
    { title: 'Event', href: route('landingpage.events.index') },
]

const typeLabel: Record<string, string> = {
    flash_sale:  'Flash Sale',
    harbolnas:   'Harbolnas',
    on_sale:     'On Sale',
    new_arrival: 'New Arrival',
}

const typeBadgeClass: Record<string, string> = {
    flash_sale:  'bg-red-100 text-red-700 border-red-200',
    harbolnas:   'bg-purple-100 text-purple-700 border-purple-200',
    on_sale:     'bg-blue-100 text-blue-700 border-blue-200',
    new_arrival: 'bg-emerald-100 text-emerald-700 border-emerald-200',
}

const fmt = (d: string | null) => d
    ? new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
    : '—'

const isRunning = (e: EventItem) => {
    if (!e.is_active) return false
    const today = new Date().toISOString().slice(0, 10)
    const afterStart = !e.start_date || e.start_date <= today
    const beforeEnd  = !e.end_date   || e.end_date   >= today
    return afterStart && beforeEnd
}

// Delete
const deleteTarget = ref<EventItem | null>(null)
const deleteLoading = ref(false)
const deleteForm    = useForm({})

const openDelete = (e: EventItem) => { deleteTarget.value = e }

const confirmDelete = () => {
    if (!deleteTarget.value) return
    deleteLoading.value = true
    deleteForm.delete(route('landingpage.events.destroy', deleteTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => { deleteTarget.value = null; toast.success('Event berhasil dihapus.') },
        onError:   () => toast.error('Gagal menghapus event.'),
        onFinish:  () => { deleteLoading.value = false },
    })
}

// Set homepage
const homepageLoading = ref<string | null>(null)

const toggleHomepage = (e: EventItem) => {
    homepageLoading.value = e.id
    router.post(route('landingpage.events.set-homepage', e.id), {}, {
        preserveScroll: true,
        onSuccess: () => toast.success(e.is_homepage ? 'Homepage direset.' : `"${e.name}" aktif di homepage.`),
        onError:   () => toast.error('Gagal mengubah homepage.'),
        onFinish:  () => { homepageLoading.value = null },
    })
}
</script>

<template>
    <Head title="Event" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight flex items-center gap-2">
                        <Sparkles class="h-6 w-6" /> Event & Promo
                    </h1>
                    <p class="text-sm text-muted-foreground mt-1">
                        Kelola halaman event. Aktifkan satu sebagai homepage agar "/" redirect ke halaman event.
                    </p>
                </div>
                <Link v-if="canCreate" :href="route('landingpage.events.create')">
                    <Button data-tour="lp-events-add-btn" class="gap-2">
                        <Plus class="h-4 w-4" /> Buat Event
                    </Button>
                </Link>
            </div>

            <div v-if="events.length === 0" class="rounded-xl border bg-card shadow-sm p-12 text-center text-muted-foreground">
                <Sparkles class="h-10 w-10 mx-auto mb-3 opacity-30" />
                <p class="text-base font-medium">Belum ada event</p>
                <p class="text-sm mt-1">Buat event pertama untuk mulai.</p>
            </div>

            <div v-else data-tour="lp-events-table" class="rounded-xl border bg-card shadow-sm overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/40">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-muted-foreground">Event</th>
                            <th class="px-4 py-3 text-left font-medium text-muted-foreground">Type</th>
                            <th class="px-4 py-3 text-left font-medium text-muted-foreground">Periode</th>
                            <th class="px-4 py-3 text-left font-medium text-muted-foreground">Status</th>
                            <th class="px-4 py-3 text-left font-medium text-muted-foreground">Homepage</th>
                            <th class="px-4 py-3 text-right font-medium text-muted-foreground">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="event in events" :key="event.id" class="hover:bg-muted/20 transition-colors">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div
                                        v-if="event.banner_image"
                                        class="w-10 h-10 rounded-lg bg-cover bg-center flex-shrink-0 border"
                                        :style="`background-image: url('${event.banner_image}')`"
                                    />
                                    <div
                                        v-else
                                        class="w-10 h-10 rounded-lg flex-shrink-0 flex items-center justify-center border"
                                        :style="`background-color: ${event.theme_color}22; border-color: ${event.theme_color}44`"
                                    >
                                        <Sparkles class="h-4 w-4" :style="`color: ${event.theme_color}`" />
                                    </div>
                                    <div>
                                        <div class="font-semibold">{{ event.name }}</div>
                                        <div class="text-xs text-muted-foreground">/event/{{ event.slug }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <Badge variant="outline" :class="typeBadgeClass[event.type]">
                                    {{ typeLabel[event.type] }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                <div class="flex items-center gap-1.5 text-xs">
                                    <Calendar class="h-3 w-3" />
                                    {{ fmt(event.start_date) }} – {{ fmt(event.end_date) }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    variant="outline"
                                    :class="isRunning(event)
                                        ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                                        : event.is_active
                                            ? 'bg-amber-100 text-amber-700 border-amber-200'
                                            : 'bg-slate-100 text-slate-500 border-slate-200'"
                                >
                                    {{ isRunning(event) ? 'Berjalan' : event.is_active ? 'Terjadwal' : 'Non-aktif' }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3">
                                <button
                                    type="button"
                                    :disabled="homepageLoading === event.id"
                                    class="flex items-center gap-1.5 text-xs font-medium transition-colors disabled:opacity-50"
                                    :class="event.is_homepage ? 'text-primary' : 'text-muted-foreground hover:text-foreground'"
                                    @click="toggleHomepage(event)"
                                >
                                    <component :is="event.is_homepage ? ToggleRight : ToggleLeft" class="h-5 w-5" />
                                    {{ event.is_homepage ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <Link v-if="canEdit" :href="route('landingpage.events.edit', event.id)">
                                        <Button size="sm" variant="ghost" class="h-8 w-8 p-0">
                                            <Pencil class="h-3.5 w-3.5" />
                                        </Button>
                                    </Link>
                                    <Button
                                        v-if="canDelete"
                                        size="sm" variant="ghost"
                                        class="h-8 w-8 p-0 text-destructive hover:text-destructive"
                                        @click="openDelete(event)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>

        <ConfirmDialog
            :open="!!deleteTarget"
            title="Hapus Event"
            :description="`Yakin ingin menghapus event '${deleteTarget?.name}'? Tindakan ini tidak bisa dibatalkan.`"
            confirm-text="Hapus"
            variant="destructive"
            :is-loading="deleteLoading"
            @confirm="confirmDelete"
            @update:open="(v) => { if (!v) deleteTarget = null }"
        />
    </AppLayout>
</template>
