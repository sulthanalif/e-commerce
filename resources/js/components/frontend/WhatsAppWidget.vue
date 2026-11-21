<script setup lang="ts">
import { useWhatsapp, type WhatsappContact } from '@/composables/useWhatsapp';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

const { waLink, waLinkFor, widgetTitle, widgetSubtitle, contacts, hasMulti } =
    useWhatsapp();

const isOpen = ref(false);
const cardRef = ref<HTMLElement | null>(null);
const triggerRef = ref<HTMLElement | null>(null);

const activeContacts = computed(() => contacts.value);

const toggleOpen = () => {
    isOpen.value = !isOpen.value;
};

const close = () => {
    isOpen.value = false;
};

const formatPhoneDisplay = (num: string): string => {
    if (!num) return '';
    const clean = num.replace(/\D/g, '');
    let local = clean;
    if (clean.startsWith('62')) {
        local = '0' + clean.slice(2);
    }
    if (local.length === 11) {
        return `${local.slice(0, 4)}-${local.slice(4, 7)}-${local.slice(7)}`;
    }
    if (local.length >= 12) {
        return `${local.slice(0, 4)}-${local.slice(4, 8)}-${local.slice(8)}`;
    }
    return local;
};

const handleDocumentClick = (e: MouseEvent) => {
    if (!isOpen.value) return;
    const target = e.target as Node | null;
    if (!target) return;

    if (cardRef.value && cardRef.value.contains(target)) return;
    if (triggerRef.value && triggerRef.value.contains(target)) return;

    close();
};

const handleKeyDown = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && isOpen.value) {
        close();
        triggerRef.value?.focus();
    }
};

onMounted(() => {
    document.addEventListener('click', handleDocumentClick);
    document.addEventListener('keydown', handleKeyDown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleDocumentClick);
    document.removeEventListener('keydown', handleKeyDown);
});
</script>

<template>
    <!-- Kasus 1: Kontak tunggal atau default -> langsung buka link WA -->
    <a
        v-if="!hasMulti"
        :href="waLink()"
        class="jp-wa-float"
        target="_blank"
        rel="noopener"
        aria-label="Chat via WhatsApp"
    >
        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
    </a>

    <!-- Kasus 2: Multi-kontak (2 atau lebih) -> Tombol buka modal/popup pilihan kontak -->
    <template v-else>
        <button
            ref="triggerRef"
            type="button"
            class="jp-wa-float"
            :class="{ 'is-active': isOpen }"
            :aria-expanded="isOpen"
            aria-haspopup="dialog"
            :aria-label="
                isOpen
                    ? 'Tutup daftar kontak WhatsApp'
                    : 'Pilih kontak WhatsApp Customer Care'
            "
            @click="toggleOpen"
        >
            <i
                :class="isOpen ? 'fa-solid fa-xmark' : 'fa-brands fa-whatsapp'"
                aria-hidden="true"
            ></i>
        </button>

        <!-- Popup Modal Melayang -->
        <Teleport to="body">
            <Transition name="jp-wa-pop">
                <div
                    v-if="isOpen"
                    ref="cardRef"
                    class="jp-wa-popup"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="widgetTitle"
                >
                    <!-- Header -->
                    <div class="jp-wa-popup-header">
                        <div class="jp-wa-popup-title-wrap">
                            <div class="jp-wa-popup-brand-row">
                                <span class="jp-wa-popup-icon-badge">
                                    <i
                                        class="fa-brands fa-whatsapp"
                                        aria-hidden="true"
                                    ></i>
                                </span>
                                <h3 class="jp-wa-popup-title">
                                    {{ widgetTitle }}
                                </h3>
                            </div>
                            <p class="jp-wa-popup-subtitle">
                                {{ widgetSubtitle }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="jp-wa-popup-close"
                            aria-label="Tutup jendela"
                            @click="close"
                        >
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </div>

                    <!-- Contact List -->
                    <div class="jp-wa-popup-body">
                        <div class="jp-wa-list">
                            <a
                                v-for="contact in activeContacts"
                                :key="contact.id"
                                :href="waLinkFor(contact.number)"
                                target="_blank"
                                rel="noopener"
                                class="jp-wa-item"
                                @click="close"
                            >
                                <div class="jp-wa-item-avatar">
                                    <i
                                        class="fa-brands fa-whatsapp"
                                        aria-hidden="true"
                                    ></i>
                                </div>
                                <div class="jp-wa-item-info">
                                    <div class="jp-wa-item-name-row">
                                        <span class="jp-wa-item-name">{{
                                            contact.name
                                        }}</span>
                                    </div>
                                    <p
                                        v-if="contact.role_desc"
                                        class="jp-wa-item-desc"
                                    >
                                        {{ contact.role_desc }}
                                    </p>
                                    <div class="jp-wa-item-meta">
                                        <span class="jp-wa-item-phone">
                                            {{
                                                formatPhoneDisplay(
                                                    contact.raw_number ||
                                                        contact.number,
                                                )
                                            }}
                                        </span>
                                        <span
                                            v-if="contact.hours"
                                            class="jp-wa-item-hours"
                                        >
                                            <i
                                                class="fa-regular fa-clock"
                                                aria-hidden="true"
                                            ></i>
                                            {{ contact.hours }}
                                        </span>
                                    </div>
                                </div>
                                <div
                                    class="jp-wa-item-action"
                                    aria-hidden="true"
                                >
                                    <span class="jp-wa-chat-badge">
                                        Chat
                                        <i
                                            class="fa-solid fa-chevron-right"
                                        ></i>
                                    </span>
                                </div>
                            </a>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="jp-wa-popup-footer">
                        <span class="jp-wa-status-dot"></span>
                        <span class="jp-wa-status-text">
                            Tim CS kami siap membantu Anda
                        </span>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </template>
</template>

<style scoped>
/* ── Popup Card Container ────────────────────────── */
.jp-wa-popup {
    position: fixed;
    right: var(--jp-space-6, 1.5rem);
    bottom: calc(var(--jp-space-6, 1.5rem) + 44px + 12px);
    width: 360px;
    max-width: calc(100vw - 2rem);
    background: #ffffff;
    border-radius: 1rem;
    box-shadow:
        0 12px 36px -4px rgba(0, 0, 0, 0.18),
        0 4px 12px -2px rgba(0, 0, 0, 0.08);
    overflow: hidden;
    z-index: 1050;
    display: flex;
    flex-direction: column;
    border: 1px solid rgba(229, 231, 235, 0.8);
}

/* ── Header ──────────────────────────────────────── */
.jp-wa-popup-header {
    background: linear-gradient(135deg, #075e54 0%, #128c7e 100%);
    padding: 1.125rem 1.25rem;
    color: #ffffff;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
}

.jp-wa-popup-title-wrap {
    flex: 1;
}

.jp-wa-popup-brand-row {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.jp-wa-popup-icon-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    font-size: 0.875rem;
}

.jp-wa-popup-title {
    font-size: 0.9375rem;
    font-weight: 700;
    line-height: 1.3;
    color: #ffffff;
    margin: 0;
}

.jp-wa-popup-subtitle {
    font-size: 0.75rem;
    color: rgba(255, 255, 255, 0.88);
    margin: 0.35rem 0 0;
    line-height: 1.4;
}

.jp-wa-popup-close {
    background: rgba(255, 255, 255, 0.15);
    border: none;
    color: #ffffff;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 0.75rem;
    transition:
        background-color 0.15s ease,
        transform 0.15s ease;
    flex-shrink: 0;
    margin-top: -0.125rem;
}

.jp-wa-popup-close:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: scale(1.05);
}

.jp-wa-popup-close:focus-visible {
    outline: 2px solid #ffffff;
    outline-offset: 2px;
}

/* ── Body & Contacts ─────────────────────────────── */
.jp-wa-popup-body {
    padding: 0.875rem;
    max-height: 380px;
    overflow-y: auto;
    background: #f8fafc;
}

.jp-wa-list {
    display: flex;
    flex-direction: column;
    gap: 0.625rem;
}

.jp-wa-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 0.875rem;
    background: #ffffff;
    border-radius: 0.75rem;
    border: 1px solid #e2e8f0;
    text-decoration: none;
    color: inherit;
    transition: all 0.18s ease;
    min-height: 56px;
}

