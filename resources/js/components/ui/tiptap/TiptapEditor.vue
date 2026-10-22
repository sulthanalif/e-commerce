<script setup lang="ts">
import { watch, onBeforeUnmount, onMounted, ref, nextTick } from 'vue'
import { useEditor, EditorContent } from '@tiptap/vue-3'
import StarterKit from '@tiptap/starter-kit'
import TextAlign from '@tiptap/extension-text-align'
import Placeholder from '@tiptap/extension-placeholder'
import Image from '@tiptap/extension-image'
import Youtube from '@tiptap/extension-youtube'
import { TableKit } from '@tiptap/extension-table'
import axios from 'axios'

const props = defineProps<{
    modelValue: string
    placeholder?: string
    uploadUrl?: string
}>()

const emit = defineEmits<{
    'update:modelValue': [value: string]
}>()

const imageInput = ref<HTMLInputElement | null>(null)
const uploading = ref(false)

// ── Modal state ───────────────────────────────────────────────────────────────
type ModalMode = 'youtube' | 'imageUrl' | 'link' | null
const modal = ref<ModalMode>(null)
const modalInput = ref('')
const modalInputEl = ref<HTMLInputElement | null>(null)

const openModal = async (mode: ModalMode, prefill = '') => {
    modal.value = mode
    modalInput.value = prefill
    await nextTick()
    modalInputEl.value?.focus()
    modalInputEl.value?.select()
}

const closeModal = () => {
    modal.value = null
    modalInput.value = ''
    editor.value?.commands.focus()
}

const confirmModal = () => {
    const val = modalInput.value.trim()
    if (!editor.value) { closeModal(); return }

    if (modal.value === 'youtube' && val) {
        editor.value.chain().focus().setYoutubeVideo({ src: val }).run()
    } else if (modal.value === 'imageUrl' && val) {
        editor.value.chain().focus().setImage({ src: val }).run()
    } else if (modal.value === 'link') {
        if (val === '') {
            editor.value.chain().focus().extendMarkRange('link').unsetLink().run()
        } else {
            editor.value.chain().focus().extendMarkRange('link').setLink({ href: val }).run()
        }
    }
    closeModal()
}

const onModalKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Enter') confirmModal()
    if (e.key === 'Escape') closeModal()
}

// ── Editor ────────────────────────────────────────────────────────────────────
const editor = useEditor({
    content: props.modelValue,
    extensions: [
        StarterKit.configure({
            link: { openOnClick: false },
        }),
        TextAlign.configure({ types: ['heading', 'paragraph'] }),
        Placeholder.configure({ placeholder: props.placeholder ?? 'Tulis konten di sini...' }),
        Image.configure({
            inline: false,
            allowBase64: false,
            resize: { enabled: true, directions: ['bottom-left', 'bottom-right'], minWidth: 80, alwaysPreserveAspectRatio: true },
        }),
        Youtube.configure({ width: 640, height: 360, nocookie: true }),
        TableKit.configure({ table: { resizable: true } }),
    ],
    onUpdate({ editor }) {
        emit('update:modelValue', editor.getHTML())
    },
})

// Sync when modelValue changes externally
watch(() => props.modelValue, (val) => {
    if (editor.value && editor.value.getHTML() !== val) {
        editor.value.commands.setContent(val ?? '', false)
    }
})

// Ensure initial content is applied once editor is ready (timing gap between setup and onMounted)
watch(editor, (e) => {
    if (e && props.modelValue && e.getHTML() !== props.modelValue) {
        e.commands.setContent(props.modelValue, false)
    }
}, { once: true })

// Extra safety: re-apply content after all onMounted hooks have run
onMounted(() => {
    nextTick(() => {
        if (editor.value && props.modelValue && editor.value.getHTML() !== props.modelValue) {
            editor.value.commands.setContent(props.modelValue, false)
        }
    })
})

onBeforeUnmount(() => editor.value?.destroy())

// ── Toolbar actions ───────────────────────────────────────────────────────────
const setLink = () => {
    if (!editor.value) return
    const prev = editor.value.getAttributes('link').href ?? ''
    openModal('link', prev)
}

// ── Table actions ───────────────────────────────────────────────────────────
const insertTable = () => {
    editor.value?.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run()
}

const triggerImageUpload = () => imageInput.value?.click()

const handleImageFile = async (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0]
    if (!file || !editor.value) return

    const url = props.uploadUrl
    if (!url) return

    uploading.value = true
    try {
        const formData = new FormData()
        formData.append('image', file)
        const res = await axios.post(url, formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        })
        editor.value.chain().focus().setImage({ src: res.data.url }).run()
    } catch {
        alert('Upload gambar gagal. Coba lagi.')
    } finally {
        uploading.value = false
        ;(e.target as HTMLInputElement).value = ''
    }
}
</script>

