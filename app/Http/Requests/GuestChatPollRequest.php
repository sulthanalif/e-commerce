<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuestChatPollRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'after' => ['nullable', 'string', 'size:26'],
            'v'     => ['nullable', 'string', 'max:64'],
        ];
    }
}
