<script setup lang="ts">
import CompatibilityProductPickerModal from '@/components/pc-builder/CompatibilityProductPickerModal.vue';
import { useAiChat, type PickedProduct } from '@/composables/useAiChat';
import { usePage } from '@inertiajs/vue3';
import {
    CheckCheck,
    ChevronDown,
    Loader2,
    Package,
    Send,
    Sparkles,
    ThumbsDown,
    ThumbsUp,
    Trash2,
    X,
    XCircle,
} from 'lucide-vue-next';
import axios from 'axios';
import DOMPurify from 'dompurify';
import { marked } from 'marked';
import { computed, nextTick, ref, watch } from 'vue';

const page = usePage();
const aiChatEnabled = computed(() => !!(page.props as any).aiChatEnabled);

const {
    isOpen,
    messages,
    isLoading,
    statusText,
    pendingConfirmation,
    sendMessage,
    confirmAction,
    cancelAction,
    rateMessage,
    clearHistory,
    toggle,
} = useAiChat();

const inputText = ref('');

// ── Pilih produk (modal yang sama dengan halaman Katalog) ──────
interface ProductOption extends PickedProduct {
    product_code: string | null;
    category_name: string;
    brand_name: string | null;
    image: string | null;
}
const canPickProducts = computed(
    () => !!(page.props as any).auth?.permissions?.['product-page'],
);
const productOptions = ref<ProductOption[] | null>(null);
const pickerOpen = ref(false);
const pickerLoading = ref(false);
const picked = ref<PickedProduct[]>([]);

async function openPicker() {
    if (!productOptions.value) {
        pickerLoading.value = true;
        try {
            productOptions.value = (await axios.get(route('ai.products'))).data;
        } catch {
            pickerLoading.value = false;
            return;
        }
        pickerLoading.value = false;
    }
    pickerOpen.value = true;
}

function onPick(ids: string | string[]) {
    const set = new Set(Array.isArray(ids) ? ids : [ids]);
    picked.value = (productOptions.value ?? [])
        .filter((p) => set.has(p.id))
        .map(({ id, name }) => ({ id, name }));
}

// modal meneruskan pilihan di tiap klik, jadi di sini cukup menutup
function closePicker() {
    pickerOpen.value = false;
    nextTick(() => inputRef.value?.focus());
}

const bodyRef = ref<HTMLElement | null>(null);

function scrollToBottom() {
    nextTick(() => {
        if (bodyRef.value) {
            bodyRef.value.scrollTop = bodyRef.value.scrollHeight;
        }
    });
}

watch(messages, scrollToBottom, { deep: true });
watch(isOpen, (val) => {
    if (val) scrollToBottom();
});

// ── Slash command ──────────────────────────────────────────────
interface SlashCommand {
    name: string;
    args: string;
    description: string;
}

const commands = ref<SlashCommand[]>([]);
const activeIndex = ref(0);
const inputRef = ref<HTMLTextAreaElement | null>(null);

// Daftar perintah disaring server sesuai izin role, cukup diambil sekali saat chat dibuka
watch(isOpen, async (open) => {
    if (!open || commands.value.length) return;
    try {
        commands.value = (await axios.get(route('ai.commands'))).data;
    } catch {
        commands.value = [];
    }
});

// Menu tampil selama user masih mengetik nama perintah (belum ada spasi)
const matchedCommands = computed(() => {
    const m = inputText.value.match(/^\/(\S*)$/);
    if (!m) return [];
    const q = m[1].toLowerCase();
    return commands.value.filter((c) => c.name.startsWith(q));
});

watch(matchedCommands, () => (activeIndex.value = 0));

function pickCommand(cmd: SlashCommand) {
    if (cmd.args) {
        inputText.value = `/${cmd.name} `;
        nextTick(() => inputRef.value?.focus());
        return;
    }
    inputText.value = `/${cmd.name}`;
    handleSend();
}

async function handleSend() {
    const text = inputText.value.trim();
    if (!text) return;
    inputText.value = '';
    if (text.toLowerCase() === '/clear') {
        clearHistory();
        return;
    }
    const products = picked.value;
    picked.value = [];
    await sendMessage(text, products);
}

