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
    feedback?: 'up' | 'down';
    feedbackId?: string;
    /** Produk yang dipilih lewat modal, ikut dikirim sebagai blok [Produk dipilih] */
    products?: PickedProduct[];
}

export interface PickedProduct {
    id: string;
    name: string;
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
    /** Langkah yang sedang dikerjakan server, misal "Mencari produk…" */
    const statusText = ref('');

    /**
     * POST chat sebagai stream SSE: event "status" untuk progres, "done" berisi jawaban akhir.
     * Pakai fetch karena axios tidak bisa membaca respons sebagian.
     */
    async function postChat(body: object): Promise<any> {
        const xsrf = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)?.[1];
        const res = await fetch(route('ai.chat'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'text/event-stream',
                'X-Requested-With': 'XMLHttpRequest',
                ...(xsrf ? { 'X-XSRF-TOKEN': decodeURIComponent(xsrf) } : {}),
            },
            body: JSON.stringify(body),
        });

        // Error sebelum stream dimulai (sesi habis, throttle, validasi) datang sebagai JSON biasa
        if (!res.ok || !res.body) {
            const err = await res.json().catch(() => ({}));
            throw new Error(
                res.status === 429
                    ? 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.'
                    : res.status === 419
                      ? 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.'
                      : (err.error ?? err.message ?? `HTTP ${res.status}`),
            );
        }

        const reader = res.body.pipeThrough(new TextDecoderStream()).getReader();
        let buffer = '';
        for (;;) {
            const { value, done } = await reader.read();
            if (done) break;
            buffer += value;
            let end;
            while ((end = buffer.indexOf('\n\n')) >= 0) {
                const chunk = buffer.slice(0, end);
                buffer = buffer.slice(end + 2);
                const event = /^event: (.*)$/m.exec(chunk)?.[1];
                const data = JSON.parse(/^data: (.*)$/m.exec(chunk)?.[1] ?? '{}');
                if (event === 'status') statusText.value = data.text;
                if (event === 'done') return data;
            }
        }
        throw new Error('Koneksi ke AI terputus sebelum jawaban selesai.');
    }

    // Server tetap memotong ke 12 pesan; dipotong di sini juga supaya request tidak membengkak
    function buildApiMessages(): { role: string; content: string }[] {
        return messages.value.slice(-12).map((m) => {
            let content = m.context
                ? `${m.content}\n\n[Data tool sebelumnya]\n${m.context}`
                : m.content;
            if (m.products?.length) {
                // banyak produk: cukup jumlahnya, ID dikirim terpisah lewat product_ids
                content +=
                    m.products.length > 10
                        ? `\n\n[Produk dipilih]\n${m.products.length} produk dari modal Pilih produk.`
                        : `\n\n[Produk dipilih]\n${m.products.map((p) => `- ${p.name} (ID: ${p.id})`).join('\n')}`;
            }
            return { role: m.role === 'assistant' ? 'model' : 'user', content };
        });
    }

    function uuid(): string {
        return Date.now().toString(36) + Math.random().toString(36).slice(2, 8);
    }

    function addMessage(
        role: 'user' | 'assistant',
        content: string,
        context?: string,
        products?: PickedProduct[],
    ) {
        const msg: ChatMessage = {
            id: uuid(),
            role,
            content,
            timestamp: new Date(),
            ...(context ? { context } : {}),
            ...(products?.length ? { products } : {}),
        };
        messages.value.push(msg);
        saveToSession(messages.value);
    }

    async function sendMessage(text: string, products?: PickedProduct[]) {
        if (!text.trim() || isLoading.value) return;

        addMessage('user', text, undefined, products);
        isLoading.value = true;
        pendingConfirmation.value = null;

        try {
            const data = await postChat({
                messages: buildApiMessages(),
                current_page: page.url,
                product_ids: products?.map((p) => p.id) ?? [],
            });

            if (data.error) {
                addMessage('assistant', `⚠️ ${data.error}`);
            } else if (data.type === 'confirm') {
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
            addMessage('assistant', `⚠️ ${e?.message || 'Gagal menghubungi AI.'}`);
        } finally {
            isLoading.value = false;
            statusText.value = '';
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

    /** 👍/👎 untuk satu jawaban AI; pertanyaannya = pesan user tepat sebelum jawaban itu. */
    async function rateMessage(msg: ChatMessage, rating: 'up' | 'down') {
        const i = messages.value.indexOf(msg);
        const question = messages.value
            .slice(0, i)
            .reverse()
            .find((m) => m.role === 'user')?.content;
        if (!question || msg.feedback === rating) return;

        const previous = msg.feedback;
        msg.feedback = rating; // langsung terlihat, dibatalkan kalau gagal tersimpan
        try {
            const { data } = await axios.post(route('ai.feedback'), {
                id: msg.feedbackId,
                rating,
                // dipotong sesuai batas server, biar bahan panjang yang di-paste tidak bikin gagal simpan
                question: question.slice(0, 4000),
                answer: msg.content.slice(0, 12000),
            });
            msg.feedbackId = data.id;
        } catch {
            msg.feedback = previous;
        }
        saveToSession(messages.value);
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
        statusText,
        pendingConfirmation,
        sendMessage,
        confirmAction,
        cancelAction,
        rateMessage,
        clearHistory,
        toggle,
    };
}