<template>
    <div class="tiptap-wrap">
        <!-- Toolbar -->
        <div v-if="editor" class="tiptap-toolbar">
            <button type="button" title="Bold" :class="{ active: editor.isActive('bold') }"
                @click="editor.chain().focus().toggleBold().run()"><b>B</b></button>
            <button type="button" title="Italic" :class="{ active: editor.isActive('italic') }"
                @click="editor.chain().focus().toggleItalic().run()"><i>I</i></button>
            <button type="button" title="Underline" :class="{ active: editor.isActive('underline') }"
                @click="editor.chain().focus().toggleUnderline().run()"><u>U</u></button>
            <span class="tiptap-divider"></span>

            <button type="button" title="Heading 2" :class="{ active: editor.isActive('heading', { level: 2 }) }"
                @click="editor.chain().focus().toggleHeading({ level: 2 }).run()">H2</button>
            <button type="button" title="Heading 3" :class="{ active: editor.isActive('heading', { level: 3 }) }"
                @click="editor.chain().focus().toggleHeading({ level: 3 }).run()">H3</button>
            <span class="tiptap-divider"></span>

            <button type="button" title="Bullet List" :class="{ active: editor.isActive('bulletList') }"
                @click="editor.chain().focus().toggleBulletList().run()">&#8226;&#8212;</button>
            <button type="button" title="Ordered List" :class="{ active: editor.isActive('orderedList') }"
                @click="editor.chain().focus().toggleOrderedList().run()">1&#8212;</button>
            <button type="button" title="Blockquote" :class="{ active: editor.isActive('blockquote') }"
                @click="editor.chain().focus().toggleBlockquote().run()">&#10077;</button>
            <span class="tiptap-divider"></span>

            <button type="button" title="Align Left" :class="{ active: editor.isActive({ textAlign: 'left' }) }"
                @click="editor.chain().focus().setTextAlign('left').run()">&#8676;</button>
            <button type="button" title="Align Center" :class="{ active: editor.isActive({ textAlign: 'center' }) }"
                @click="editor.chain().focus().setTextAlign('center').run()">&#8596;</button>
            <button type="button" title="Align Right" :class="{ active: editor.isActive({ textAlign: 'right' }) }"
                @click="editor.chain().focus().setTextAlign('right').run()">&#8677;</button>
            <span class="tiptap-divider"></span>

            <button type="button" title="Link" :class="{ active: editor.isActive('link') }" @click="setLink">
                &#128279;
            </button>
            <button type="button" title="Horizontal Rule"
                @click="editor.chain().focus().setHorizontalRule().run()">&#8212;</button>
            <span class="tiptap-divider"></span>

            <!-- Media buttons -->
            <button v-if="uploadUrl" type="button" title="Upload Gambar" :disabled="uploading" @click="triggerImageUpload"
                class="media-btn" :class="{ loading: uploading }">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2.2">
                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <path d="M21 15l-5-5L5 21"/>
                </svg>
                <span>{{ uploading ? 'Uploading...' : 'Gambar' }}</span>
            </button>
            <button type="button" title="Insert gambar via URL" @click="openModal('imageUrl')" class="media-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2.2">
                    <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                    <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                </svg>
                <span>URL Gambar</span>
            </button>
            <button type="button" title="Embed YouTube" @click="openModal('youtube')" class="media-btn youtube-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                </svg>
                <span>YouTube</span>
            </button>
            <button type="button" title="Insert Tabel (3×3)" @click="insertTable" class="media-btn table-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="18" height="18" rx="1"/>
                    <path d="M3 9h18M3 15h18M9 3v18M15 3v18"/>
                </svg>
                <span>Tabel</span>
            </button>
            <span class="tiptap-divider"></span>

            <!-- Table contextual controls — only when inside a table -->
            <template v-if="editor.isActive('table')">
                <button type="button" title="Tambah kolom" @click="editor.chain().focus().addColumnAfter().run()" class="tbl-ctrl">+Kol</button>
                <button type="button" title="Hapus kolom" @click="editor.chain().focus().deleteColumn().run()" class="tbl-ctrl">−Kol</button>
                <button type="button" title="Tambah baris" @click="editor.chain().focus().addRowAfter().run()" class="tbl-ctrl">+Baris</button>
                <button type="button" title="Hapus baris" @click="editor.chain().focus().deleteRow().run()" class="tbl-ctrl">−Baris</button>
                <button type="button" title="Toggle header" @click="editor.chain().focus().toggleHeaderRow().run()" class="tbl-ctrl">Header</button>
                <button type="button" title="Hapus tabel" @click="editor.chain().focus().deleteTable().run()" class="tbl-ctrl tbl-del">Hapus Tabel</button>
                <span class="tiptap-divider"></span>
            </template>

            <button type="button" title="Undo" :disabled="!editor.can().undo()"
                @click="editor.chain().focus().undo().run()">&#8630;</button>
            <button type="button" title="Redo" :disabled="!editor.can().redo()"
                @click="editor.chain().focus().redo().run()">&#8631;</button>
        </div>

        <input ref="imageInput" type="file" accept="image/jpeg,image/png,image/webp,image/gif"
            style="display:none" @change="handleImageFile" />

        <EditorContent :editor="editor" class="tiptap-content" />

        <!-- ── Custom Modal ─────────────────────────────────────────────────── -->
        <Teleport to="body">
            <Transition name="modal-fade">
                <div v-if="modal" class="tt-backdrop" @click.self="closeModal" @keydown.esc="closeModal">
                    <div class="tt-dialog" role="dialog" :aria-label="modal === 'youtube' ? 'Embed YouTube' : modal === 'imageUrl' ? 'Insert Gambar' : 'Insert Link'">

                        <!-- Header -->
                        <div class="tt-dialog-header">
                            <div class="tt-dialog-icon" :class="modal === 'youtube' ? 'icon-yt' : 'icon-img'">
                                <!-- YouTube icon -->
                                <svg v-if="modal === 'youtube'" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                                </svg>
                                <!-- Image link icon -->
                                <svg v-else-if="modal === 'imageUrl'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/>
                                </svg>
                                <!-- Link icon -->
                                <svg v-else fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                                </svg>
                            </div>
                            <div>
                                <p class="tt-dialog-title">
                                    {{ modal === 'youtube' ? 'Embed Video YouTube' : modal === 'imageUrl' ? 'Insert Gambar via URL' : 'Insert Link' }}
                                </p>
                                <p class="tt-dialog-subtitle">
                                    {{ modal === 'youtube'
                                        ? 'Paste URL video YouTube — format watch, youtu.be, atau shorts'
                                        : modal === 'imageUrl'
                                        ? 'Masukkan URL gambar yang ingin disisipkan'
                                        : 'Masukkan URL tujuan link. Kosongkan untuk hapus link.' }}
                                </p>
                            </div>
                            <button type="button" class="tt-close" @click="closeModal" aria-label="Tutup">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="tt-dialog-body">
                            <input
                                ref="modalInputEl"
                                v-model="modalInput"
                                type="url"
                                class="tt-input"
                                :placeholder="modal === 'youtube'
                                    ? 'https://www.youtube.com/watch?v=...'
                                    : modal === 'imageUrl'
                                    ? 'https://example.com/gambar.jpg'
                                    : 'https://...'"
                                @keydown="onModalKeydown"
                            />

                            <!-- YouTube preview hint -->
                            <p v-if="modal === 'youtube'" class="tt-hint">
                                <span class="tt-hint-label">Format yang didukung:</span>
                                youtube.com/watch?v=… &nbsp;·&nbsp; youtu.be/… &nbsp;·&nbsp; youtube.com/shorts/…
                            </p>
                        </div>

                        <!-- Footer -->
                        <div class="tt-dialog-footer">
                            <button type="button" class="tt-btn-cancel" @click="closeModal">Batal</button>
                            <button type="button" class="tt-btn-confirm" :class="modal === 'youtube' ? 'btn-yt' : 'btn-blue'"
                                @click="confirmModal" :disabled="modal !== 'link' && !modalInput.trim()">
                                <svg v-if="modal === 'youtube'" viewBox="0 0 24 24" fill="currentColor" width="14" height="14">
                                    <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                                </svg>
                                {{ modal === 'youtube' ? 'Embed Video' : modal === 'imageUrl' ? 'Insert Gambar' : 'Simpan Link' }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<style scoped>
.tiptap-wrap {
    border: 1.5px solid #d1d5db;
    border-radius: 8px;
    overflow: hidden;
    background: #fff;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.tiptap-wrap:focus-within {
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
}
.tiptap-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 2px;
    padding: 6px 10px;
    border-bottom: 1.5px solid #d1d5db;
    background: #f9fafb;
}
.tiptap-toolbar button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 28px;
    height: 28px;
    padding: 0 6px;
    border: 1px solid transparent;
    border-radius: 4px;
    background: transparent;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    color: #374151;
    transition: background 0.1s, border-color 0.1s;
}
.tiptap-toolbar button:hover { background: #e5e7eb; border-color: #d1d5db; }
.tiptap-toolbar button.active { background: #4f46e5; color: #fff; border-color: #4f46e5; }
.tiptap-toolbar button:disabled { opacity: 0.4; cursor: not-allowed; }

.media-btn {
    gap: 4px !important;
    padding: 0 8px !important;
    font-size: 11px !important;
    background: #f0fdf4 !important;
    border-color: #bbf7d0 !important;
    color: #166534 !important;
}
.media-btn:hover { background: #dcfce7 !important; border-color: #86efac !important; }
.media-btn.loading { opacity: 0.6; }
.youtube-btn {
    background: #fff1f2 !important;
    border-color: #fecdd3 !important;
    color: #be123c !important;
}
.youtube-btn:hover { background: #ffe4e6 !important; border-color: #fda4af !important; }
.table-btn {
    background: #eff6ff !important;
    border-color: #bfdbfe !important;
    color: #1d4ed8 !important;
}
.table-btn:hover { background: #dbeafe !important; border-color: #93c5fd !important; }

.tbl-ctrl {
    font-size: 10px !important;
    padding: 0 7px !important;
    background: #f1f5f9 !important;
    border-color: #cbd5e1 !important;
    color: #334155 !important;
}
.tbl-ctrl:hover { background: #e2e8f0 !important; }
.tbl-del { background: #fef2f2 !important; border-color: #fecaca !important; color: #dc2626 !important; }
.tbl-del:hover { background: #fee2e2 !important; }

.tiptap-divider { width: 1px; height: 20px; background: #d1d5db; margin: 0 4px; }

.tiptap-content {
    min-height: 220px;
    padding: 14px 16px;
    font-size: 14px;
    line-height: 1.7;
    background: #fff;
    cursor: text;
}

/* ── Modal ── */
.tt-backdrop {
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(0, 0, 0, 0.45);
    backdrop-filter: blur(3px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}
.tt-dialog {
    background: #fff;
    border-radius: 16px;
    width: 100%;
    max-width: 480px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.2), 0 4px 16px rgba(0,0,0,0.1);
    overflow: hidden;
}
.tt-dialog-header {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 20px 20px 16px;
    border-bottom: 1px solid #f1f5f9;
}
.tt-dialog-icon {
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.tt-dialog-icon svg { width: 20px; height: 20px; }
.icon-yt { background: #fff1f2; color: #dc2626; }
.icon-img { background: #eff6ff; color: #2563eb; }
.tt-dialog-title {
    font-size: 15px;
    font-weight: 700;
    color: #111827;
    margin: 0 0 2px;
}
.tt-dialog-subtitle {
    font-size: 12px;
    color: #6b7280;
    margin: 0;
    line-height: 1.4;
}
.tt-close {
    margin-left: auto;
    flex-shrink: 0;
    width: 28px;
    height: 28px;
    border: none;
    background: #f3f4f6;
    border-radius: 6px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6b7280;
    transition: background 0.1s, color 0.1s;
}
.tt-close:hover { background: #e5e7eb; color: #374151; }
.tt-close svg { width: 14px; height: 14px; }

.tt-dialog-body { padding: 16px 20px; }
.tt-input {
    width: 100%;
    height: 42px;
    border: 1.5px solid #d1d5db;
    border-radius: 8px;
    padding: 0 12px;
    font-size: 13px;
    color: #111827;
    outline: none;
    transition: border-color 0.15s, box-shadow 0.15s;
    box-sizing: border-box;
}
.tt-input:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.12); }
.tt-hint {
    margin: 8px 0 0;
    font-size: 11px;
    color: #9ca3af;
    line-height: 1.5;
}
.tt-hint-label { font-weight: 600; color: #6b7280; }

.tt-dialog-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding: 14px 20px 18px;
    border-top: 1px solid #f1f5f9;
}
.tt-btn-cancel {
    height: 36px;
    padding: 0 16px;
    border: 1.5px solid #e5e7eb;
    border-radius: 8px;
    background: #fff;
    font-size: 13px;
    font-weight: 600;
    color: #6b7280;
    cursor: pointer;
    transition: background 0.1s, border-color 0.1s;
}
.tt-btn-cancel:hover { background: #f9fafb; border-color: #d1d5db; }
.tt-btn-confirm {
    height: 36px;
    padding: 0 18px;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    color: #fff;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: opacity 0.1s, transform 0.1s;
}
.tt-btn-confirm:disabled { opacity: 0.45; cursor: not-allowed; }
.tt-btn-confirm:not(:disabled):hover { opacity: 0.9; transform: translateY(-1px); }
.btn-yt { background: #dc2626; }
.btn-blue { background: #2563eb; }

/* Transition */
.modal-fade-enter-active, .modal-fade-leave-active { transition: opacity 0.18s ease; }
.modal-fade-enter-active .tt-dialog, .modal-fade-leave-active .tt-dialog { transition: transform 0.18s ease, opacity 0.18s ease; }
.modal-fade-enter-from, .modal-fade-leave-to { opacity: 0; }
.modal-fade-enter-from .tt-dialog, .modal-fade-leave-to .tt-dialog { transform: scale(0.95) translateY(8px); opacity: 0; }

/* ProseMirror content styles */
:deep(.ProseMirror) { outline: none; min-height: 200px; }
:deep(.ProseMirror img) { max-width: 100%; height: auto; border-radius: 4px; }
:deep([data-resize-container][data-node='image']) { margin: 0.5rem 0; }
:deep([data-resize-handle]) {
    width: 14px; height: 14px; margin: -7px; border-radius: 50%;
    background: #2563eb; border: 2px solid #fff; box-shadow: 0 0 0 1px #2563eb;
    opacity: 0; transition: opacity 0.15s;
}
:deep([data-resize-handle='bottom-right']) { cursor: nwse-resize; }
:deep([data-resize-handle='bottom-left']) { cursor: nesw-resize; }
:deep([data-resize-wrapper]:hover [data-resize-handle]),
:deep(.ProseMirror-selectednode [data-resize-handle]),
:deep([data-resize-state='true'] [data-resize-handle]) { opacity: 1; }
@media (hover: none) { :deep([data-resize-handle]) { opacity: 1; width: 20px; height: 20px; margin: -10px; } }
:deep(.ProseMirror p.is-editor-empty:first-child::before) {
    content: attr(data-placeholder);
    color: #9ca3af;
    pointer-events: none;
    float: left;
    height: 0;
}
:deep(.ProseMirror h2) { font-size: 1.25rem; font-weight: 700; margin: 1rem 0 0.5rem; color: #111827; }
:deep(.ProseMirror h3) { font-size: 1.1rem; font-weight: 600; margin: 0.75rem 0 0.4rem; color: #111827; }
:deep(.ProseMirror p) { margin: 0.25rem 0; color: #374151; }
:deep(.ProseMirror ul) { list-style: disc; padding-left: 1.5rem; margin: 0.5rem 0; }
:deep(.ProseMirror ol) { list-style: decimal; padding-left: 1.5rem; margin: 0.5rem 0; }
:deep(.ProseMirror blockquote) {
    border-left: 3px solid #d1d5db;
    padding-left: 1rem;
    color: #6b7280;
    margin: 0.75rem 0;
    font-style: italic;
}
:deep(.ProseMirror hr) { border: none; border-top: 1px solid #e5e7eb; margin: 1rem 0; }
:deep(.ProseMirror a) { color: #4f46e5; text-decoration: underline; }
:deep(.ProseMirror strong) { font-weight: 700; }
:deep(.ProseMirror em) { font-style: italic; }
:deep(.ProseMirror u) { text-decoration: underline; }
:deep(.ProseMirror img) {
    max-width: 100%;
    height: auto;
    border-radius: 6px;
    margin: 0.5rem 0;
    display: block;
}
:deep(.ProseMirror iframe) {
    width: 100%;
    max-width: 640px;
    aspect-ratio: 16/9;
    border-radius: 6px;
    margin: 0.75rem 0;
    display: block;
}

/* Table styles */
:deep(.ProseMirror table) {
    border-collapse: collapse;
    margin: 0.75rem 0;
    width: 100%;
    table-layout: fixed;
    overflow: hidden;
}
:deep(.ProseMirror td),
:deep(.ProseMirror th) {
    border: 1px solid #cbd5e1;
    padding: 6px 10px;
    vertical-align: top;
    box-sizing: border-box;
    position: relative;
    min-width: 60px;
}
:deep(.ProseMirror th) {
    background: #f1f5f9;
    font-weight: 700;
    text-align: left;
    color: #0f172a;
}
:deep(.ProseMirror .selectedCell::after) {
    content: '';
    position: absolute;
    inset: 0;
    background: rgba(99, 102, 241, 0.15);
    pointer-events: none;
}
:deep(.ProseMirror .column-resize-handle) {
    position: absolute;
    right: -2px;
    top: 0;
    bottom: 0;
    width: 4px;
    background: #6366f1;
    cursor: col-resize;
}
</style>