.jp-wa-item:hover {
    border-color: #25d366;
    background: #f0fdf4;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(37, 211, 102, 0.12);
}

.jp-wa-item:focus-visible {
    outline: 2px solid #25d366;
    outline-offset: 2px;
}

.jp-wa-item-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background-color: #25d366;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    flex-shrink: 0;
    box-shadow: 0 2px 6px rgba(37, 211, 102, 0.3);
}

.jp-wa-item-info {
    flex: 1;
    min-width: 0;
}

.jp-wa-item-name-row {
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

.jp-wa-item-name {
    font-size: 0.8125rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.25;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.jp-wa-item-desc {
    font-size: 0.7188rem;
    color: #64748b;
    margin: 0.15rem 0 0;
    line-height: 1.35;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.jp-wa-item-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.4rem;
    margin-top: 0.35rem;
}

.jp-wa-item-phone {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.6875rem;
    font-weight: 600;
    color: #334155;
    background: #f1f5f9;
    padding: 0.1rem 0.35rem;
    border-radius: 0.25rem;
}

.jp-wa-item-hours {
    font-size: 0.6563rem;
    font-weight: 500;
    color: #047857;
    background: #ecfdf5;
    padding: 0.1rem 0.4rem;
    border-radius: 9999px;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
}

.jp-wa-item-action {
    flex-shrink: 0;
}

.jp-wa-chat-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.6875rem;
    font-weight: 700;
    color: #059669;
    background: #ecfdf5;
    padding: 0.25rem 0.5rem;
    border-radius: 0.375rem;
    border: 1px solid #a7f3d0;
    transition: all 0.15s ease;
}

.jp-wa-item:hover .jp-wa-chat-badge {
    background: #059669;
    color: #ffffff;
    border-color: #059669;
}

/* ── Footer ──────────────────────────────────────── */
.jp-wa-popup-footer {
    padding: 0.625rem 1rem;
    background: #ffffff;
    border-top: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.jp-wa-status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background-color: #10b981;
    display: inline-block;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
    animation: jp-wa-pulse 2s infinite;
}

.jp-wa-status-text {
    font-size: 0.6875rem;
    color: #64748b;
    font-weight: 500;
}

@keyframes jp-wa-pulse {
    0%,
    100% {
        opacity: 1;
        transform: scale(1);
    }
    50% {
        opacity: 0.6;
        transform: scale(1.15);
    }
}

/* ── Transition Animations ───────────────────────── */
.jp-wa-pop-enter-active,
.jp-wa-pop-leave-active {
    transition:
        opacity 0.22s cubic-bezier(0.16, 1, 0.3, 1),
        transform 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}

.jp-wa-pop-enter-from,
.jp-wa-pop-leave-to {
    opacity: 0;
    transform: translateY(12px) scale(0.96);
}

/* ── Responsive Mobile ────────────────────────────── */
@media (max-width: 480px) {
    .jp-wa-popup {
        right: 1rem;
        left: 1rem;
        width: auto;
        bottom: calc(var(--jp-space-6, 1.5rem) + 44px + 10px);
    }
}
</style>