function handleKeyDown(e: KeyboardEvent) {
    const list = matchedCommands.value;
    if (list.length) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            const step = e.key === 'ArrowDown' ? 1 : -1;
            activeIndex.value = (activeIndex.value + step + list.length) % list.length;
            return;
        }
        if (e.key === 'Tab' || (e.key === 'Enter' && !e.shiftKey)) {
            e.preventDefault();
            pickCommand(list[activeIndex.value]);
            return;
        }
        if (e.key === 'Escape') {
            e.preventDefault();
            inputText.value = '';
            return;
        }
    }
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        handleSend();
    }
}

function formatTime(date: Date): string {
    return date.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    });
}

// Markdown lengkap (tabel, list, heading) dari AI, disaring DOMPurify sebelum v-html
function renderMarkdown(text: string): string {
    const html = (marked.parse(text, { gfm: true, breaks: true, async: false }) as string)
        // tabel lebar bisa digeser, bukan memecah layout bubble
        .replace(/<table>/g, '<div class="ai-md-table"><table>')
        .replace(/<\/table>/g, '</table></div>');
    return DOMPurify.sanitize(html);
}
</script>

<template>
    <template v-if="aiChatEnabled">
        <!-- Floating Button -->
        <button
            class="fixed right-6 bottom-6 z-50 flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-violet-600 to-indigo-600 text-white shadow-lg transition-all duration-200 hover:scale-105 hover:from-violet-500 hover:to-indigo-500 focus:ring-2 focus:ring-violet-400 focus:ring-offset-2 focus:outline-none"
            :class="{ 'scale-95': isOpen }"
            @click="toggle"
            title="Chat AI"
        >
            <X v-if="isOpen" class="h-6 w-6" />
            <Sparkles v-else class="h-6 w-6" />
        </button>

        <!-- Chat Popup -->
        <Transition
            enter-active-class="transition-all duration-200 ease-out"
            enter-from-class="opacity-0 translate-y-4 scale-95"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition-all duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 translate-y-4 scale-95"
        >
            <div
                v-if="isOpen"
                class="fixed right-6 bottom-24 z-50 flex h-[min(600px,calc(100dvh-8rem))] w-[min(26rem,calc(100vw-3rem))] flex-col overflow-hidden rounded-2xl border bg-background shadow-2xl"
            >
                <!-- Header -->
                <div
                    class="flex items-center gap-3 bg-gradient-to-r from-violet-600 to-indigo-600 px-4 py-3 text-white"
                >
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-full bg-white/20"
                    >
                        <Sparkles class="h-4 w-4" />
                    </div>
                    <div class="flex-1">
                        <p class="text-sm leading-none font-semibold">
                            Asisten AI
                        </p>
                        <p class="mt-0.5 text-xs text-white/70">
                            Admin Jaya PC Jakarta
                        </p>
                    </div>
                    <button
                        class="flex h-7 w-7 items-center justify-center rounded-full transition-colors hover:bg-white/20"
                        title="Hapus riwayat"
                        @click="clearHistory"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                    </button>
                    <button
                        class="flex h-7 w-7 items-center justify-center rounded-full transition-colors hover:bg-white/20"
                        @click="toggle"
                    >
                        <ChevronDown class="h-4 w-4" />
                    </button>
                </div>

                <!-- Messages Body -->
                <div
                    ref="bodyRef"
                    class="flex flex-1 flex-col gap-3 overflow-y-auto scroll-smooth px-4 py-3"
                >
                    <!-- Welcome message jika kosong -->
                    <div
                        v-if="messages.length === 0"
                        class="flex h-full flex-col items-center justify-center gap-3 text-center"
                    >
                        <div
                            class="flex h-14 w-14 items-center justify-center rounded-full bg-violet-100"
                        >
                            <Sparkles class="h-7 w-7 text-violet-600" />
                        </div>
                        <div>
                            <p class="text-sm font-semibold">
                                Halo! Saya Asisten AI Anda
                            </p>
                            <p
                                class="mt-1 max-w-[240px] text-xs text-muted-foreground"
                            >
                                Tanyakan tentang data toko, analisis penjualan,
                                atau minta saya membantu mengelola data.
                            </p>
                        </div>
                        <div class="flex w-full max-w-[260px] flex-col gap-1.5">
                            <button
                                v-for="hint in [
                                    '/help',
                                    'Berapa total order hari ini?',
                                    'Tampilkan produk stok < 5',
                                    'Analisis penjualan bulan ini',
                                    'Buatkan blog post tentang tips jualan online',
                                ]"
                                :key="hint"
                                class="rounded-lg border px-3 py-2 text-left text-xs transition-colors hover:bg-muted"
                                @click="sendMessage(hint)"
                            >
                                {{ hint }}
                            </button>
                        </div>
                    </div>

                    <!-- Message bubbles -->
                    <template v-else>
                        <div
                            v-for="msg in messages"
                            :key="msg.id"
                            class="flex"
                            :class="
                                msg.role === 'user'
                                    ? 'justify-end'
                                    : 'justify-start'
                            "
                        >
                            <div
                                class="rounded-2xl px-3 py-2 text-sm"
                                :class="
                                    msg.role === 'user'
                                        ? 'max-w-[80%] rounded-br-sm bg-violet-600 text-white'
                                        : 'max-w-[92%] min-w-0 rounded-bl-sm bg-muted text-foreground'
                                "
                            >
                                <p
                                    v-if="msg.role === 'user'"
                                    class="leading-relaxed whitespace-pre-wrap"
                                >
                                    {{ msg.content }}
                                </p>
                                <p
                                    v-if="msg.products?.length"
                                    class="mt-1 flex items-center gap-1 text-xs text-white/80"
                                >
                                    <Package class="h-3 w-3 flex-shrink-0" />
                                    {{ msg.products.length }} produk dipilih
                                </p>
                                <!-- eslint-disable-next-line vue/no-v-html -->
                                <div
                                    v-else
                                    class="ai-md leading-relaxed"
                                    v-html="renderMarkdown(msg.content)"
                                />
                                <div
                                    class="mt-1 flex items-center gap-1 text-[10px]"
                                    :class="
                                        msg.role === 'user'
                                            ? 'justify-end text-white/60'
                                            : 'text-muted-foreground'
                                    "
                                >
                                    <span>{{ formatTime(msg.timestamp) }}</span>
                                    <!-- Penilaian jawaban; pesan error tidak dinilai -->
                                    <template
                                        v-if="
                                            msg.role === 'assistant' &&
                                            !msg.content.startsWith('⚠️')
                                        "
                                    >
                                        <button
                                            v-for="r in (['up', 'down'] as const)"
                                            :key="r"
                                            type="button"
                                            class="ml-1 flex h-6 w-6 items-center justify-center rounded-md transition-colors hover:bg-background/70 hover:text-foreground"
                                            :class="
                                                msg.feedback === r
                                                    ? r === 'up'
                                                        ? 'text-emerald-600'
                                                        : 'text-red-600'
                                                    : ''
                                            "
                                            :aria-label="
                                                r === 'up'
                                                    ? 'Jawaban membantu'
                                                    : 'Jawaban kurang tepat'
                                            "
                                            :aria-pressed="msg.feedback === r"
                                            @click="rateMessage(msg, r)"
                                        >
                                            <ThumbsUp
                                                v-if="r === 'up'"
                                                class="h-3.5 w-3.5"
                                                :fill="
                                                    msg.feedback === 'up'
                                                        ? 'currentColor'
                                                        : 'none'
                                                "
                                            />
                                            <ThumbsDown
                                                v-else
                                                class="h-3.5 w-3.5"
                                                :fill="
                                                    msg.feedback === 'down'
                                                        ? 'currentColor'
                                                        : 'none'
                                                "
                                            />
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Loading indicator -->
                        <div v-if="isLoading" class="flex justify-start">
                            <div
                                class="flex items-center gap-2 rounded-2xl rounded-bl-sm bg-muted px-4 py-3"
                            >
                                <div class="flex items-center gap-1">
                                    <span
                                        v-for="i in 3"
                                        :key="i"
                                        class="h-2 w-2 animate-bounce rounded-full bg-violet-500"
                                        :style="{
                                            animationDelay: `${(i - 1) * 200}ms`,
                                            animationDuration: '0.8s',
                                        }"
                                    />
                                </div>
                                <span
                                    v-if="statusText"
                                    class="text-xs text-muted-foreground"
                                    aria-live="polite"
                                    >{{ statusText }}</span
                                >
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Confirmation Card -->
                <div
                    v-if="pendingConfirmation && !isLoading"
                    class="mx-3 mb-2 rounded-xl border border-amber-200 bg-amber-50 p-3"
                >
                    <p class="mb-1 text-xs font-semibold text-amber-800">
                        ⚠️ Konfirmasi Aksi
                    </p>
                    <p class="mb-3 text-xs text-amber-700">
                        {{ pendingConfirmation.message }}
                    </p>
                    <div class="flex gap-2">
                        <button
                            class="flex flex-1 items-center justify-center gap-1 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium transition-colors hover:bg-gray-50"
                            @click="cancelAction"
                        >
                            <XCircle class="h-3.5 w-3.5" /> Batalkan
                        </button>
                        <button
                            class="flex flex-1 items-center justify-center gap-1 rounded-lg bg-violet-600 px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-violet-700"
                            @click="confirmAction"
                        >
                            <CheckCheck class="h-3.5 w-3.5" /> Konfirmasi
                        </button>
                    </div>
                </div>

                <!-- Produk terpilih, ikut terkirim bersama pesan berikutnya -->
                <div
                    v-if="picked.length"
                    class="flex flex-wrap gap-1 border-t px-3 pt-2"
                >
                    <span
                        v-for="p in picked.slice(0, 3)"
                        :key="p.id"
                        class="inline-flex max-w-full items-center gap-1 rounded-full bg-violet-50 py-0.5 pr-1 pl-2 text-xs text-violet-700 dark:bg-violet-950 dark:text-violet-300"
                    >
                        <span class="truncate">{{ p.name }}</span>
                        <button
                            type="button"
                            class="rounded-full p-0.5 hover:bg-violet-100 dark:hover:bg-violet-900"
                            :aria-label="`Hapus ${p.name} dari pilihan`"
                            @click="picked = picked.filter((x) => x.id !== p.id)"
                        >
                            <X class="h-3 w-3" />
                        </button>
                    </span>
                    <button
                        v-if="picked.length > 3"
                        type="button"
                        class="rounded-full bg-violet-50 px-2 py-0.5 text-xs text-violet-700 hover:bg-violet-100 dark:bg-violet-950 dark:text-violet-300"
                        @click="openPicker"
                    >
                        +{{ picked.length - 3 }} lainnya
                    </button>
                </div>

                <!-- Input Footer -->
                <div class="relative flex items-end gap-2 border-t px-3 py-2">
                    <!-- Menu slash command -->
                    <ul
                        v-if="matchedCommands.length"
                        id="ai-command-menu"
                        role="listbox"
                        aria-label="Perintah"
                        class="absolute right-3 bottom-full left-3 mb-1 max-h-60 overflow-y-auto rounded-xl border bg-popover p-1 shadow-lg"
                    >
                        <li
                            v-for="(cmd, i) in matchedCommands"
                            :id="`ai-cmd-${cmd.name}`"
                            :key="cmd.name"
                            role="option"
                            :aria-selected="i === activeIndex"
                            class="flex cursor-pointer items-baseline gap-2 rounded-lg px-2.5 py-1.5 text-sm"
                            :class="i === activeIndex ? 'bg-muted' : ''"
                            @mouseenter="activeIndex = i"
                            @mousedown.prevent="pickCommand(cmd)"
                        >
                            <span class="font-mono font-medium"
                                >/{{ cmd.name }}</span
                            >
                            <span
                                v-if="cmd.args"
                                class="font-mono text-xs text-muted-foreground"
                                >{{ cmd.args }}</span
                            >
                            <span
                                class="ml-auto truncate text-xs text-muted-foreground"
                                >{{ cmd.description }}</span
                            >
                        </li>
                    </ul>
                    <button
                        v-if="canPickProducts"
                        type="button"
                        class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl border text-muted-foreground transition-colors hover:bg-muted hover:text-foreground disabled:opacity-50"
                        :class="picked.length ? 'border-violet-400 text-violet-600' : ''"
                        :disabled="isLoading || pickerLoading"
                        aria-label="Pilih produk"
                        title="Pilih produk"
                        @click="openPicker"
                    >
                        <Loader2
                            v-if="pickerLoading"
                            class="h-4 w-4 animate-spin"
                        />
                        <Package v-else class="h-4 w-4" />
                    </button>
                    <textarea
                        ref="inputRef"
                        v-model="inputText"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-controls="ai-command-menu"
                        :aria-expanded="matchedCommands.length > 0"
                        :aria-activedescendant="
                            matchedCommands[activeIndex]
                                ? `ai-cmd-${matchedCommands[activeIndex].name}`
                                : undefined
                        "
                        rows="1"
                        placeholder="Ketik pesan, atau / untuk perintah"
                        class="max-h-28 flex-1 resize-none overflow-y-auto rounded-xl border bg-muted/50 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-violet-400"
                        style="field-sizing: content; min-height: 38px"
                        :disabled="isLoading"
                        @keydown="handleKeyDown"
                    />
                    <button
                        class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-violet-600 text-white transition-colors hover:bg-violet-700 disabled:opacity-50"
                        :disabled="isLoading || !inputText.trim()"
                        @click="handleSend"
                    >
                        <Loader2
                            v-if="isLoading"
                            class="h-4 w-4 animate-spin"
                        />
                        <Send v-else class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </Transition>

        <CompatibilityProductPickerModal
            v-if="canPickProducts"
            :open="pickerOpen"
            title-label="Chat AI"
            slot-label="Pilih produk"
            slot-icon=""
            :options="productOptions ?? []"
            multiple
            :model-value="picked.map((p) => p.id)"
            @select="onPick"
            @close="closePicker"
        />
    </template>
