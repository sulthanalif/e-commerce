<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Services\AiProviderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class ChatAiController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:chat-ai-setting'),
        ];
    }

    public function index(): Response
    {
        $raw = StoreSetting::allAsArray();

        $defaultRolePerms = [
            'superadmin' => ['enabled' => true,  'can_read' => true,  'can_create' => true,  'can_edit' => true,  'can_delete' => true,  'can_analyze' => true],
            'admin'      => ['enabled' => true,  'can_read' => true,  'can_create' => false, 'can_edit' => false, 'can_delete' => false, 'can_analyze' => true],
            'sales'      => ['enabled' => true,  'can_read' => true,  'can_create' => false, 'can_edit' => false, 'can_delete' => false, 'can_analyze' => false],
            'user'       => ['enabled' => false, 'can_read' => false, 'can_create' => false, 'can_edit' => false, 'can_delete' => false, 'can_analyze' => false],
        ];

        $settings = [
            'chat_ai_enabled'          => filter_var($raw['chat_ai_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'chat_ai_provider'         => $raw['chat_ai_provider'] ?? 'gemini',
            // jangan kirim key ke browser, cukup 4 karakter terakhir untuk dikenali
            'chat_ai_api_key_tail'     => ($raw['chat_ai_api_key'] ?? '') !== '' ? substr($raw['chat_ai_api_key'], -4) : '',
            'chat_ai_model'            => $raw['chat_ai_model'] ?? 'gemini-2.5-flash',
            'chat_ai_base_url'         => $raw['chat_ai_base_url'] ?? '',
            'chat_ai_temperature'      => (float) ($raw['chat_ai_temperature'] ?? 0.7),
            'chat_ai_role_permissions' => json_decode($raw['chat_ai_role_permissions'] ?? '{}', true) ?: $defaultRolePerms,
        ];

        $counts = \App\Models\AiFeedback::selectRaw('rating, COUNT(*) as n')->groupBy('rating')->pluck('n', 'rating');

        return Inertia::render('settings/ChatAi', [
            'settings' => $settings,
            'feedback' => [
                'up'   => (int) ($counts['up'] ?? 0),
                'down' => (int) ($counts['down'] ?? 0),
                'recentDown' => \App\Models\AiFeedback::with('user:id,name')->where('rating', 'down')->latest()->limit(20)->get()
                    ->map(fn ($f) => [
                        'id'       => $f->id,
                        'question' => $f->question,
                        'answer'   => $f->answer,
                        'user'     => $f->user?->name ?? 'User dihapus',
                        'at'       => $f->created_at->locale('id')->translatedFormat('j M Y, H.i'),
                    ]),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'chat_ai_enabled'                         => 'boolean',
            'chat_ai_provider'                        => 'required|in:gemini,openai,claude,deepseek,custom',
            'chat_ai_api_key'                         => 'nullable|string',
            'chat_ai_model'                           => 'required|string',
            'chat_ai_base_url'                        => 'nullable|required_if:chat_ai_provider,custom|url:https',
            'chat_ai_temperature'                     => 'numeric|min:0|max:1',
            'chat_ai_role_permissions'                => 'array',
            'chat_ai_role_permissions.*.enabled'      => 'boolean',
            'chat_ai_role_permissions.*.can_read'     => 'boolean',
            'chat_ai_role_permissions.*.can_create'   => 'boolean',
            'chat_ai_role_permissions.*.can_edit'     => 'boolean',
            'chat_ai_role_permissions.*.can_delete'   => 'boolean',
            'chat_ai_role_permissions.*.can_analyze'  => 'boolean',
        ]);

        StoreSetting::set('chat_ai_enabled',          $validated['chat_ai_enabled'] ? '1' : '0');
        StoreSetting::set('chat_ai_provider',         $validated['chat_ai_provider']);
        StoreSetting::set('chat_ai_model',            $validated['chat_ai_model']);
        StoreSetting::set('chat_ai_base_url',         (string) ($validated['chat_ai_base_url'] ?? ''));
        StoreSetting::set('chat_ai_temperature',      (string) $validated['chat_ai_temperature']);
        StoreSetting::set('chat_ai_role_permissions', json_encode($validated['chat_ai_role_permissions'] ?? []));

        // Hanya update API key jika diisi (hindari overwrite dengan kosong)
        if (trim($validated['chat_ai_api_key'] ?? '') !== '') {
            StoreSetting::set('chat_ai_api_key', trim($validated['chat_ai_api_key']));
        }

        return back()->with('success', 'Pengaturan Chat AI berhasil disimpan.');
    }

    public function testConnection(Request $request): JsonResponse
    {
        $request->validate([
            'provider' => 'required|in:gemini,openai,claude,deepseek,custom',
            'api_key'  => 'nullable|string',
            'model'    => 'required|string',
            'base_url' => 'nullable|required_if:provider,custom|url:https',
        ]);

        try {
            $service = new AiProviderService();
            // kolom kosong = tes pakai key yang tersimpan
            $apiKey  = trim((string) $request->input('api_key')) ?: StoreSetting::get('chat_ai_api_key', '');
            if ($apiKey === '') {
                return response()->json(['success' => false, 'message' => 'API key belum diisi.']);
            }
            $result  = $service->testConnectionWith(
                $request->input('provider'),
                $apiKey,
                $request->input('model'),
                (string) $request->input('base_url'),
            );
            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
