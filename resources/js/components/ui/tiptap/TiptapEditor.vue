<script setup lang="ts">
import { watch, onBeforeUnmount } from 'vue'
import { useEditor, EditorContent } from '@tiptap/vue-3'
import StarterKit from '@tiptap/starter-kit'
import Underline from '@tiptap/extension-underline'
import TextAlign from '@tiptap/extension-text-align'
import Link from '@tiptap/extension-link'
import Placeholder from '@tiptap/extension-placeholder'

const props = defineProps<{
    modelValue: string
    placeholder?: string
}>()

const emit = defineEmits<{
    'update:modelValue': [value: string]
}>()

const editor = useEditor({
    content: props.modelValue,
    extensions: [
        StarterKit,
        Underline,
        TextAlign.configure({ types: ['heading', 'paragraph'] }),
        Link.configure({ openOnClick: false }),
        Placeholder.configure({ placeholder: props.placeholder ?? 'Tulis deskripsi produk di sini...' }),
    ],
    onUpdate({ editor }) {
        emit('update:modelValue', editor.getHTML())
    },
})

watch(() => props.modelValue, (val) => {
    if (editor.value && editor.value.getHTML() !== val) {
        editor.value.commands.setContent(val, false)
    }
})

onBeforeUnmount(() => editor.value?.destroy())

const setLink = () => {
    if (!editor.value) return
    const prev = editor.value.getAttributes('link').href ?? ''
    const url = window.prompt('URL link:', prev)
    if (url === null) return
    if (url === '') {
        editor.value.chain().focus().extendMarkRange('link').unsetLink().run()
    } else {
        editor.value.chain().focus().extendMarkRange('link').setLink({ href: url }).run()
    }
}
</script>

<template>
    <div class="tiptap-wrap">
        <!-- Toolbar -->
        <div v-if="editor" class="tiptap-toolbar">
            <button type="button" title="Bold"
                :class="{ active: editor.isActive('bold') }"
                @click="editor.chain().focus().toggleBold().run()">
                <b>B</b>
            </button>
            <button type="button" title="Italic"
                :class="{ active: editor.isActive('italic') }"
                @click="editor.chain().focus().toggleItalic().run()">
                <i>I</i>
            </button>
            <button type="button" title="Underline"
                :class="{ active: editor.isActive('underline') }"
                @click="editor.chain().focus().toggleUnderline().run()">
                <u>U</u>
            </button>
            <span class="tiptap-divider"></span>
            <button type="button" title="Heading 2"
                :class="{ active: editor.isActive('heading', { level: 2 }) }"
                @click="editor.chain().focus().toggleHeading({ level: 2 }).run()">
                H2
            </button>
            <button type="button" title="Heading 3"
                :class="{ active: editor.isActive('heading', { level: 3 }) }"
                @click="editor.chain().focus().toggleHeading({ level: 3 }).run()">
                H3
            </button>
            <span class="tiptap-divider"></span>
            <button type="button" title="Bullet List"
                :class="{ active: editor.isActive('bulletList') }"
                @click="editor.chain().focus().toggleBulletList().run()">
                &#8226;&#8212;
            </button>
            <button type="button" title="Ordered List"
                :class="{ active: editor.isActive('orderedList') }"
                @click="editor.chain().focus().toggleOrderedList().run()">
                1&#8212;
            </button>
            <button type="button" title="Blockquote"
                :class="{ active: editor.isActive('blockquote') }"
                @click="editor.chain().focus().toggleBlockquote().run()">
                &#10077;
            </button>
            <span class="tiptap-divider"></span>
            <button type="button" title="Align Left"
                :class="{ active: editor.isActive({ textAlign: 'left' }) }"
                @click="editor.chain().focus().setTextAlign('left').run()">
                &#8676;
            </button>
            <button type="button" title="Align Center"
                :class="{ active: editor.isActive({ textAlign: 'center' }) }"
                @click="editor.chain().focus().setTextAlign('center').run()">
                &#8596;
            </button>
            <button type="button" title="Align Right"
                :class="{ active: editor.isActive({ textAlign: 'right' }) }"
                @click="editor.chain().focus().setTextAlign('right').run()">
                &#8677;
            </button>
            <span class="tiptap-divider"></span>
            <button type="button" title="Link"
                :class="{ active: editor.isActive('link') }"
                @click="setLink">
                &#128279;
            </button>
            <button type="button" title="Horizontal Rule"
                @click="editor.chain().focus().setHorizontalRule().run()">
                &#8212;
            </button>
            <span class="tiptap-divider"></span>
            <button type="button" title="Undo"
                :disabled="!editor.can().undo()"
                @click="editor.chain().focus().undo().run()">
                &#8630;
            </button>
            <button type="button" title="Redo"
                :disabled="!editor.can().redo()"
                @click="editor.chain().focus().redo().run()">
                &#8631;
            </button>
        </div>

        <EditorContent :editor="editor" class="tiptap-content" />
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

.tiptap-toolbar button:hover {
    background: #e5e7eb;
    border-color: #d1d5db;
}

.tiptap-toolbar button.active {
    background: #4f46e5;
    color: #fff;
    border-color: #4f46e5;
}

.tiptap-toolbar button:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.tiptap-divider {
    width: 1px;
    height: 20px;
    background: #d1d5db;
    margin: 0 4px;
}

.tiptap-content {
    min-height: 220px;
    padding: 14px 16px;
    font-size: 14px;
    line-height: 1.7;
    background: #fff;
    cursor: text;
}

/* Tiptap ProseMirror styles */
:deep(.ProseMirror) {
    outline: none;
    min-height: 200px;
}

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
:deep(.ProseMirror hr) {
    border: none;
    border-top: 1px solid #e5e7eb;
    margin: 1rem 0;
}
:deep(.ProseMirror a) { color: #4f46e5; text-decoration: underline; }
:deep(.ProseMirror strong) { font-weight: 700; }
:deep(.ProseMirror em) { font-style: italic; }
:deep(.ProseMirror u) { text-decoration: underline; }
</style>
