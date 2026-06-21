# Fitur: AI Chat

## Deskripsi

Widget AI chat yang bisa diakses dari admin panel. Mendukung multiple provider (OpenAI, Gemini, Anthropic/Claude). Ada fitur "tool use" untuk eksekusi aksi tertentu dari chat.

---

## Files

| Komponen | Path |
|----------|------|
| Controller | `app/Http/Controllers/AiChatController.php` |
| Controller (setting) | `app/Http/Controllers/Settings/ChatAiController.php` |
| Service | `app/Services/AiProviderService.php` |
| Service | `app/Services/AiToolsService.php` |
| Vue (setting) | `resources/js/pages/settings/ChatAi.vue` |

---

## Route

| Method | URL | Route Name | Middleware |
|--------|-----|-----------|-----------|
| POST | `/ai/chat` | `ai.chat` | [throttle:30,1] |
| POST | `/ai/chat/execute` | `ai.chat.execute` | [throttle:30,1] |

---

## Konfigurasi (StoreSetting)

| Key | Deskripsi |
|-----|-----------|
| `chat_ai_enabled` | Master switch |
| `chat_ai_provider` | `openai` \| `gemini` \| `anthropic` |
| `chat_ai_api_key` | API key provider |
| `chat_ai_model` | Nama model (misal: `gpt-4o`, `gemini-1.5-pro`, `claude-sonnet-4-6`) |
| `chat_ai_temperature` | Temperature 0.0–2.0 |
| `chat_ai_role_permissions` | Array role yang boleh akses (JSON) |

---

## AiProviderService

Service abstraksi untuk multiple provider:
- Mengirim pesan ke provider yang dikonfigurasi
- Handle format request/response yang berbeda per provider
- API key diambil dari `StoreSetting::get('chat_ai_api_key')`

---

## AiToolsService

Service untuk "tool use" / function calling:
- Admin bisa minta AI untuk menjalankan aksi (query data, dll)
- Aksi dieksekusi via `POST /ai/chat/execute`
- Throttle ketat: 30 req per menit

---

## Permission

Akses AI chat diatur via `chat_ai_role_permissions` — role yang ada dalam array ini yang bisa akses. Permission spesifik untuk edit setting: `chat-ai-setting` (superadmin only).
