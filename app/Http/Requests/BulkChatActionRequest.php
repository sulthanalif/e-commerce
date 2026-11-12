<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Aksi massal atasan di inbox chat: hapus, pulihkan, atau batalkan spam. */
class BulkChatActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = match ($this->input('action')) {
            'delete'      => 'chat-delete',
            'restore'     => 'chat-restore',
            'unspam'      => 'chat-restore',
            'forceDelete' => 'chat-force-delete',
            default       => null,
        };

        if ($permission === null) {
            return true; // Biarkan rules() menangani validasi string action yang tidak valid
        }

        return (bool) $this->user()?->can($permission);
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:delete,restore,unspam,forceDelete'],
            'ids'    => ['required', 'array', 'min:1', 'max:100'],
            'ids.*'  => ['string', 'size:26'],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.required' => 'Pilih minimal satu percakapan.',
            'ids.max'      => 'Maksimal 100 percakapan sekali proses.',
        ];
    }
}
