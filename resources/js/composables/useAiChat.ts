import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { ref } from 'vue';

export interface ChatMessage {
    id: string;
    role: 'user' | 'assistant';
    content: string;
    timestamp: Date;
    /** Ringkasan hasil tool dari server; tidak ditampilkan, dikirim lagi supaya AI ingat ID/nama */
    context?: string;
}

export interface PendingConfirmation {
    message: string;
    toolName: string;
    toolArgs: Record<string, unknown>;
}

const SESSION_KEY = 'ai_chat_history';

function loadFromSession(): ChatMessage[] {
    try {
        const raw = sessionStorage.getItem(SESSION_KEY);
        if (!raw) return [];
        const parsed = JSON.parse(raw) as ChatMessage[];
        return parsed.map((m) => ({ ...m, timestamp: new Date(m.timestamp) }));
    } catch {
        return [];
    }
}

function saveToSession(messages: ChatMessage[]) {
    try {
        sessionStorage.setItem(SESSION_KEY, JSON.stringify(messages));
    } catch {}
}

export function useAiChat() {
    const page = usePage();

    const isOpen = ref(false);
    const messages = ref<ChatMessage[]>(loadFromSession());
    const isLoading = ref(false);
    const pendingConfirmation = ref<PendingConfirmation | null>(null);

    // Server tetap memotong ke 12 pesan; dipotong di sini juga supaya request tidak membengkak
    function buildApiMessages(): { role: string; content: string }[] {
        return messages.value.slice(-12).map((m) => ({
            role: m.role === 'assistant' ? 'model' : 'user',
            content: m.context
                ? `${m.content}\n\n[Data tool sebelumnya]\n${m.context}`
                : m.content,
        }));
    }

    function uuid(): string {
        return Date.now().toString(36) + Math.random().toString(36).slice(2, 8);
    }

    function addMessage(
        role: 'user' | 'assistant',
        content: string,
        context?: string,
    ) {
        const msg: ChatMessage = {
            id: uuid(),
            role,
            content,
            timestamp: new Date(),
            ...(context ? { context } : {}),
        };
        messages.value.push(msg);
        saveToSession(messages.value);
    }

    async function sendMessage(text: string) {
        if (!text.trim() || isLoading.value) return;

        addMessage('user', text);
        isLoading.value = true;
        pendingConfirmation.value = null;

        try {
            const { data } = await axios.post(route('ai.chat'), {
                messages: buildApiMessages(),
                current_page: page.url,
            });

            if (data.type === 'confirm') {
                pendingConfirmation.value = {
                    message: data.confirmation_message,
                    toolName: data.pending_tool,
                    toolArgs: data.pending_args,
                };
                // Tampilkan pesan AI yang meminta konfirmasi
                addMessage(
                    'assistant',
                    data.confirmation_message,
                    data.context,
                );
            } else if (data.type === 'redirect') {
                localStorage.setItem(
                    'blog_prefill',
                    JSON.stringify(data.field_values),
                );
                if (data.text) {
                    addMessage('assistant', data.text);
                    setTimeout(() => {
                        isOpen.value = false;
                        router.visit(data.redirect);
                    }, 1500); // Tunggu 1.5 detik biar admin sempat baca "Oke aku buatkan drafnya"
                } else {
                    isOpen.value = false;
                    router.visit(data.redirect);
                }
                return;
            } else {
                addMessage(
                    'assistant',
                    data.text ?? 'Maaf, tidak ada respons.',
                    data.context,
                );
            }
        } catch (e: any) {
            const errMsg = e.response?.data?.error ?? 'Gagal menghubungi AI.';
            addMessage('assistant', `⚠️ ${errMsg}`);
        } finally {
            isLoading.value = false;
        }
    }

    async function confirmAction() {
        if (!pendingConfirmation.value || isLoading.value) return;

        isLoading.value = true;
        const { toolName, toolArgs } = pendingConfirmation.value;
        pendingConfirmation.value = null;

        try {
            const { data } = await axios.post(route('ai.chat.execute'), {
                tool_name: toolName,
                tool_args: toolArgs,
            });

            addMessage('assistant', data.text ?? 'Aksi berhasil dijalankan.');
        } catch (e: any) {
            addMessage(
                'assistant',
                `⚠️ ${e.response?.data?.error ?? 'Gagal menjalankan aksi.'}`,
            );
        } finally {
            isLoading.value = false;
        }
    }

    function cancelAction() {
        pendingConfirmation.value = null;
        addMessage('assistant', 'Aksi dibatalkan.');
    }

    function clearHistory() {
        messages.value = [];
        pendingConfirmation.value = null;
        sessionStorage.removeItem(SESSION_KEY);
    }

    function toggle() {
        isOpen.value = !isOpen.value;
    }

    return {
        isOpen,
        messages,
        isLoading,
        pendingConfirmation,
        sendMessage,
        confirmAction,
        cancelAction,
        clearHistory,
        toggle,
    };
}
