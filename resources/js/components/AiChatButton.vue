<script setup lang="ts">
import { ref, nextTick, watch, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useAiChat } from '@/composables/useAiChat';
import {
    Sparkles, X, Trash2, Send, Loader2, CheckCheck, XCircle, ChevronDown,
} from 'lucide-vue-next';

const page = usePage();
const aiChatEnabled = computed(() => !!(page.props as any).aiChatEnabled);

const {
    isOpen, messages, isLoading, pendingConfirmation,
    sendMessage, confirmAction, cancelAction, clearHistory, toggle,
} = useAiChat();

const inputText  = ref('');
const bodyRef    = ref<HTMLElement | null>(null);

function scrollToBottom() {
    nextTick(() => {
        if (bodyRef.value) {
            bodyRef.value.scrollTop = bodyRef.value.scrollHeight;
        }
    });
}

watch(messages, scrollToBottom, { deep: true });
watch(isOpen, (val) => { if (val) scrollToBottom(); });

async function handleSend() {
    const text = inputText.value.trim();
    if (!text) return;
    inputText.value = '';
    await sendMessage(text);
}

function handleKeyDown(e: KeyboardEvent) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        handleSend();
    }
}

function formatTime(date: Date): string {
    return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
}

// Simple markdown: bold, code, newlines
function renderMarkdown(text: string): string {
    return text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        .replace(/`([^`]+)`/g, '<code class="bg-muted px-1 rounded text-xs font-mono">$1</code>')
        .replace(/\n/g, '<br>');
}
</script>

<template>
    <template v-if="aiChatEnabled">
        <!-- Floating Button -->
        <button
            class="fixed bottom-6 right-6 z-50 flex h-14 w-14 items-center justify-center rounded-full shadow-lg
                   bg-gradient-to-br from-violet-600 to-indigo-600 text-white
                   hover:from-violet-500 hover:to-indigo-500 hover:scale-105
                   transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-violet-400 focus:ring-offset-2"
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
                class="fixed bottom-24 right-6 z-50 flex flex-col w-96 h-[560px] rounded-2xl border bg-background shadow-2xl overflow-hidden"
            >
                <!-- Header -->
                <div class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-violet-600 to-indigo-600 text-white">
                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-white/20">
                        <Sparkles class="h-4 w-4" />
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm leading-none">Asisten AI</p>
                        <p class="text-xs text-white/70 mt-0.5">Admin Jaya PC Jakarta</p>
                    </div>
                    <button
                        class="flex h-7 w-7 items-center justify-center rounded-full hover:bg-white/20 transition-colors"
                        title="Hapus riwayat"
                        @click="clearHistory"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                    </button>
                    <button
                        class="flex h-7 w-7 items-center justify-center rounded-full hover:bg-white/20 transition-colors"
                        @click="toggle"
                    >
                        <ChevronDown class="h-4 w-4" />
                    </button>
                </div>

                <!-- Messages Body -->
                <div
                    ref="bodyRef"
                    class="flex-1 overflow-y-auto px-4 py-3 flex flex-col gap-3 scroll-smooth"
                >
                    <!-- Welcome message jika kosong -->
                    <div v-if="messages.length === 0" class="flex flex-col items-center justify-center h-full gap-3 text-center">
                        <div class="flex h-14 w-14 items-center justify-center rounded-full bg-violet-100">
                            <Sparkles class="h-7 w-7 text-violet-600" />
                        </div>
                        <div>
                            <p class="font-semibold text-sm">Halo! Saya Asisten AI Anda</p>
                            <p class="text-xs text-muted-foreground mt-1 max-w-[240px]">
                                Tanyakan tentang data toko, analisis penjualan, atau minta saya membantu mengelola data.
                            </p>
                        </div>
                        <div class="flex flex-col gap-1.5 w-full max-w-[260px]">
                            <button
                                v-for="hint in ['Berapa total order hari ini?', 'Tampilkan produk stok < 5', 'Analisis penjualan bulan ini', 'Buatkan blog post tentang tips jualan online']"
                                :key="hint"
                                class="text-xs text-left px-3 py-2 rounded-lg border hover:bg-muted transition-colors"
                                @click="sendMessage(hint)"
                            >{{ hint }}</button>
                        </div>
                    </div>

                    <!-- Message bubbles -->
                    <template v-else>
                        <div
                            v-for="msg in messages"
                            :key="msg.id"
                            class="flex"
                            :class="msg.role === 'user' ? 'justify-end' : 'justify-start'"
                        >
                            <div
                                class="max-w-[80%] rounded-2xl px-3 py-2 text-sm"
                                :class="msg.role === 'user'
                                    ? 'bg-violet-600 text-white rounded-br-sm'
                                    : 'bg-muted text-foreground rounded-bl-sm'"
                            >
                                <!-- eslint-disable-next-line vue/no-v-html -->
                                <p class="leading-relaxed" v-html="renderMarkdown(msg.content)" />
                                <p
                                    class="text-[10px] mt-1"
                                    :class="msg.role === 'user' ? 'text-white/60 text-right' : 'text-muted-foreground'"
                                >
                                    {{ formatTime(msg.timestamp) }}
                                </p>
                            </div>
                        </div>

                        <!-- Loading indicator -->
                        <div v-if="isLoading" class="flex justify-start">
                            <div class="bg-muted rounded-2xl rounded-bl-sm px-4 py-3 flex gap-2 items-center">
                                <div class="flex gap-1 items-center">
                                    <span
                                        v-for="i in 3"
                                        :key="i"
                                        class="h-2 w-2 rounded-full bg-violet-500 animate-bounce"
                                        :style="{ animationDelay: `${(i - 1) * 200}ms`, animationDuration: '0.8s' }"
                                    />
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Confirmation Card -->
                <div v-if="pendingConfirmation && !isLoading" class="mx-3 mb-2 rounded-xl border border-amber-200 bg-amber-50 p-3">
                    <p class="text-xs font-semibold text-amber-800 mb-1">⚠️ Konfirmasi Aksi</p>
                    <p class="text-xs text-amber-700 mb-3">{{ pendingConfirmation.message }}</p>
                    <div class="flex gap-2">
                        <button
                            class="flex-1 flex items-center justify-center gap-1 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium hover:bg-gray-50 transition-colors"
                            @click="cancelAction"
                        >
                            <XCircle class="h-3.5 w-3.5" /> Batalkan
                        </button>
                        <button
                            class="flex-1 flex items-center justify-center gap-1 rounded-lg bg-violet-600 text-white px-3 py-1.5 text-xs font-medium hover:bg-violet-700 transition-colors"
                            @click="confirmAction"
                        >
                            <CheckCheck class="h-3.5 w-3.5" /> Konfirmasi
                        </button>
                    </div>
                </div>

                <!-- Input Footer -->
                <div class="border-t px-3 py-2 flex gap-2 items-end">
                    <textarea
                        v-model="inputText"
                        rows="1"
                        placeholder="Ketik pesan... (Enter kirim, Shift+Enter baris baru)"
                        class="flex-1 resize-none rounded-xl border bg-muted/50 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-violet-400 max-h-28 overflow-y-auto"
                        style="field-sizing: content; min-height: 38px;"
                        :disabled="isLoading"
                        @keydown="handleKeyDown"
                    />
                    <button
                        class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl
                               bg-violet-600 text-white hover:bg-violet-700 transition-colors disabled:opacity-50"
                        :disabled="isLoading || !inputText.trim()"
                        @click="handleSend"
                    >
                        <Loader2 v-if="isLoading" class="h-4 w-4 animate-spin" />
                        <Send v-else class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </Transition>
    </template>
</template>
