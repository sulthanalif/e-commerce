<script setup lang="ts">
import { consentBannerOpen, setConsent } from '@/lib/analytics';
</script>

<template>
    <section v-if="consentBannerOpen" class="jp-consent" aria-label="Izin cookie">
        <p class="jp-consent-text">
            Boleh kami catat halaman yang kamu buka? Datanya diolah lewat Google
            Analytics untuk memperbaiki artikel dan halaman produk.
            <a href="/kebijakan/kebijakan-privasi">Baca Kebijakan Privasi</a>
        </p>
        <div class="jp-consent-actions">
            <button type="button" @click="setConsent(false)">Tolak</button>
            <button type="button" @click="setConsent(true)">Terima</button>
        </div>
    </section>
</template>

<style scoped>
.jp-consent {
    position: fixed;
    left: var(--jp-space-6, 1.5rem);
    bottom: var(--jp-space-6, 1.5rem);
    /* Di bawah offcanvas (1045) supaya drawer login dan keranjang tidak tertutup. */
    z-index: 1040;
    width: min(400px, calc(100vw - 7rem));
    padding: var(--jp-space-5, 1.25rem);
    background: var(--jp-white, #fff);
    border: 1px solid var(--jp-gray-300, #cbd5e1);
    border-radius: var(--jp-radius-lg, 0.75rem);
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.14);
}
.jp-consent-text {
    margin: 0 0 var(--jp-space-4, 1rem);
    font-size: 0.875rem;
    line-height: 1.5;
    color: var(--jp-gray-700, #334155);
}
.jp-consent-text a {
    color: var(--jp-primary, #1e3a8a);
    text-decoration: underline;
}
.jp-consent-actions {
    display: flex;
    gap: var(--jp-space-3, 0.75rem);
}
/* Kedua tombol sengaja setara supaya pilihannya tidak diarahkan. */
.jp-consent-actions button {
    flex: 1;
    min-height: 44px;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--jp-primary, #1e3a8a);
    background: var(--jp-white, #fff);
    border: 1px solid var(--jp-primary, #1e3a8a);
    border-radius: var(--jp-radius-md, 0.5rem);
    cursor: pointer;
}
.jp-consent-actions button:hover {
    background: var(--jp-primary-subtle, #eff3ff);
}
.jp-consent :is(a, button):focus-visible {
    outline: 2px solid var(--jp-primary, #1e3a8a);
    outline-offset: 2px;
}
@media (max-width: 575px) {
    .jp-consent {
        left: 0;
        right: 0;
        bottom: 0;
        width: auto;
        padding: var(--jp-space-4, 1rem);
        padding-bottom: calc(var(--jp-space-4, 1rem) + env(safe-area-inset-bottom, 0px));
        border-width: 1px 0 0;
        border-radius: 0;
    }
}
</style>
