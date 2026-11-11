<?php

namespace App\Http\Requests;

use App\Models\ChatSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CloseChatSessionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', Rule::in(array_keys(ChatSession::CLOSE_REASONS))],
            'block'  => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.in' => 'Alasan penutupan sesi tidak valid.',
        ];
    }
}