</template>

<style scoped>
/* Tipografi jawaban AI: rapat karena widget sempit */
.ai-md :deep(> * + *) {
    margin-top: 0.5rem;
}
.ai-md :deep(h1),
.ai-md :deep(h2),
.ai-md :deep(h3),
.ai-md :deep(h4) {
    font-weight: 600;
    font-size: 0.875rem;
}
.ai-md :deep(ul),
.ai-md :deep(ol) {
    padding-left: 1.1rem;
}
.ai-md :deep(ul) {
    list-style: disc;
}
.ai-md :deep(ol) {
    list-style: decimal;
}
.ai-md :deep(li + li) {
    margin-top: 0.125rem;
}
.ai-md :deep(a) {
    text-decoration: underline;
    text-underline-offset: 2px;
}
.ai-md :deep(code) {
    font-family: ui-monospace, monospace;
    font-size: 0.75rem;
    padding: 0 0.25rem;
    border-radius: 0.25rem;
    background: color-mix(in oklab, currentColor 10%, transparent);
}
.ai-md :deep(pre) {
    overflow-x: auto;
    padding: 0.5rem;
    border-radius: 0.5rem;
    background: color-mix(in oklab, currentColor 8%, transparent);
}
.ai-md :deep(pre code) {
    padding: 0;
    background: none;
}
.ai-md :deep(hr) {
    border-color: color-mix(in oklab, currentColor 15%, transparent);
}
.ai-md :deep(.ai-md-table) {
    overflow-x: auto;
    border-radius: 0.5rem;
    border: 1px solid color-mix(in oklab, currentColor 15%, transparent);
    background: var(--background);
}
.ai-md :deep(table) {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.75rem;
}
.ai-md :deep(th),
.ai-md :deep(td) {
    padding: 0.375rem 0.5rem;
    text-align: left;
    vertical-align: top;
}
.ai-md :deep(th) {
    font-weight: 600;
    white-space: nowrap;
    background: color-mix(in oklab, currentColor 6%, transparent);
}
.ai-md :deep(tr + tr td) {
    border-top: 1px solid color-mix(in oklab, currentColor 10%, transparent);
}
</style>
