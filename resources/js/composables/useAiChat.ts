import { ref, computed } from 'vue';
import axios from 'axios';
import { usePage } from '@inertiajs/vue3';

export interface ChatMessage {
    id: string;
    role: 'user' | 'assistant';
    content: string;
    timestamp: Date;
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
        return parsed.map(m => ({ ...m, timestamp: new Date(m.timestamp) }));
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

    const isOpen  = ref(false);
    const messages = ref<ChatMessage[]>(loadFromSession());
    const isLoading = ref(false);
    const pendingConfirmation = ref<PendingConfirmation | null>(null);

    function buildApiMessages(): { role: string; content: string }[] {
        return messages.value.map(m => ({
            role:    m.role === 'assistant' ? 'model' : 'user',
            content: m.content,
        }));
    }

    function addMessage(role: 'user' | 'assistant', content: string) {
        const msg: ChatMessage = {
            id:        crypto.randomUUID(),
            role,
            content,
            timestamp: new Date(),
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
                messages:     buildApiMessages(),
                current_page: page.url,
            });

            if (data.type === 'confirm') {
                pendingConfirmation.value = {
                    message:  data.confirmation_message,
                    toolName: data.pending_tool,
                    toolArgs: data.pending_args,
                };
                // Tampilkan pesan AI yang meminta konfirmasi
                addMessage('assistant', data.confirmation_message);
            } else {
                addMessage('assistant', data.text ?? 'Maaf, tidak ada respons.');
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
            addMessage('assistant', `⚠️ ${e.response?.data?.error ?? 'Gagal menjalankan aksi.'}`);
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
