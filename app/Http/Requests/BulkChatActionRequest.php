<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Aksi massal atasan di inbox chat: hapus, pulihkan, atau batalkan spam. */
class BulkChatActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->input('action') === 'delete' ? 'chat-delete' : 'chat-restore';

        return (bool) $this->user()?->can($permission);
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:delete,restore,unspam'],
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
