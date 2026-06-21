<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClipperRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'video_url'   => 'required|url|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'     => 'Judul wajib diisi.',
            'video_url.required' => 'Link video wajib diisi.',
            'video_url.url'      => 'Format link video tidak valid.',
        ];
    }
}
